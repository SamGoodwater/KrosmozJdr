<?php

declare(strict_types=1);

namespace App\Services\Creature\Runtime;

use App\Models\SpellDegree;
use App\Models\SpellDegreeEffect;
use App\Services\Characteristic\Formula\FormulaResolutionService;
use App\Services\Characteristic\Formula\SafeExpressionEvaluator;
use Illuminate\Database\Eloquent\Model;

/**
 * Somme les effets « Ajout » / « Retrait » des degrés actifs d’un trait ou d’un état.
 *
 * Un dé est pris à sa moyenne, pour que la fiche reste stable.
 *
 * @example app(CreatureDegreeBonusAggregator::class)->aggregate($creature->creatureTraits, 4, 'npc')
 */
final class CreatureDegreeBonusAggregator
{
    public function __construct(
        private readonly FormulaResolutionService $formulas,
        private readonly CreatureObjectBonusToCreatureVariables $objectBonusMerger,
    ) {}

    /**
     * @param  iterable<int, Model>  $owners  Traits ou états portant une relation `degrees`
     * @return array<string, float> Clé caractéristique créature => montant
     */
    public function aggregate(iterable $owners, int $level, string $entity): array
    {
        $totals = [];
        $variables = [
            'level' => $level,
            'level_creature' => $level,
        ];

        foreach ($owners as $owner) {
            if (! $owner instanceof Model || ! method_exists($owner, 'degrees')) {
                continue;
            }
            $owner->loadMissing(['degrees.effects.subEffect']);
            $degree = $this->activeDegree($owner, $level);
            if ($degree === null) {
                continue;
            }
            foreach ($degree->effects as $effect) {
                $delta = $this->effectDelta($effect, $variables);
                if ($delta === null || $delta['amount'] === 0.0) {
                    continue;
                }
                $creatureKey = $this->creatureKey($delta['characteristic'], $entity);
                if ($creatureKey === null) {
                    continue;
                }
                $totals[$creatureKey] = ($totals[$creatureKey] ?? 0.0) + $delta['amount'];
            }
        }

        return $totals;
    }

    /**
     * Degré le plus haut dont le niveau requis est atteint.
     */
    private function activeDegree(Model $owner, int $level): ?SpellDegree
    {
        $eligible = $owner->degrees
            ->filter(fn (SpellDegree $degree): bool => (int) ($degree->required_level ?? 0) <= $level)
            ->sortBy([
                ['required_level', 'desc'],
                ['position', 'desc'],
            ]);

        $degree = $eligible->first();

        return $degree instanceof SpellDegree ? $degree : null;
    }

    /**
     * @param  array<string, int>  $variables
     * @return array{characteristic: string, amount: float}|null
     */
    private function effectDelta(SpellDegreeEffect $effect, array $variables): ?array
    {
        $slug = (string) ($effect->subEffect?->slug ?? '');
        $sign = match ($slug) {
            'booster' => 1.0,
            'retirer' => -1.0,
            default => null,
        };
        if ($sign === null) {
            return null;
        }

        $params = is_array($effect->params) ? $effect->params : [];
        $characteristic = trim((string) ($params['characteristic'] ?? ''));
        if ($characteristic === '') {
            return null;
        }

        $amount = $this->numericValue($effect, $params, $variables);
        if ($amount === null) {
            return null;
        }

        return [
            'characteristic' => $characteristic,
            'amount' => $sign * $amount,
        ];
    }

    /**
     * @param  array<string, mixed>  $params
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

    /**
     * Clé d’effet (`pm`, `movement_points_spell`, `strong`) → clé runtime créature.
     */
    private function creatureKey(string $effectKey, string $entity): ?string
    {
        if (str_ends_with($effectKey, '_creature')) {
            return $effectKey;
        }

        foreach (['_spell', '_consumable', '_object'] as $suffix) {
            if (str_ends_with($effectKey, $suffix)) {
                $creatureKey = substr($effectKey, 0, -strlen($suffix)).'_creature';
                $mapped = $this->objectBonusMerger->mapToCharacteristicKeys($entity, [
                    substr($effectKey, 0, -strlen($suffix)) => 1,
                ]);

                return array_key_first($mapped) ?? $creatureKey;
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

        $mapped = $this->objectBonusMerger->mapToCharacteristicKeys($entity, [$short => 1]);

        return array_key_first($mapped);
    }
}
