<?php

declare(strict_types=1);

namespace App\Services\Creature;

use App\Models\Entity\Creature;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Services\Characteristic\Formula\ContextFormulaValidator;
use App\Services\Characteristic\Getter\CharacteristicGetterService;
use App\Services\Characteristic\Limit\CharacteristicLimitService;
use App\Services\Creature\Runtime\CreatureRuntimeStatsService;
use App\Support\Creature\CreatureComposableBonusMetaAliases;
use App\Support\Creature\CreatureComposableColumns;
use App\Support\Npc\Career\NpcCareerAbilityMutator;
use App\Support\Npc\Career\NpcCareerRules;
use App\Support\Npc\Career\NpcCareerScoreBase;
use App\Support\Npc\Career\NpcCareerSheet;
use App\Support\Npc\NpcSheetMastery;
use App\Support\Npc\NpcStatOverrides;
use App\Support\Profile\ProfileMasteryColumns;
use Illuminate\Validation\ValidationException;

/**
 * Lit et écrit une caractéristique depuis la fiche Full (bonus, formule ou total forcé).
 *
 * @example app(CreatureSheetCharacteristicMutator::class)->apply($creature, 'vitality', 'bonus', '1', 'npc')
 */
final class CreatureSheetCharacteristicMutator
{
    public function __construct(
        private readonly CreatureComposableCharacteristicsPersister $persister,
        private readonly ContextFormulaValidator $formulas,
        private readonly CharacteristicGetterService $getter,
        private readonly CharacteristicLimitService $limits,
        private readonly CreatureRuntimeStatsService $runtime,
    ) {}

    /**
     * État d’édition d’une colonne composable.
     *
     * @return array<string, mixed>
     */
    public function show(Creature $creature, string $column, string $runtimeEntity, ?Monster $monster = null, ?Npc $npc = null): array
    {
        $this->assertColumn($column);
        $def = $this->definition($column, $runtimeEntity);
        $context = CreatureComposableColumns::contextColumn($column);
        $forced = $this->text($creature->{$column});
        $bonus = $this->text($creature->{$context});
        $masteryColumn = $this->masteryColumn($column);
        $saveColumn = $this->saveMasteryColumn($column);
        $percentColumn = $this->resistancePercentColumn($column);
        $career = $npc !== null ? app(NpcCareerAbilityMutator::class) : null;
        $key = (string) ($def['key'] ?? $column.'_creature');
        $row = $this->resolvedRow($creature, $key, $runtimeEntity);
        $level = (int) ($creature->level ?? 1);
        $shownBonus = $this->sheetBonus($npc, $creature, $column, $bonus);
        $formula = app(CreatureSheetFormulaPresenter::class)->present(
            $row,
            $def,
            $column,
            $npc,
            $level > 0 ? $level : 1,
            $shownBonus,
        );

        return [
            'column' => $column,
            'context_column' => $context,
            'key' => $key,
            'label' => (string) ($def['name'] ?? $column),
            'formula_display' => $formula['formula_display'],
            'formula_parts' => $formula['parts'],
            'forced' => $forced,
            'bonus' => $shownBonus,
            'force' => $this->isForced($forced),
            'computed' => $row['value'] ?? $this->computedTotal($creature, $key, $runtimeEntity),
            'limits' => [
                'min' => $def['limit_min'] ?? $def['min'] ?? null,
                'default' => $def['default_value'] ?? null,
                'max' => $def['limit_max'] ?? $def['max'] ?? null,
            ],
            'mastery_column' => $masteryColumn,
            'mastery' => $this->masteryRank($monster, $npc, $masteryColumn),
            'mastery_max' => $masteryColumn !== null ? 2 : null,
            'save_mastery_column' => $saveColumn,
            'save_mastery' => $this->saveRank($monster, $npc, $saveColumn),
            'resistance_percent_column' => $percentColumn,
            'resistance_percent' => $percentColumn !== null ? (int) ($creature->{$percentColumn} ?? 0) : null,
            'career' => $career !== null && $npc !== null
                ? $this->careerNote($npc, $column, $career)
                : null,
            'origins' => $this->origins($monster, $npc, $masteryColumn ?? $saveColumn, $level > 0 ? $level : 1),
            'life_tools' => $column === 'life'
                ? app(CreatureLifeDiceSheetService::class)->context($creature, $runtimeEntity, $npc, $monster)
                : null,
        ];
    }

    /**
     * Enregistre le bonus ou le total forcé, puis l’écart de carrière si c’est un PNJ.
     *
     * @param  'bonus'|'forced'  $mode
     */
    public function apply(
        Creature $creature,
        string $column,
        string $mode,
        mixed $value,
        string $runtimeEntity,
        ?Npc $npc = null,
        ?Monster $monster = null,
        mixed $mastery = null,
        mixed $saveMastery = null,
        mixed $resistancePercent = null,
        bool $resetCareer = false,
    ): void {
        $this->assertColumn($column);
        if ($resetCareer && $npc !== null) {
            app(NpcCareerAbilityMutator::class)->resetColumn($npc, $column);
            $npc->refresh();
            $creature->refresh();

            return;
        }
        if (! in_array($mode, ['bonus', 'forced'], true)) {
            throw ValidationException::withMessages(['mode' => 'Mode de saisie inconnu.']);
        }

        $normalized = $this->persister->normalizeValue($value);
        $field = $mode === 'forced' ? $column : CreatureComposableColumns::contextColumn($column);
        $this->assertValue($field, $column, $normalized, $runtimeEntity);

        $payload = $mode === 'forced'
            ? [$column => $normalized, CreatureComposableColumns::contextColumn($column) => null]
            : [$column => null, CreatureComposableColumns::contextColumn($column) => $normalized];

        if (
            $mode === 'forced'
            && $normalized !== null
            && is_numeric($normalized)
            && (float) $normalized == 0.0
        ) {
            $payload[$column] = null;
        }

        $this->persister->apply($creature, $payload);

        if ($resistancePercent !== null) {
            $this->applyResistancePercent($creature, $column, $resistancePercent);
        }

        if ($mastery !== null) {
            $this->applyMastery($monster, $npc, $column, $mastery);
        }
        if ($saveMastery !== null) {
            $this->applySaveMastery($monster, $npc, $column, $saveMastery);
        }

        if ($npc !== null && in_array($column, NpcCareerRules::ABILITIES, true)) {
            $npc->refresh();
            $npc->load('creature');
            NpcStatOverrides::refresh($npc, $payload);
        }

        $creature->refresh();
    }

    private function applyMastery(?Monster $monster, ?Npc $npc, string $column, mixed $mastery): void
    {
        $masteryColumn = $this->masteryColumn($column);
        if ($masteryColumn === null) {
            return;
        }
        $tier = (int) $mastery;
        if ($tier < 0 || $tier > 2) {
            throw ValidationException::withMessages(['mastery' => 'La maîtrise vaut 0, 1 ou 2.']);
        }
        if (! in_array($masteryColumn, ProfileMasteryColumns::SKILL_COLUMNS, true)) {
            throw ValidationException::withMessages(['mastery' => 'Cette caractéristique n’a pas de maîtrise.']);
        }
        if ($monster !== null) {
            $monster->update([$masteryColumn => $tier]);

            return;
        }
        if ($npc !== null) {
            app(NpcCareerAbilityMutator::class)->setSkillRank($npc, $masteryColumn, $tier);
        }
    }

    private function applySaveMastery(?Monster $monster, ?Npc $npc, string $column, mixed $mastery): void
    {
        $saveColumn = $this->saveMasteryColumn($column);
        if ($saveColumn === null) {
            return;
        }
        $tier = (int) $mastery;
        if ($tier < 0 || $tier > 1) {
            throw ValidationException::withMessages(['save_mastery' => 'La sauvegarde vaut 0 ou 1.']);
        }
        if ($monster !== null) {
            $monster->update([$saveColumn => $tier]);

            return;
        }
        if ($npc !== null) {
            app(NpcCareerAbilityMutator::class)->setSaveMastery($npc, $saveColumn, $tier);
        }
    }

    private function applyResistancePercent(Creature $creature, string $column, mixed $percent): void
    {
        $percentColumn = $this->resistancePercentColumn($column);
        if ($percentColumn === null) {
            return;
        }
        $value = (int) $percent;
        if (! in_array($value, [-100, -50, 0, 50, 100], true)) {
            throw ValidationException::withMessages(['resistance_percent' => 'Le palier vaut −100, −50, 0, 50 ou 100.']);
        }
        $creature->update([$percentColumn => $value === 0 ? null : (string) $value]);
    }

    private function assertColumn(string $column): void
    {
        if (! CreatureComposableColumns::isComposable($column)) {
            throw ValidationException::withMessages(['column' => 'Caractéristique non modifiable.']);
        }
    }

    private function assertValue(string $field, string $column, ?string $value, string $runtimeEntity): void
    {
        if ($value === null) {
            return;
        }
        $def = $this->definition($column, $runtimeEntity);
        $key = (string) ($def['key'] ?? $column.'_creature');
        $errors = $this->formulas->validate($value, $key);
        if ($errors !== []) {
            throw ValidationException::withMessages([$field => $errors]);
        }
        $trimmed = trim($value);
        if (! is_numeric($trimmed)) {
            return;
        }
        if ((float) $trimmed !== (float) (int) $trimmed) {
            throw ValidationException::withMessages([$field => 'La valeur doit être un entier.']);
        }
        $result = $this->limits->validateSingle($key, (int) $trimmed, $runtimeEntity);
        if (! $result->isValid()) {
            $messages = [];
            foreach ($result->getErrors() as $error) {
                $messages[] = $error['message'] ?? 'Valeur hors limites.';
            }
            throw ValidationException::withMessages([$field => $messages !== [] ? $messages : ['Valeur hors limites.']]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function definition(string $column, string $runtimeEntity): array
    {
        $def = $this->getter->getDefinitionByField($column, $runtimeEntity);
        if (! is_array($def)) {
            $alias = CreatureComposableBonusMetaAliases::characteristicKeyFor($column);
            $def = $alias !== null ? $this->getter->getDefinition($alias, $runtimeEntity) : null;
        }

        return is_array($def) ? $def : [];
    }

    private function computedTotal(Creature $creature, string $key, string $runtimeEntity): mixed
    {
        if ($key === '') {
            return null;
        }
        $resolved = $this->runtime->resolve($creature, $runtimeEntity);
        $row = $resolved['computed'][$key] ?? null;
        if (is_array($row) && array_key_exists('value', $row)) {
            return $row['value'];
        }

        return null;
    }

    private function masteryColumn(string $column): ?string
    {
        $map = [
            'acrobatie_bonus' => 'acrobatics_mastery',
            'discretion_bonus' => 'stealth_mastery',
            'escamotage_bonus' => 'sleight_of_hand_mastery',
            'athletisme_bonus' => 'athletics_mastery',
            'intimidation_bonus' => 'intimidation_mastery',
            'dressage_bonus' => 'animal_handling_mastery',
            'medecine_bonus' => 'medicine_mastery',
            'nature_bonus' => 'nature_mastery',
            'perception_bonus' => 'perception_mastery',
            'perspicacite_bonus' => 'insight_mastery',
            'survie_bonus' => 'survival_mastery',
            'arcane_bonus' => 'arcana_mastery',
            'histoire_bonus' => 'history_mastery',
            'investigation_bonus' => 'investigation_mastery',
            'religion_bonus' => 'religion_mastery',
            'supercherie_bonus' => 'deception_mastery',
            'representation_bonus' => 'performance_mastery',
            'persuasion_bonus' => 'persuasion_mastery',
        ];

        return $map[$column] ?? null;
    }

    private function saveMasteryColumn(string $column): ?string
    {
        $map = [
            'save_strength_bonus' => 'save_strength_mastery',
            'save_intelligence_bonus' => 'save_intelligence_mastery',
            'save_agility_bonus' => 'save_agility_mastery',
            'save_chance_bonus' => 'save_chance_mastery',
            'save_vitality_bonus' => 'save_vitality_mastery',
            'save_wisdom_bonus' => 'save_wisdom_mastery',
        ];

        return $map[$column] ?? null;
    }

    private function resistancePercentColumn(string $column): ?string
    {
        if (str_starts_with($column, 'res_fixe_')) {
            return 'res_'.substr($column, strlen('res_fixe_'));
        }
        if (str_starts_with($column, 'res_')) {
            return $column;
        }

        return null;
    }

    private function masteryRank(?Monster $monster, ?Npc $npc, ?string $masteryColumn): ?int
    {
        if ($masteryColumn === null) {
            return null;
        }
        if ($monster !== null) {
            return (int) ($monster->{$masteryColumn} ?? 0);
        }
        if ($npc === null) {
            return null;
        }
        $sheet = NpcSheetMastery::rank($npc, $masteryColumn);
        if ($sheet !== null) {
            return $sheet;
        }
        $profile = $this->npcProfile($npc);
        $career = app(NpcCareerAbilityMutator::class)->careerSkillRank($npc, $masteryColumn);

        return max((int) ($profile[$masteryColumn] ?? 0), $career);
    }

    private function saveRank(?Monster $monster, ?Npc $npc, ?string $saveColumn): ?int
    {
        if ($saveColumn === null) {
            return null;
        }
        if ($monster !== null) {
            return (int) ($monster->{$saveColumn} ?? 0);
        }
        if ($npc === null) {
            return null;
        }
        $profile = $this->npcProfile($npc);
        $career = app(NpcCareerAbilityMutator::class)->careerSaveRank($npc, $saveColumn);

        return max((int) ($profile[$saveColumn] ?? 0), $career);
    }

    /**
     * @return array<string, int>
     */
    private function npcProfile(Npc $npc): array
    {
        $sheet = app(NpcCareerSheet::class)->forNpc($npc, null, true);
        $profile = $sheet['active']['mastery_profile'] ?? [];

        return is_array($profile) ? $profile : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function careerNote(Npc $npc, string $column, NpcCareerAbilityMutator $career): ?array
    {
        $npc->loadMissing('creature');
        $levels = is_array($npc->career['levels'] ?? null) ? $npc->career['levels'] : [];
        $lines = [];
        $currentLevel = (int) ($npc->creature?->level ?? 1);
        if (in_array($column, NpcCareerRules::ABILITIES, true)) {
            $score = $levels[1]['scores'][$column] ?? $levels['1']['scores'][$column] ?? null;
            if (is_numeric($score) && (int) $score !== 8) {
                $lines[] = ['text' => 'Niveau 1 : score '.(int) $score, 'future' => false];
            }
            foreach ([4, 10, 16] as $choiceLevel) {
                $grant = $levels[$choiceLevel]['ability']['grants'][$column]
                    ?? $levels[(string) $choiceLevel]['ability']['grants'][$column]
                    ?? 0;
                if ((int) $grant > 0) {
                    $lines[] = [
                        'text' => 'Niveau '.$choiceLevel.' : +'.(int) $grant,
                        'future' => $choiceLevel > $currentLevel,
                    ];
                }
            }
        }
        $skill = $career->masteryColumnForBonus($column);
        $save = $career->saveColumnForBonus($column);
        $resettable = false;
        if ($skill !== null) {
            foreach ($levels as $row) {
                if (! is_array($row)) {
                    continue;
                }
                if (in_array($skill, $row['skills'] ?? [], true) || in_array($skill, $row['expertises'] ?? [], true)) {
                    $resettable = true;
                }
            }
        }
        if ($save !== null) {
            foreach ($levels as $row) {
                if (is_array($row) && in_array($save, $row['saves'] ?? [], true)) {
                    $resettable = true;
                }
            }
        }
        if ($lines === [] && ! $resettable) {
            return null;
        }

        return [
            'lines' => $lines,
            'resettable' => $resettable || $lines !== [],
        ];
    }

    /**
     * @return list<array{text: string, future: bool}>
     */
    private function origins(?Monster $monster, ?Npc $npc, ?string $masteryColumn, int $level): array
    {
        if ($masteryColumn === null) {
            return [];
        }
        $presenter = app(CreatureSheetMasteryOrigins::class);
        if ($monster !== null) {
            return $presenter->forMonster($monster, $masteryColumn);
        }
        if ($npc !== null) {
            return $presenter->forNpc($npc, $masteryColumn, $level);
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvedRow(Creature $creature, string $key, string $runtimeEntity): array
    {
        if ($key === '') {
            return [];
        }
        $resolved = $this->runtime->resolve($creature, $runtimeEntity);
        $row = $resolved['computed'][$key] ?? null;

        return is_array($row) ? $row : [];
    }

    /**
     * Le champ bonus n’affiche pas l’ancien encodage des points de carrière.
     */
    private function sheetBonus(?Npc $npc, Creature $creature, string $column, ?string $bonus): ?string
    {
        if ($bonus === null || $npc === null || ! in_array($column, NpcCareerRules::ABILITIES, true)) {
            return $bonus;
        }
        if (NpcStatOverrides::isOverridden($npc, CreatureComposableColumns::contextColumn($column))) {
            return $bonus;
        }
        $level = (int) ($creature->level ?? 1);
        $score = app(NpcCareerScoreBase::class)->scores($creature, $level > 0 ? $level : 1)[$column] ?? null;
        if ($score !== null && is_numeric($bonus) && (int) $bonus === $score - 8) {
            return null;
        }

        return $bonus;
    }

    private function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function isForced(?string $value): bool
    {
        if ($value === null) {
            return false;
        }

        return ! (is_numeric($value) && (float) $value == 0.0);
    }
}
