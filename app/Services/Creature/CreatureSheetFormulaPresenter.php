<?php

declare(strict_types=1);

namespace App\Services\Creature;

use App\Models\Entity\Npc;
use App\Support\Npc\Career\NpcCareerRules;

/**
 * Formule lisible et valeurs réelles pour le modal d’édition Full.
 *
 * @example app(CreatureSheetFormulaPresenter::class)->present($row, $def, 'ini', $npc, 4, null)
 */
final class CreatureSheetFormulaPresenter
{
    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $def
     * @return array{formula_display: string, parts: list<array{label: string, value: string, future: bool}>}
     */
    public function present(
        array $row,
        array $def,
        string $column,
        ?Npc $npc,
        int $level,
        ?string $bonusRaw,
    ): array {
        if (($row['source'] ?? '') === 'total_column') {
            return [
                'formula_display' => 'valeur forcée',
                'parts' => [[
                    'label' => 'Valeur forcée',
                    'value' => $this->format($row['value'] ?? $row['total'] ?? null),
                    'future' => false,
                ]],
            ];
        }

        $parts = in_array($column, NpcCareerRules::ABILITIES, true) && $npc !== null
            ? $this->careerParts($npc, $column, $level, $row)
            : $this->formulaParts($row, $def);

        $parts[] = [
            'label' => 'Consommable',
            'value' => $this->format($this->placeholderSum($row, '_consumable')),
            'future' => false,
        ];
        $parts[] = [
            'label' => 'Sort ou capacité',
            'value' => $this->format($this->placeholderSum($row, '_spell')),
            'future' => false,
        ];
        $parts[] = [
            'label' => 'Trait',
            'value' => $this->format($row['trait'] ?? 0),
            'future' => false,
        ];
        $parts[] = [
            'label' => 'État',
            'value' => $this->format($row['condition'] ?? 0),
            'future' => false,
        ];
        $parts[] = [
            'label' => 'Bonus',
            'value' => $bonusRaw === null || trim($bonusRaw) === '' ? '0' : trim($bonusRaw),
            'future' => false,
        ];

        $labels = [];
        foreach ($parts as $part) {
            if ($part['future']) {
                continue;
            }
            $labels[] = $part['label'];
        }

        return [
            'formula_display' => implode(' + ', $labels),
            'parts' => $parts,
        ];
    }

    /**
     * @return list<array{label: string, value: string, future: bool}>
     */
    private function careerParts(Npc $npc, string $column, int $level, array $row): array
    {
        $levels = is_array($npc->career['levels'] ?? null) ? $npc->career['levels'] : [];
        $score = $levels[1]['scores'][$column] ?? $levels['1']['scores'][$column] ?? 8;
        $parts = [[
            'label' => 'Choix niveau 1',
            'value' => (string) (int) $score,
            'future' => false,
        ]];
        foreach ([4, 10, 16] as $choiceLevel) {
            $grant = (int) ($levels[$choiceLevel]['ability']['grants'][$column]
                ?? $levels[(string) $choiceLevel]['ability']['grants'][$column]
                ?? 0);
            if ($grant === 0) {
                continue;
            }
            $parts[] = [
                'label' => 'Choix niveau '.$choiceLevel,
                'value' => '+'.$grant,
                'future' => $choiceLevel > $level,
            ];
        }
        $parts[] = [
            'label' => 'Équipement',
            'value' => $this->format($row['object'] ?? 0),
            'future' => false,
        ];

        return $parts;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $def
     * @return list<array{label: string, value: string, future: bool}>
     */
    private function formulaParts(array $row, array $def): array
    {
        $parts = [];
        $hasEquipment = false;
        $literal = $this->leadingLiteral((string) ($row['formula'] ?? $def['formula'] ?? ''));
        if ($literal !== null) {
            $parts[] = [
                'label' => 'Base',
                'value' => $this->format($literal),
                'future' => false,
            ];
        }
        $mastery = $this->masteryPart($row);
        foreach ($row['placeholders'] ?? [] as $placeholder) {
            if (! is_array($placeholder)) {
                continue;
            }
            $id = (string) ($placeholder['id'] ?? '');
            if ($id === '' || str_contains($id, '_consumable') || str_contains($id, '_spell')) {
                continue;
            }
            if ($mastery !== null && ($id === 'mastery_bonus_creature' || str_ends_with($id, '_mastery_profile'))) {
                continue;
            }
            if ($id === 'base') {
                $base = (float) ($placeholder['value'] ?? 0);
                if ($base == 0.0) {
                    continue;
                }
                $parts[] = [
                    'label' => $this->baseLabel($def, $base),
                    'value' => $this->format($base),
                    'future' => false,
                ];

                continue;
            }
            if (str_contains($id, '_object')) {
                $hasEquipment = true;
                $parts[] = [
                    'label' => 'Équipement',
                    'value' => $this->format($placeholder['value'] ?? 0),
                    'future' => false,
                ];

                continue;
            }
            $parts[] = [
                'label' => $this->placeholderLabel($id),
                'value' => $this->format($placeholder['value'] ?? 0),
                'future' => false,
            ];
        }
        if ($mastery !== null) {
            $parts[] = $mastery;
        }
        if (! $hasEquipment) {
            $parts[] = [
                'label' => 'Équipement',
                'value' => $this->format($row['object'] ?? 0),
                'future' => false,
            ];
        }

        return $parts;
    }

    /**
     * @param  array<string, mixed>  $def
     */
    private function baseLabel(array $def, float $base): string
    {
        $default = $def['default_value'] ?? null;
        if (is_numeric($default) && (float) $default === $base) {
            return 'Base';
        }

        return 'Base';
    }

    private function placeholderLabel(string $id): string
    {
        $labels = [
            'modifier_strength_creature' => 'mod. For',
            'modifier_intelligence_creature' => 'mod. Int',
            'modifier_agility_creature' => 'mod. Agi',
            'modifier_chance_creature' => 'mod. Cha',
            'modifier_vitality_creature' => 'mod. Vit',
            'modifier_wisdom_creature' => 'mod. Sag',
            'mastery_bonus_creature' => 'bonus maîtrise',
            'level_creature' => 'niveau',
            'hit_dice_creature' => 'dé de vie',
        ];
        if (isset($labels[$id])) {
            return $labels[$id];
        }
        if (str_ends_with($id, '_mastery_profile')) {
            return 'maîtrise';
        }

        return $id;
    }

    /**
     * Montant réel de maîtrise ou d’expertise, ou null si la formule n’en a pas.
     *
     * @param  array<string, mixed>  $row
     * @return array{label: string, value: string, future: bool}|null
     */
    private function masteryPart(array $row): ?array
    {
        $bonus = null;
        $rank = null;
        foreach ($row['placeholders'] ?? [] as $placeholder) {
            if (! is_array($placeholder)) {
                continue;
            }
            $id = (string) ($placeholder['id'] ?? '');
            if ($id === 'mastery_bonus_creature') {
                $bonus = (float) ($placeholder['value'] ?? 0);
            }
            if (str_ends_with($id, '_mastery_profile')) {
                $rank = (int) ($placeholder['value'] ?? 0);
            }
        }
        if ($bonus === null || $rank === null) {
            return null;
        }

        return [
            'label' => $rank >= 2 ? 'Expertise' : 'Maîtrise',
            'value' => $this->format($bonus * max(0, $rank)),
            'future' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function placeholderSum(array $row, string $suffix): float
    {
        $sum = 0.0;
        foreach ($row['placeholders'] ?? [] as $placeholder) {
            if (! is_array($placeholder)) {
                continue;
            }
            $id = (string) ($placeholder['id'] ?? '');
            if (str_contains($id, $suffix)) {
                $sum += (float) ($placeholder['value'] ?? 0);
            }
        }

        return $sum;
    }

    private function leadingLiteral(string $formula): ?float
    {
        if (preg_match('/^\s*(\d+(?:\.\d+)?)\s*\+/', $formula, $match) !== 1) {
            return null;
        }

        return (float) $match[1];
    }

    private function format(mixed $value): string
    {
        if (! is_numeric($value)) {
            return '0';
        }
        $number = (float) $value;
        if (abs($number - round($number)) < 0.001) {
            return (string) (int) round($number);
        }

        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    }
}
