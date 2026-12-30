<?php

declare(strict_types=1);

namespace App\Services\Creature;

use App\Models\Entity\Consumable;
use App\Models\Entity\Creature;
use App\Models\SpellDegreeEffect;
use App\Models\User;
use App\Services\Jdr\DiceFormulaService;
use App\Support\Entity\JsonBonusValue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Repos court et long d’une créature : soins d’inventaire, jets, effets qui prennent fin.
 *
 * Les actuels de séance (PV, PA, PM, Wakfu, dés de vie, épuisement) restent côté client.
 *
 * @example
 * app(CreatureRestService::class)->healingConsumables($npc->creature, $user);
 */
final class CreatureRestService
{
    public const KIND_SHORT = 'short';

    public const KIND_LONG = 'long';

    private const HEAL_BONUS_KEYS = ['life_points_restore', 'soin', 'soin_consumable', 'heal'];

    public function __construct(
        private readonly CreatureTemporaryEffectService $effects,
        private readonly DiceFormulaService $dice,
    ) {}

    /**
     * Consommables d’inventaire qui rendent des PV s’ils sont mangés pendant un repos court.
     *
     * @return list<array{id: int, name: string, quantity: int, heal: int, formula: string, has_dice: bool}>
     *
     * @example
     * $service->healingConsumables($creature, $user)[0]['name'] ?? null;
     */
    public function healingConsumables(Creature $creature, ?User $viewer = null): array
    {
        $viewer ??= auth()->user();
        $creature->loadMissing('consumables');
        $rows = [];

        foreach ($creature->consumables as $consumable) {
            if (! $consumable instanceof Consumable) {
                continue;
            }
            if (Gate::forUser($viewer)->denies('view', $consumable)) {
                continue;
            }
            $quantity = (int) ($consumable->pivot->quantity ?? 0);
            if ($quantity < 1) {
                continue;
            }
            $spec = $this->healSpec($creature, $consumable);
            if ($spec['heal'] < 1 && ! $spec['has_dice']) {
                continue;
            }
            $rows[] = [
                'id' => (int) $consumable->id,
                'name' => (string) $consumable->name,
                'quantity' => $quantity,
                'heal' => $spec['heal'],
                'formula' => $spec['formula'],
                'has_dice' => $spec['has_dice'],
            ];
        }

        usort($rows, fn (array $left, array $right): int => strcasecmp($left['name'], $right['name']));

        return $rows;
    }

    /**
     * Consomme les soins choisis, lance les dés, et retire les effets terminés par ce repos.
     *
     * @param  list<array{id: int, quantity: int}>  $consumables
     * @return array{
     *     effects: list<array<string, mixed>>,
     *     immediate_heal: int,
     *     immediate_temp: int,
     *     immediate_shield: int,
     *     rolls: list<array{id: int, name: string, formula: string, result: int, breakdown: list<string>}>,
     *     expired: list<string>
     * }
     *
     * @example
     * $service->apply($creature, 'short', [['id' => 12, 'quantity' => 1]], $user);
     */
    public function apply(Creature $creature, string $kind, array $consumables, ?User $viewer = null): array
    {
        if (! in_array($kind, [self::KIND_SHORT, self::KIND_LONG], true)) {
            throw ValidationException::withMessages([
                'kind' => ['Ce repos n’existe pas.'],
            ]);
        }
        if ($kind === self::KIND_LONG && $consumables !== []) {
            throw ValidationException::withMessages([
                'consumables' => ['Un repos long rend tous les points de vie, sans consommer ces soins.'],
            ]);
        }
        if ($kind === self::KIND_SHORT) {
            $limit = $this->hitDiceCount($creature);
            $total = 0;
            foreach ($consumables as $selection) {
                $total += max(0, (int) ($selection['quantity'] ?? 0));
            }
            if ($total > $limit) {
                throw ValidationException::withMessages([
                    'consumables' => ['Tu peux utiliser autant de consommables que tes dés de vie.'],
                ]);
            }
        }

        return DB::transaction(function () use ($creature, $kind, $consumables, $viewer): array {
            $heal = 0;
            $temp = 0;
            $shield = 0;
            $rolls = [];

            if ($kind === self::KIND_SHORT) {
                foreach ($consumables as $selection) {
                    $applied = $this->consumeHealingSelection($creature, $selection, $viewer);
                    $heal += $applied['heal'];
                    $temp += $applied['temp'];
                    $shield += $applied['shield'];
                    $rolls = [...$rolls, ...$applied['rolls']];
                }
            }

            $expired = $this->effects->expireEndedByRest($creature, $kind);
            $fresh = $creature->fresh(['temporaryEffects.caster']) ?? $creature;

            return [
                'effects' => $this->effects->listFor($fresh),
                'immediate_heal' => $heal,
                'immediate_temp' => $temp,
                'immediate_shield' => $shield,
                'rolls' => $rolls,
                'expired' => $expired,
            ];
        });
    }

    /**
     * Formule ou montant de soin d’un consommable.
     *
     * @return array{heal: int, formula: string, has_dice: bool}
     *
     * @example
     * $service->healSpec($creature, $bread)['heal']; // 3
     */
    public function healSpec(Creature $creature, Consumable $consumable): array
    {
        $formula = $this->diceHealFormula($consumable);
        if ($formula !== null) {
            $analysis = $this->dice->analyze($formula);
            if ($analysis->isValid) {
                return [
                    'heal' => (int) round((float) $analysis->average),
                    'formula' => $formula,
                    'has_dice' => $this->formulaHasDice($formula),
                ];
            }
        }

        $built = $this->effects->previewConsumable($creature, $consumable);

        return [
            'heal' => max(0, (int) ($built['heal'] ?? 0)),
            'formula' => (string) max(0, (int) ($built['heal'] ?? 0)),
            'has_dice' => false,
        ];
    }

    /**
     * @param  array{id?: mixed, quantity?: mixed}  $selection
     * @return array{heal: int, temp: int, shield: int, rolls: list<array{id: int, name: string, formula: string, result: int, breakdown: list<string>}>}
     */
    private function consumeHealingSelection(Creature $creature, array $selection, ?User $viewer): array
    {
        $id = (int) ($selection['id'] ?? 0);
        $quantity = (int) ($selection['quantity'] ?? 0);
        $consumable = Consumable::query()->find($id);
        if ($consumable === null || Gate::forUser($viewer)->denies('view', $consumable)) {
            throw ValidationException::withMessages([
                'consumables' => ['Ce consommable n’est pas visible.'],
            ]);
        }

        $spec = $this->healSpec($creature, $consumable);
        if ($spec['heal'] < 1 && ! $spec['has_dice']) {
            throw ValidationException::withMessages([
                'consumables' => ['Ce consommable ne rend pas de points de vie.'],
            ]);
        }

        $heal = 0;
        $temp = 0;
        $shield = 0;
        $rolls = [];

        for ($unit = 0; $unit < $quantity; $unit++) {
            $consumed = $this->effects->consume($creature, $consumable);
            $temp += (int) $consumed['immediate_temp'];
            $shield += (int) $consumed['immediate_shield'];

            if ($spec['has_dice']) {
                $rolled = $this->dice->roll($spec['formula']);
                if (! $rolled->isValid) {
                    throw ValidationException::withMessages([
                        'consumables' => [$rolled->error ?: 'Le jet de soin a échoué.'],
                    ]);
                }
                $amount = max(0, (int) round((float) $rolled->result));
                $heal += $amount;
                $rolls[] = [
                    'id' => (int) $consumable->id,
                    'name' => (string) $consumable->name,
                    'formula' => $spec['formula'],
                    'result' => $amount,
                    'breakdown' => $rolled->breakdown,
                ];
            } else {
                $heal += max(0, (int) $consumed['immediate_heal']);
            }
        }

        return [
            'heal' => $heal,
            'temp' => $temp,
            'shield' => $shield,
            'rolls' => $rolls,
        ];
    }

    private function diceHealFormula(Consumable $consumable): ?string
    {
        $consumable->loadMissing(['degrees.effects.subEffect']);
        foreach ($consumable->degrees as $degree) {
            foreach ($degree->effects as $effect) {
                if (! $effect instanceof SpellDegreeEffect) {
                    continue;
                }
                if ((string) ($effect->subEffect?->slug ?? '') !== 'soigner') {
                    continue;
                }
                $params = is_array($effect->params) ? $effect->params : [];
                $raw = $params['value_formula'] ?? $params['value'] ?? null;
                if (is_string($raw) && $this->formulaHasDice($raw) && $this->dice->analyze(trim($raw))->isValid) {
                    return trim($raw);
                }
            }
        }

        $decoded = JsonBonusValue::decode($consumable->bonus);
        if (is_array($decoded)) {
            foreach ($decoded as $key => $value) {
                if (! is_string($key) || ! in_array(strtolower($key), self::HEAL_BONUS_KEYS, true)) {
                    continue;
                }
                if (is_string($value) && $this->formulaHasDice($value) && $this->dice->analyze(trim($value))->isValid) {
                    return trim($value);
                }
            }
        }

        $plain = trim(strip_tags((string) ($consumable->effect ?: '')));
        if ($plain !== '' && preg_match('/(\d*d\d+(?:\s*[+-]\s*\d+)?)/i', $plain, $match) === 1) {
            $candidate = preg_replace('/\s+/', '', $match[1]) ?? $match[1];
            if ($this->dice->analyze($candidate)->isValid) {
                return $candidate;
            }
        }

        return null;
    }

    private function formulaHasDice(string $formula): bool
    {
        return preg_match('/\d*d\d+/i', $formula) === 1;
    }

    /**
     * Nombre de dés de vie : le niveau de la créature.
     *
     * @example
     * $service->hitDiceCount($creature); // 4
     */
    public function hitDiceCount(Creature $creature): int
    {
        return max(0, (int) $creature->level);
    }
}
