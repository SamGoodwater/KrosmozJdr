<?php

declare(strict_types=1);

namespace App\Services\Creature;

use App\Models\Entity\Creature;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Services\Creature\Runtime\CreatureRuntimeStatsService;
use App\Support\Creature\CreatureLifeDie;
use Illuminate\Validation\ValidationException;

/**
 * Outils de PV de la fiche Full : contexte du calculateur, dé, rattrapage de Vitalité.
 *
 * @example app(CreatureLifeDiceSheetService::class)->context($creature, 'npc', $npc, null)
 */
final class CreatureLifeDiceSheetService
{
    public function __construct(
        private readonly CreatureRuntimeStatsService $runtime,
    ) {}

    /**
     * Instantané Vitalité / PV pour détecter un rattrapage rétroactif.
     *
     * @return array{
     *     level: int,
     *     vitality_modifier: int,
     *     life_max: int,
     *     life_forced: bool
     * }
     */
    public function snapshot(Creature $creature, string $runtimeEntity): array
    {
        $resolved = $this->runtime->resolve($creature, $runtimeEntity);
        $variables = is_array($resolved['variables'] ?? null) ? $resolved['variables'] : [];
        $level = max(1, (int) ($resolved['default_level'] ?? $creature->level ?? 1));
        $mod = (int) round((float) ($variables['modifier_vitality_creature'] ?? $variables['modifier_vitality'] ?? 0));
        $life = $resolved['computed']['life_points_creature']['value']
            ?? $resolved['computed']['life']['value']
            ?? 0;

        return [
            'level' => $level,
            'vitality_modifier' => $mod,
            'life_max' => (int) round((float) $life),
            'life_forced' => $this->isForcedLife($creature),
        ];
    }

    /**
     * Contexte du calculateur de PV pour le modal d’édition.
     *
     * @return array<string, mixed>
     */
    public function context(
        Creature $creature,
        string $runtimeEntity,
        ?Npc $npc = null,
        ?Monster $monster = null,
    ): array {
        $npc?->loadMissing('breed');
        $snap = $this->snapshot($creature, $runtimeEntity);
        $resolved = $this->runtime->resolve($creature, $runtimeEntity);
        $variables = is_array($resolved['variables'] ?? null) ? $resolved['variables'] : [];
        $equip = (int) round((float) ($variables['life_points_max_object'] ?? 0));
        $breedDie = $npc?->breed?->life_dice;
        $formula = $monster?->life_formula;
        $sourceType = $monster !== null ? 'formula' : 'class';
        $resolvedDie = CreatureLifeDie::resolve(
            is_string($creature->life_dice) ? $creature->life_dice : null,
            is_string($breedDie) ? $breedDie : null,
            is_string($formula) ? $formula : null,
        );

        return [
            'source_type' => $sourceType,
            'life_dice' => $resolvedDie,
            'life_dice_override' => $creature->life_dice,
            'breed_life_dice' => $breedDie,
            'life_formula' => $formula,
            'life_dice_total' => $creature->life_dice_total,
            'level' => $snap['level'],
            'vitality_modifier' => $snap['vitality_modifier'],
            'equipment_life' => $equip,
            'life_max' => $snap['life_max'],
            'explicit_life_filled' => $snap['life_forced'],
        ];
    }

    /**
     * Enregistre la part des dés, le dé, et éventuellement la formule monstre.
     *
     * @param  array{
     *     life_dice_total?: int|null,
     *     life_dice?: string|null,
     *     life_formula?: string|null,
     *     clear_explicit_life?: bool
     * }  $payload
     */
    public function apply(
        Creature $creature,
        array $payload,
        ?Npc $npc = null,
        ?Monster $monster = null,
    ): void {
        $update = [];

        if (array_key_exists('life_dice_total', $payload) && $payload['life_dice_total'] !== null) {
            $total = (int) $payload['life_dice_total'];
            if ($total < 0 || $total > 100000) {
                throw ValidationException::withMessages([
                    'life_dice_total' => 'La part des dés est hors limites.',
                ]);
            }
            $update['life_dice_total'] = $total;
        }

        if (array_key_exists('life_dice', $payload)) {
            $raw = $payload['life_dice'];
            if ($raw === null || trim((string) $raw) === '') {
                $update['life_dice'] = null;
            } else {
                $normalized = CreatureLifeDie::normalizeClassDie((string) $raw);
                if ($normalized === null) {
                    throw ValidationException::withMessages([
                        'life_dice' => 'Dé de vie invalide (attendu 1d6, 1d8, 1d10 ou 1d12).',
                    ]);
                }
                $update['life_dice'] = $normalized;
            }
        }

        if (! empty($payload['clear_explicit_life'])) {
            $update['life'] = null;
        }

        if ($update !== []) {
            $creature->update($update);
        }

        if ($monster !== null && array_key_exists('life_formula', $payload)) {
            $formula = $payload['life_formula'];
            $trimmed = is_string($formula) ? trim($formula) : '';
            if (strlen($trimmed) > 64) {
                throw ValidationException::withMessages([
                    'life_formula' => 'La formule de PV est trop longue.',
                ]);
            }
            $monster->update(['life_formula' => $trimmed === '' ? null : $trimmed]);
            $extracted = CreatureLifeDie::extractDieFromFormula($trimmed !== '' ? $trimmed : null);
            if ($extracted !== null && ! array_key_exists('life_dice', $payload)) {
                $creature->update(['life_dice' => $extracted]);
            }
        }

        $creature->refresh();
        $npc?->refresh();
        $monster?->refresh();
    }

    /**
     * Rattrapage rétroactif si le mod. de Vitalité (positif) augmente.
     *
     * @param  array{level: int, vitality_modifier: int, life_max: int, life_forced: bool}  $before
     * @param  array{level: int, vitality_modifier: int, life_max: int, life_forced: bool}  $after
     * @return array{previous_mod: int, next_mod: int, level: int, hp_delta: int, life_forced: bool}|null
     */
    public function catchUp(array $before, array $after): ?array
    {
        $previous = max(0, (int) $before['vitality_modifier']);
        $next = max(0, (int) $after['vitality_modifier']);
        $delta = $next - $previous;
        if ($delta <= 0) {
            return null;
        }
        $level = max(1, (int) $after['level']);

        return [
            'previous_mod' => $previous,
            'next_mod' => $next,
            'level' => $level,
            'hp_delta' => $delta * $level,
            'life_forced' => (bool) $after['life_forced'],
        ];
    }

    /**
     * Applique le rattrapage : un total forcé reçoit le gain ; sinon la formule a déjà suivi.
     */
    public function recalculate(Creature $creature, int $hpDelta): void
    {
        if ($hpDelta <= 0) {
            throw ValidationException::withMessages([
                'hp_delta' => 'Le rattrapage de PV doit être positif.',
            ]);
        }
        if (! $this->isForcedLife($creature)) {
            return;
        }
        $current = (int) round((float) $creature->life);
        $creature->update(['life' => (string) ($current + $hpDelta)]);
        $creature->refresh();
    }

    private function isForcedLife(Creature $creature): bool
    {
        $raw = $creature->life;
        if ($raw === null || $raw === '') {
            return false;
        }
        // A formula in `life` is not a forced numeric total. Casting it with
        // (float) yields 0 and would replace the formula with the catch-up delta.
        if (! is_numeric($raw)) {
            return false;
        }

        return (float) $raw != 0.0;
    }
}
