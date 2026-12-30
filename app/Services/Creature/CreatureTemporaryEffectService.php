<?php

declare(strict_types=1);

namespace App\Services\Creature;

use App\Models\CapabilityDegree;
use App\Models\Characteristic;
use App\Models\CreatureTemporaryEffect;
use App\Models\Entity\Capability;
use App\Models\Entity\Condition;
use App\Models\Entity\Consumable;
use App\Models\Entity\Creature;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Models\Entity\Spell;
use App\Models\SpellDegree;
use App\Models\SpellDegreeEffect;
use App\Services\Characteristic\Formula\FormulaResolutionService;
use App\Services\Characteristic\Formula\SafeExpressionEvaluator;
use App\Services\Creature\Runtime\CreatureObjectBonusToCreatureVariables;
use App\Services\Seeder\Consumable\ConsumableBonusFromEffectBackfiller;
use App\Services\Spell\SpellDegreeResolver;
use App\Support\Entity\ItemBonusEntries;
use App\Support\Entity\JsonBonusValue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Pose, liste et retire les effets temporaires d’une créature.
 *
 * Les bonus de caractéristiques restent dans `payload.bonuses` (clés éphémères).
 * Le soin, les PV temporaires et le bouclier sont immédiats : le client les applique à la séance.
 *
 * @example
 * app(CreatureTemporaryEffectService::class)->consume($npc->creature, $bread);
 */
final class CreatureTemporaryEffectService
{
    public function __construct(
        private readonly FormulaResolutionService $formulas,
        private readonly CreatureObjectBonusToCreatureVariables $objectBonusMerger,
        private readonly SpellDegreeResolver $spellDegrees,
        private readonly ConsumableBonusFromEffectBackfiller $bonusFromEffect,
    ) {}

    /**
     * Effets encore actifs, du plus récent au plus ancien.
     *
     * @return list<array<string, mixed>>
     *
     * @example
     * $service->listFor($creature)[0]['name'] ?? null;
     */
    public function listFor(Creature $creature): array
    {
        $creature->loadMissing(['temporaryEffects.caster']);

        return $creature->temporaryEffects
            ->sortByDesc('id')
            ->values()
            ->map(fn (CreatureTemporaryEffect $effect): array => $this->present($effect, $creature))
            ->reject(fn (array $row): bool => $this->isInstantDuration($row['duration'] ?? null))
            ->values()
            ->all();
    }

    /**
     * Valeurs éphémères à injecter dans le runtime (`strong_consumable`, `strong_spell`…).
     *
     * @return array<string, float>
     *
     * @example
     * $runtime->resolve($creature, 'npc', $service->ephemeralValues($creature));
     */
    public function ephemeralValues(Creature $creature): array
    {
        $creature->loadMissing('temporaryEffects');
        $totals = [];
        foreach ($creature->temporaryEffects as $effect) {
            $duration = $this->firstText([
                $effect->duration,
                $this->durationFromSource($effect, $creature),
            ]);
            if ($this->isInstantDuration($duration)) {
                continue;
            }
            $bonuses = is_array($effect->payload['bonuses'] ?? null) ? $effect->payload['bonuses'] : [];
            foreach ($bonuses as $key => $amount) {
                if (! is_string($key) || $key === '' || ! is_numeric($amount)) {
                    continue;
                }
                $totals[$key] = ($totals[$key] ?? 0.0) + (float) $amount;
            }
        }

        return $totals;
    }

    /**
     * Lit le soin, les PV temporaires et le bouclier d’un consommable, sans le consommer.
     *
     * @return array{heal: int, temp: int, shield: int}
     *
     * @example
     * $service->previewConsumable($creature, $bread)['heal']; // 3
     */
    public function previewConsumable(Creature $creature, Consumable $consumable): array
    {
        $built = $this->buildFromConsumable($creature, $consumable);

        return [
            'heal' => (int) ($built['heal'] ?? 0),
            'temp' => (int) ($built['temp'] ?? 0),
            'shield' => (int) ($built['shield'] ?? 0),
        ];
    }

    /**
     * Retire les effets dont la durée prend fin à ce repos.
     *
     * @return list<string> Libellés retirés
     *
     * @example
     * $service->expireEndedByRest($creature, 'long');
     */
    public function expireEndedByRest(Creature $creature, string $kind): array
    {
        $creature->loadMissing(['temporaryEffects']);
        $removed = [];

        foreach ($creature->temporaryEffects as $effect) {
            $duration = $this->firstText([
                $effect->duration,
                $this->durationFromSource($effect, $creature),
            ]);
            if (! $this->durationEndsOnRest($duration, $kind)) {
                continue;
            }
            $removed[] = (string) $effect->label;
            $effect->delete();
        }

        $creature->unsetRelation('temporaryEffects');

        return $removed;
    }

    /**
     * Retire une unité, pose les effets, et renvoie le soin immédiat.
     *
     * @return array{effects: list<array<string, mixed>>, immediate_heal: int, immediate_temp: int, immediate_shield: int}
     *
     * @example
     * $result = $service->consume($creature, $potion);
     * // $result['immediate_heal'] === 8
     */
    public function consume(Creature $creature, Consumable $consumable): array
    {
        $owned = $creature->consumables()->whereKey($consumable->id)->first();
        if ($owned === null) {
            throw ValidationException::withMessages([
                'consumables' => ['Ce consommable n’est pas dans l’inventaire.'],
            ]);
        }

        $quantity = (int) ($owned->pivot->quantity ?? 0);
        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'consumables' => ['Il n’en reste plus.'],
            ]);
        }

        if ($quantity === 1) {
            $creature->consumables()->detach($consumable->id);
        } else {
            $creature->consumables()->updateExistingPivot($consumable->id, ['quantity' => $quantity - 1]);
        }

        $built = $this->buildFromConsumable($creature, $consumable);
        $this->storeBuilt($creature, $built, $creature);

        return $this->resultPayload($creature, $built);
    }

    /**
     * Applique un sort ou une capacité, éventuellement lancé par une autre créature.
     *
     * @return array{effects: list<array<string, mixed>>, immediate_heal: int, immediate_temp: int, immediate_shield: int}
     *
     * @example
     * $service->applySource($target, 'spell', 12, $caster);
     */
    public function applySource(Creature $target, string $sourceType, int $sourceId, ?Creature $caster = null): array
    {
        $built = match ($sourceType) {
            CreatureTemporaryEffect::SOURCE_SPELL => $this->buildFromSpell($target, $this->visibleSpell($sourceId)),
            CreatureTemporaryEffect::SOURCE_CAPABILITY => $this->buildFromCapability($target, $this->visibleCapability($sourceId)),
            default => throw ValidationException::withMessages([
                'source_type' => ['Cette source ne peut pas poser d’effet temporaire.'],
            ]),
        };

        $this->storeBuilt($target, $built, $caster ?? $target);

        return $this->resultPayload($target, $built);
    }

    /**
     * Retire un effet de la créature cible.
     *
     * @example
     * $service->remove($creature, $effect);
     */
    public function remove(Creature $creature, CreatureTemporaryEffect $effect): void
    {
        if ((int) $effect->creature_id !== (int) $creature->id) {
            abort(404);
        }

        $effect->delete();
    }

    /**
     * Résout le lanceur depuis une coquille PNJ ou monstre visible.
     *
     * @example
     * $service->casterFromShell('npc', 38);
     */
    public function casterFromShell(?string $kind, mixed $id): ?Creature
    {
        $shellId = (int) $id;
        if ($shellId < 1 || ! in_array($kind, ['npc', 'monster'], true)) {
            return null;
        }

        if ($kind === 'npc') {
            $npc = Npc::query()->with('creature')->find($shellId);
            if ($npc === null || Gate::denies('view', $npc)) {
                throw ValidationException::withMessages([
                    'caster_id' => ['Ce lanceur n’est pas visible.'],
                ]);
            }

            return $npc->creature;
        }

        $monster = Monster::query()->with('creature')->find($shellId);
        if ($monster === null || Gate::denies('view', $monster)) {
            throw ValidationException::withMessages([
                'caster_id' => ['Ce lanceur n’est pas visible.'],
            ]);
        }

        return $monster->creature;
    }

    /**
     * @param  array<string, mixed>  $built
     */
    private function storeBuilt(Creature $creature, array $built, Creature $caster): void
    {
        if ($this->isInstantDuration($built['duration'] ?? null)) {
            return;
        }

        CreatureTemporaryEffect::query()->create([
            'creature_id' => $creature->id,
            'source_type' => $built['source_type'],
            'source_id' => $built['source_id'],
            'caster_creature_id' => $caster->id,
            'label' => $built['label'],
            'short_text' => $built['short_text'],
            'icon' => $built['icon'],
            'duration' => $built['duration'],
            'payload' => [
                'bonuses' => $built['bonuses'],
                'condition_ids' => $built['condition_ids'],
                'heal' => $built['heal'],
                'temp' => $built['temp'],
                'shield' => $built['shield'],
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $built
     * @return array{effects: list<array<string, mixed>>, immediate_heal: int, immediate_temp: int, immediate_shield: int}
     */
    private function resultPayload(Creature $creature, array $built): array
    {
        $creature->unsetRelation('temporaryEffects');

        return [
            'effects' => $this->listFor($creature->fresh(['temporaryEffects.caster']) ?? $creature),
            'immediate_heal' => (int) $built['heal'],
            'immediate_temp' => (int) $built['temp'],
            'immediate_shield' => (int) $built['shield'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(CreatureTemporaryEffect $effect, Creature $creature): array
    {
        $casterName = $effect->caster?->name;
        $origin = $this->sourceOrigin($effect);
        if (is_string($casterName) && $casterName !== '') {
            $origin .= ' · vient de '.$casterName;
        }
        $duration = $this->firstText([
            $effect->duration,
            $this->durationFromSource($effect, $creature),
        ]);

        return [
            'id' => $effect->id,
            'name' => $effect->label,
            'text' => (string) ($effect->short_text ?? ''),
            'icon' => $effect->icon ?: $this->fallbackIcon($effect->source_type),
            'duration' => $duration ?: 'En cours',
            'origin' => $origin,
            'detail' => trim(($effect->short_text ?: $effect->label).($duration ? ' · '.$duration : '')),
            'source_type' => $effect->source_type,
            'source_id' => $effect->source_id,
            'caster_name' => $casterName,
        ];
    }

    /**
     * Durée actuelle de la source si l’effet a été posé sans durée.
     */
    private function durationFromSource(CreatureTemporaryEffect $effect, Creature $creature): ?string
    {
        $sourceId = (int) $effect->source_id;
        if ($sourceId < 1) {
            return null;
        }

        return match ($effect->source_type) {
            CreatureTemporaryEffect::SOURCE_CONSUMABLE => $this->consumableDuration(
                $creature,
                Consumable::query()->find($sourceId),
            ),
            CreatureTemporaryEffect::SOURCE_SPELL => $this->spellDuration(
                $creature,
                Spell::query()->find($sourceId),
            ),
            CreatureTemporaryEffect::SOURCE_CAPABILITY => $this->capabilityDuration(
                $creature,
                Capability::query()->find($sourceId),
            ),
            default => null,
        };
    }

    private function consumableDuration(Creature $creature, ?Consumable $consumable): ?string
    {
        if ($consumable === null) {
            return null;
        }

        $consumable->loadMissing(['degrees.effects.subEffect']);
        $level = $this->creatureLevel($creature);
        $degree = $this->activeSpellDegree($consumable->degrees, $level);
        $effects = $degree !== null ? $this->effectsForMorphDegree($consumable->degrees, $degree) : collect();

        return $this->firstText([
            $degree?->duration,
            $consumable->duration,
            $this->firstEffectDuration($effects),
        ]);
    }

    private function spellDuration(Creature $creature, ?Spell $spell): ?string
    {
        if ($spell === null) {
            return null;
        }

        $spell->loadMissing(['degrees.effects.subEffect']);
        $level = $this->creatureLevel($creature);
        $degree = $this->spellDegrees->selectDegree($spell, null, $level);
        $effects = $degree !== null ? $this->spellDegrees->resolveEffects($spell, $degree) : collect();

        return $this->firstText([
            $degree?->duration,
            $this->firstEffectDuration($effects),
        ]);
    }

    private function capabilityDuration(Creature $creature, ?Capability $capability): ?string
    {
        if ($capability === null) {
            return null;
        }

        $capability->loadMissing('degrees');
        $degree = $this->activeCapabilityDegree($capability, $this->creatureLevel($creature));

        return $this->firstText([
            $degree?->duration,
            $capability->duration,
        ]);
    }

    private function sourceOrigin(CreatureTemporaryEffect $effect): string
    {
        return match ($effect->source_type) {
            CreatureTemporaryEffect::SOURCE_CONSUMABLE => 'Consommable',
            CreatureTemporaryEffect::SOURCE_SPELL => 'Sort',
            CreatureTemporaryEffect::SOURCE_CAPABILITY => 'Capacité',
            default => 'Effet',
        };
    }

    private function fallbackIcon(string $sourceType): string
    {
        return match ($sourceType) {
            CreatureTemporaryEffect::SOURCE_CONSUMABLE => 'fa-solid fa-flask',
            CreatureTemporaryEffect::SOURCE_SPELL => 'fa-solid fa-wand-magic-sparkles',
            CreatureTemporaryEffect::SOURCE_CAPABILITY => 'fa-solid fa-bolt',
            default => 'fa-solid fa-sparkles',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFromConsumable(Creature $creature, Consumable $consumable): array
    {
        $consumable->loadMissing(['degrees.effects.subEffect', 'objectEffects.characteristic']);
        $level = $this->creatureLevel($creature);
        $degree = $this->activeSpellDegree($consumable->degrees, $level);
        $effects = $degree !== null ? $this->effectsForMorphDegree($consumable->degrees, $degree) : collect();
        $parsed = $this->parseDegreeEffects($effects, $level, CreatureTemporaryEffect::SOURCE_CONSUMABLE);

        if ($parsed['bonuses'] === [] && $parsed['heal'] === 0) {
            $parsed = $this->mergeParsed($parsed, $this->parseConsumableFallbacks($consumable));
        }

        $duration = $this->firstText([
            $degree?->duration,
            $consumable->duration,
            $this->firstEffectDuration($effects),
        ]);

        return $this->built(
            CreatureTemporaryEffect::SOURCE_CONSUMABLE,
            (int) $consumable->id,
            (string) $consumable->name,
            $this->shortText($parsed, (string) ($consumable->effect ?: $consumable->description ?: '')),
            $this->iconFromModel($consumable, CreatureTemporaryEffect::SOURCE_CONSUMABLE),
            $duration,
            $parsed,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFromSpell(Creature $creature, Spell $spell): array
    {
        $spell->loadMissing(['degrees.effects.subEffect']);
        $level = $this->creatureLevel($creature);
        $degree = $this->spellDegrees->selectDegree($spell, null, $level);
        $effects = $degree !== null ? $this->spellDegrees->resolveEffects($spell, $degree) : collect();
        $parsed = $this->parseDegreeEffects($effects, $level, CreatureTemporaryEffect::SOURCE_SPELL);
        $duration = $this->firstText([
            $degree?->duration,
            $this->firstEffectDuration($effects),
        ]);

        return $this->built(
            CreatureTemporaryEffect::SOURCE_SPELL,
            (int) $spell->id,
            (string) $spell->name,
            $this->shortText($parsed, (string) ($spell->effect ?: $spell->description ?: '')),
            $this->iconFromModel($spell, CreatureTemporaryEffect::SOURCE_SPELL),
            $duration,
            $parsed,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFromCapability(Creature $creature, Capability $capability): array
    {
        $capability->loadMissing(['degrees.conditions', 'conditions']);
        $level = $this->creatureLevel($creature);
        $degree = $this->activeCapabilityDegree($capability, $level);
        $duration = $this->firstText([
            $degree?->duration,
            $capability->duration,
        ]);
        $text = $this->firstText([
            $degree?->effect,
            $capability->effect,
            $capability->description,
        ]) ?? '';

        $conditionIds = [];
        $conditions = $degree !== null && ! $degree->inherits_conditions
            ? $degree->conditions
            : $capability->conditions;
        foreach ($conditions as $condition) {
            if ($condition instanceof Condition) {
                $conditionIds[] = (int) $condition->id;
            }
        }

        $parsed = [
            'bonuses' => [],
            'condition_ids' => array_values(array_unique($conditionIds)),
            'heal' => 0,
            'temp' => 0,
            'shield' => 0,
            'lines' => $conditionIds === [] ? [] : $conditions->pluck('name')->filter()->values()->all(),
        ];

        return $this->built(
            CreatureTemporaryEffect::SOURCE_CAPABILITY,
            (int) $capability->id,
            (string) $capability->name,
            $this->shortText($parsed, $text),
            $this->iconFromModel($capability, CreatureTemporaryEffect::SOURCE_CAPABILITY),
            $duration,
            $parsed,
        );
    }

    /**
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    private function built(
        string $sourceType,
        int $sourceId,
        string $label,
        string $shortText,
        string $icon,
        ?string $duration,
        array $parsed,
    ): array {
        return [
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'label' => $label,
            'short_text' => $shortText,
            'icon' => $icon,
            'duration' => $duration,
            'bonuses' => $parsed['bonuses'],
            'condition_ids' => $parsed['condition_ids'],
            'heal' => $parsed['heal'],
            'temp' => $parsed['temp'],
            'shield' => $parsed['shield'],
        ];
    }

    /**
     * @param  Collection<int, SpellDegreeEffect>  $effects
     * @return array{bonuses: array<string, float>, condition_ids: list<int>, heal: int, temp: int, shield: int, lines: list<string>}
     */
    private function parseDegreeEffects(Collection $effects, int $level, string $sourceType): array
    {
        $parsed = [
            'bonuses' => [],
            'condition_ids' => [],
            'heal' => 0,
            'temp' => 0,
            'shield' => 0,
            'lines' => [],
        ];
        $variables = ['level' => $level, 'level_creature' => $level];
        $group = $sourceType === CreatureTemporaryEffect::SOURCE_CONSUMABLE ? 'consumable' : 'spell';

        foreach ($effects as $effect) {
            if (! $effect instanceof SpellDegreeEffect) {
                continue;
            }
            $slug = (string) ($effect->subEffect?->slug ?? '');
            $params = is_array($effect->params) ? $effect->params : [];
            $amount = $this->numericValue($effect, $params, $variables);

            if (in_array($slug, ['booster', 'retirer'], true) && $amount !== null) {
                $sign = $slug === 'retirer' ? -1.0 : 1.0;
                $characteristic = trim((string) ($params['characteristic'] ?? ''));
                $ephemeral = $this->ephemeralKey($characteristic, $group);
                if ($ephemeral !== null && $amount !== 0.0) {
                    $parsed['bonuses'][$ephemeral] = ($parsed['bonuses'][$ephemeral] ?? 0.0) + ($sign * $amount);
                    $parsed['lines'][] = ($sign > 0 ? '+' : '').rtrim(rtrim(number_format($sign * $amount, 1, '.', ''), '0'), '.').' '.$characteristic;
                }

                continue;
            }

            if ($slug === 'soigner' && $amount !== null) {
                $parsed['heal'] += (int) round($amount);
                $parsed['lines'][] = 'Soin '.(int) round($amount);

                continue;
            }

            if ($slug === 'donner-pv-temporaires' && $amount !== null) {
                $parsed['temp'] += (int) round($amount);
                $parsed['lines'][] = 'PV temp. '.(int) round($amount);

                continue;
            }

            if ($slug === 'proteger' && $amount !== null) {
                $parsed['shield'] += (int) round($amount);
                $parsed['lines'][] = 'Bouclier '.(int) round($amount);

                continue;
            }

            if (in_array($slug, ['appliquer-etat', 's-appliquer-etat'], true)) {
                $conditionId = (int) ($params['condition_id'] ?? 0);
                if ($conditionId > 0) {
                    $parsed['condition_ids'][] = $conditionId;
                    $name = Condition::query()->whereKey($conditionId)->value('name');
                    $parsed['lines'][] = is_string($name) && $name !== '' ? $name : 'État';
                }
            }
        }

        $parsed['condition_ids'] = array_values(array_unique($parsed['condition_ids']));

        return $parsed;
    }

    /**
     * Bonus plats et object_effects si le consommable n’a pas de degré chiffré.
     *
     * @return array{bonuses: array<string, float>, condition_ids: list<int>, heal: int, temp: int, shield: int, lines: list<string>}
     */
    private function parseConsumableFallbacks(Consumable $consumable): array
    {
        $parsed = [
            'bonuses' => [],
            'condition_ids' => [],
            'heal' => 0,
            'temp' => 0,
            'shield' => 0,
            'lines' => [],
        ];

        foreach (ItemBonusEntries::normalize($consumable->bonus_entries) as $entry) {
            if (($entry['type'] ?? '') !== ItemBonusEntries::TYPE_CHARACTERISTIC) {
                continue;
            }
            $key = (string) ($entry['characteristic_key'] ?? '');
            $value = $entry['value'] ?? null;
            if ($key === '' || ! is_numeric($value)) {
                continue;
            }
            $ephemeral = $this->ephemeralKey($key, 'consumable');
            if ($ephemeral === null) {
                continue;
            }
            $parsed['bonuses'][$ephemeral] = ($parsed['bonuses'][$ephemeral] ?? 0.0) + (float) $value;
            $parsed['lines'][] = ((float) $value > 0 ? '+' : '').$value.' '.$key;
        }

        foreach ($consumable->objectEffects as $objectEffect) {
            $action = $objectEffect->action?->value ?? (string) $objectEffect->action;
            $amount = $objectEffect->value !== null ? (float) $objectEffect->value : null;
            $charKey = (string) ($objectEffect->characteristic?->key ?? '');
            if ($action === 'regenerate' && $amount !== null) {
                $parsed['heal'] += (int) round($amount);
                $parsed['lines'][] = 'Soin '.(int) round($amount);

                continue;
            }
            if (! in_array($action, ['add', 'remove'], true) || $amount === null || $charKey === '') {
                continue;
            }
            $sign = $action === 'remove' ? -1.0 : 1.0;
            $ephemeral = $this->ephemeralKey($charKey, 'consumable');
            if ($ephemeral === null) {
                continue;
            }
            $parsed['bonuses'][$ephemeral] = ($parsed['bonuses'][$ephemeral] ?? 0.0) + ($sign * $amount);
        }

        $flat = $this->flatConsumableBonus($consumable);
        foreach ($flat as $key => $amount) {
            $this->applyFlatConsumableBonus($parsed, (string) $key, (float) $amount);
        }

        return $parsed;
    }

    /**
     * JSON `bonus` du consommable, ou déduction depuis le texte d’effet.
     *
     * @return array<string, float>
     */
    private function flatConsumableBonus(Consumable $consumable): array
    {
        $decoded = JsonBonusValue::decode($consumable->bonus);
        if (! is_array($decoded) || $decoded === []) {
            $inferred = $this->bonusFromEffect->inferBonus(
                (string) ($consumable->effect ?: '')
            );
            $decoded = JsonBonusValue::decode($inferred);
        }
        if (! is_array($decoded)) {
            return [];
        }

        $flat = [];
        foreach ($decoded as $key => $value) {
            if (! is_string($key) || ! is_numeric($value)) {
                continue;
            }
            $flat[$key] = (float) $value;
        }

        return $flat;
    }

    /**
     * @param  array{bonuses: array<string, float>, condition_ids: list<int>, heal: int, temp: int, shield: int, lines: list<string>}  $parsed
     */
    private function applyFlatConsumableBonus(array &$parsed, string $key, float $amount): void
    {
        $normalized = strtolower(trim($key));
        if (in_array($normalized, ['life_points_restore', 'soin', 'soin_consumable', 'heal'], true)) {
            $parsed['heal'] += (int) round($amount);
            $parsed['lines'][] = 'Soin '.(int) round($amount);

            return;
        }
        if (in_array($normalized, ['temporary_life_points', 'pv_temporaires', 'pv_temporaires_consumable'], true)) {
            $parsed['temp'] += (int) round($amount);
            $parsed['lines'][] = 'PV temp. '.(int) round($amount);

            return;
        }
        if (in_array($normalized, ['shield_points', 'bouclier', 'bouclier_consumable'], true)) {
            $parsed['shield'] += (int) round($amount);
            $parsed['lines'][] = 'Bouclier '.(int) round($amount);

            return;
        }

        $ephemeral = $this->ephemeralKey($key, 'consumable');
        if ($ephemeral === null || $amount === 0.0) {
            return;
        }
        $parsed['bonuses'][$ephemeral] = ($parsed['bonuses'][$ephemeral] ?? 0.0) + $amount;
        $parsed['lines'][] = ($amount > 0 ? '+' : '').rtrim(rtrim(number_format($amount, 1, '.', ''), '0'), '.').' '.$key;
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function mergeParsed(array $base, array $extra): array
    {
        foreach ($extra['bonuses'] as $key => $amount) {
            $base['bonuses'][$key] = ($base['bonuses'][$key] ?? 0.0) + (float) $amount;
        }
        $base['heal'] += (int) $extra['heal'];
        $base['temp'] += (int) $extra['temp'];
        $base['shield'] += (int) $extra['shield'];
        $base['condition_ids'] = array_values(array_unique([...$base['condition_ids'], ...$extra['condition_ids']]));
        $base['lines'] = [...$base['lines'], ...$extra['lines']];

        return $base;
    }

    /**
     * @param  array<string, mixed>  $parsed
     */
    private function shortText(array $parsed, string $fallback): string
    {
        $lines = array_values(array_filter(array_map('strval', $parsed['lines'] ?? [])));
        if ($lines !== []) {
            return implode(' · ', $lines);
        }

        $plain = trim(strip_tags($fallback));

        return mb_strlen($plain) > 140 ? mb_substr($plain, 0, 137).'…' : $plain;
    }

    /**
     * @param  array<string, int>  $variables
     */
    private function numericValue(SpellDegreeEffect $effect, array $params, array $variables): ?float
    {
        $formula = $params['value_formula'] ?? $params['value'] ?? null;
        if (is_string($formula) && trim($formula) !== '') {
            return $this->formulas->evaluate(
                $formula,
                $variables,
                SafeExpressionEvaluator::DICE_MODE_AVERAGE,
            );
        }
        if (is_numeric($formula)) {
            return (float) $formula;
        }
        if ($effect->value_min !== null) {
            return (float) $effect->value_min;
        }

        return null;
    }

    private function ephemeralKey(string $effectKey, string $group): ?string
    {
        $effectKey = trim($effectKey);
        if ($effectKey === '') {
            return null;
        }
        if (str_ends_with($effectKey, '_'.$group)) {
            return $effectKey;
        }

        $creatureKey = $this->creatureKey($effectKey);
        if ($creatureKey === null) {
            return null;
        }

        $intrinsicId = Characteristic::query()->where('key', $creatureKey)->value('id');
        if ($intrinsicId !== null) {
            $match = Characteristic::query()
                ->where('nature', 'buff_debuff')
                ->where('group', $group)
                ->where('intrinsic_characteristic_id', $intrinsicId)
                ->orderBy('sort_order')
                ->value('key');
            if (is_string($match) && $match !== '') {
                return $match;
            }
        }

        return $this->buffKeyFromCreatureKey($creatureKey, $group);
    }

    /**
     * Clé éphémère de repli si le catalogue n’a pas encore le lien intrinsèque.
     */
    private function buffKeyFromCreatureKey(string $creatureKey, string $group): string
    {
        $short = str_ends_with($creatureKey, '_creature')
            ? substr($creatureKey, 0, -strlen('_creature'))
            : $creatureKey;
        $buff = match ($short) {
            'strength' => 'strong',
            'agility' => 'agi',
            'intelligence' => 'intel',
            'wisdom' => 'sagesse',
            default => $short,
        };

        return $buff.'_'.$group;
    }

    private function creatureKey(string $effectKey): ?string
    {
        if (str_ends_with($effectKey, '_creature')) {
            return $effectKey;
        }

        foreach (['_spell', '_consumable', '_object'] as $suffix) {
            if (str_ends_with($effectKey, $suffix)) {
                $mapped = $this->objectBonusMerger->mapToCharacteristicKeys('npc', [
                    substr($effectKey, 0, -strlen($suffix)) => 1,
                ]);

                return array_key_first($mapped) ?? substr($effectKey, 0, -strlen($suffix)).'_creature';
            }
        }

        $short = match ($effectKey) {
            'pa' => 'action_points',
            'pm' => 'movement_points',
            'po' => 'range',
            'agi' => 'agility',
            'strong' => 'strength',
            'intel' => 'intelligence',
            'sagesse' => 'wisdom',
            'vitality' => 'vitality',
            'chance' => 'chance',
            default => $effectKey,
        };

        $mapped = $this->objectBonusMerger->mapToCharacteristicKeys('npc', [$short => 1]);
        $fromMap = array_key_first($mapped);
        if (is_string($fromMap) && $fromMap !== '') {
            return $fromMap;
        }

        return $short.'_creature';
    }

    /**
     * @param  Collection<int, SpellDegree>  $degrees
     */
    private function activeSpellDegree(Collection $degrees, int $level): ?SpellDegree
    {
        $eligible = $degrees
            ->filter(fn (SpellDegree $degree): bool => (int) ($degree->required_level ?? 0) <= $level)
            ->sortBy([
                ['required_level', 'desc'],
                ['position', 'desc'],
            ]);
        $degree = $eligible->first() ?? $degrees->sortBy('position')->first();

        return $degree instanceof SpellDegree ? $degree : null;
    }

    /**
     * @param  Collection<int, SpellDegree>  $degrees
     * @return Collection<int, SpellDegreeEffect>
     */
    private function effectsForMorphDegree(Collection $degrees, SpellDegree $degree): Collection
    {
        $ordered = $degrees->sortBy('position')->values();
        $idx = $ordered->search(fn (SpellDegree $candidate) => $candidate->id === $degree->id);
        $source = $degree;
        if ($idx !== false) {
            for ($i = (int) $idx; $i >= 0; $i--) {
                /** @var SpellDegree $candidate */
                $candidate = $ordered[$i];
                if (! $candidate->inherits_effects) {
                    $source = $candidate;
                    break;
                }
            }
        }
        $source->loadMissing('effects.subEffect');

        return $source->effects->sortBy('order')->values();
    }

    private function activeCapabilityDegree(Capability $capability, int $level): ?CapabilityDegree
    {
        $degrees = $capability->degrees->sortBy('position')->values();
        $eligible = $degrees->filter(
            fn (CapabilityDegree $degree): bool => (int) $degree->required_level <= $level
        );
        $degree = $eligible->last() ?? $degrees->first();

        return $degree instanceof CapabilityDegree ? $degree : null;
    }

    private function creatureLevel(Creature $creature): int
    {
        $raw = (string) $creature->level;
        if (preg_match('/\d+/', $raw, $matches) === 1) {
            return max(1, min(30, (int) $matches[0]));
        }

        return 1;
    }

    /**
     * @param  Collection<int, SpellDegreeEffect>  $effects
     */
    private function firstEffectDuration(Collection $effects): ?string
    {
        foreach ($effects as $effect) {
            if (! $effect instanceof SpellDegreeEffect) {
                continue;
            }
            $raw = $effect->duration_formula;
            if (! is_string($raw) || trim($raw) === '') {
                $params = is_array($effect->params) ? $effect->params : [];
                $raw = $params['duration_formula'] ?? null;
            }
            if (is_string($raw) && trim($raw) !== '') {
                $trim = trim($raw);
                if (ctype_digit($trim)) {
                    return $trim === '1' ? '1 tour' : $trim.' tours';
                }

                return $trim;
            }
        }

        return null;
    }

    /**
     * Une durée Instantané s’applique tout de suite et ne reste pas posée.
     *
     * @example
     * $this->isInstantDuration('Instantané') // true
     */
    private function isInstantDuration(mixed $duration): bool
    {
        return is_string($duration) && mb_strtolower(trim($duration)) === 'instantané';
    }

    /**
     * Une durée jusqu’au repos long, ou d’une heure, s’arrête au repos correspondant.
     *
     * @example
     * $this->durationEndsOnRest('Jusqu’au prochain repos long (8 h max)', 'long') // true
     */
    private function durationEndsOnRest(mixed $duration, string $kind): bool
    {
        if (! is_string($duration) || trim($duration) === '') {
            return false;
        }

        $normalized = mb_strtolower(trim($duration));
        $normalized = strtr($normalized, [
            'é' => 'e',
            'è' => 'e',
            'ê' => 'e',
            'à' => 'a',
        ]);

        if ($kind === 'long') {
            return str_contains($normalized, 'repos long');
        }

        if ($kind !== 'short') {
            return false;
        }

        return str_contains($normalized, 'repos court')
            || $normalized === '1 heure'
            || $normalized === '1 h'
            || $normalized === '1h';
    }

    /**
     * @param  list<mixed>  $candidates
     */
    private function firstText(array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return null;
    }

    private function iconFromModel(Model $model, string $sourceType): string
    {
        $image = $model->getAttribute('image');
        if (is_string($image) && $image !== '') {
            return $image;
        }

        return $this->fallbackIcon($sourceType);
    }

    private function visibleSpell(int $id): Spell
    {
        $spell = Spell::query()->find($id);
        if ($spell === null || Gate::denies('view', $spell)) {
            throw ValidationException::withMessages([
                'source_id' => ['Ce sort n’est pas visible.'],
            ]);
        }

        return $spell;
    }

    private function visibleCapability(int $id): Capability
    {
        $capability = Capability::query()->find($id);
        if ($capability === null || Gate::denies('view', $capability)) {
            throw ValidationException::withMessages([
                'source_id' => ['Cette capacité n’est pas visible.'],
            ]);
        }

        return $capability;
    }
}
