<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Entity\CreatureTrait;
use App\Models\Entity\Npc;
use App\Support\Npc\NpcSheetMastery;
use App\Support\Npc\NpcStatOverrides;
use Illuminate\Validation\ValidationException;

/**
 * Choix de scores et de points ou trait, par niveau de carrière.
 *
 * @example app(NpcCareerAbilityMutator::class)->apply($npc, ['scores' => [...]])
 */
final class NpcCareerAbilityMutator
{
    /**
     * Niveaux où un choix de caractéristique est proposé.
     *
     * @return array<string, mixed>
     */
    public function show(Npc $npc): array
    {
        $npc->loadMissing('creature');
        $career = NpcCareer::fromArray(is_array($npc->career) ? $npc->career : null);
        $level = (int) ($npc->creature?->level ?? 1);
        $choices = [];

        foreach (NpcCareerRules::ABILITY_LEVELS as $choiceLevel) {
            $row = $career->level($choiceLevel);
            $traitId = (int) ($row['ability']['trait_id'] ?? 0);
            $choices[] = [
                'level' => $choiceLevel,
                'future' => $choiceLevel > $level,
                'kind' => $choiceLevel === 1 ? 'scores' : 'ability',
                'scores' => $choiceLevel === 1 ? $this->scores($row, $npc) : null,
                'ability' => $choiceLevel === 1 ? null : ($row['ability'] ?? null),
                'trait_name' => $traitId > 0
                    ? CreatureTrait::query()->whereKey($traitId)->value('name')
                    : null,
            ];
        }

        return [
            'level' => $level > 0 ? $level : 1,
            'choices' => $choices,
            'skill_choices' => $this->skillChoices($npc, $career, $level > 0 ? $level : 1),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function apply(Npc $npc, array $input): void
    {
        $npc->loadMissing(['creature', 'breed', 'specialization']);
        $levels = NpcCareer::fromArray(is_array($npc->career) ? $npc->career : null)->levels();

        if (isset($input['scores']) && is_array($input['scores'])) {
            $scores = [];
            foreach (NpcCareerRules::ABILITIES as $ability) {
                if (! array_key_exists($ability, $input['scores'])) {
                    throw ValidationException::withMessages(['scores' => 'Les six caractéristiques doivent être réparties ensemble.']);
                }
                $scores[$ability] = (int) $input['scores'][$ability];
            }
            $levels[1] = array_merge($levels[1] ?? [], ['scores' => $scores]);
        }

        $abilities = is_array($input['abilities'] ?? null) ? $input['abilities'] : [];
        foreach ($abilities as $rawLevel => $ability) {
            $choiceLevel = (int) $rawLevel;
            if (! in_array($choiceLevel, [4, 10, 16], true) || ! is_array($ability)) {
                throw ValidationException::withMessages(['abilities' => 'Choix de niveau inconnu.']);
            }
            $mode = (string) ($ability['mode'] ?? '');
            if ($mode === '') {
                unset($levels[$choiceLevel]['ability']);

                continue;
            }
            if ($mode === 'points') {
                $grants = [];
                foreach (NpcCareerRules::ABILITIES as $name) {
                    $amount = (int) (($ability['grants'][$name] ?? 0));
                    if ($amount > 0) {
                        $grants[$name] = $amount;
                    }
                }
                $levels[$choiceLevel] = array_merge($levels[$choiceLevel] ?? [], [
                    'ability' => ['mode' => 'points', 'grants' => $grants],
                ]);

                continue;
            }
            if ($mode === 'trait') {
                $levels[$choiceLevel] = array_merge($levels[$choiceLevel] ?? [], [
                    'ability' => ['mode' => 'trait', 'trait_id' => (int) ($ability['trait_id'] ?? 0)],
                ]);

                continue;
            }
            throw ValidationException::withMessages(['abilities' => 'Le choix est 2 points ou 1 trait.']);
        }

        $skillChoices = is_array($input['skills'] ?? null) ? $input['skills'] : [];
        if ($skillChoices !== []) {
            NpcSheetMastery::forgetSkills($npc);
        }
        foreach ($skillChoices as $rawLevel => $pick) {
            $choiceLevel = (int) $rawLevel;
            if (! in_array($choiceLevel, NpcCareerRules::SPEC_LEVELS, true) || ! is_array($pick)) {
                throw ValidationException::withMessages(['skills' => 'Choix de compétence inconnu.']);
            }
            $levels[$choiceLevel] = array_merge($levels[$choiceLevel] ?? [], [
                'skills' => $this->columnList($pick['skills'] ?? [], true),
                'expertises' => $this->columnList($pick['expertises'] ?? [], false),
            ]);
        }

        if (isset($input['scores']) || isset($input['abilities'])) {
            $levels = $this->withoutAbilityStats($levels);
        }

        $career = NpcCareer::fromArray(['levels' => $levels]);
        $progression = app(SpecializationProgressionCatalog::class)->forSpecialization($npc->specialization);
        NpcCareerValidator::validate(
            $career,
            $npc->breed_id !== null ? (int) $npc->breed_id : null,
            $progression,
        );

        $npc->career = $career->toArray();
        if (isset($input['scores']) || isset($input['abilities'])) {
            $npc->stat_overrides = $this->withoutAbilityOverrides($npc);
        }
        $npc->save();
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed.capabilities', 'specialization']));
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, int>
     */
    private function scores(array $row, Npc $npc): array
    {
        $scores = [];
        $hasScores = is_array($row['scores'] ?? null);
        foreach (NpcCareerRules::ABILITIES as $ability) {
            if ($hasScores && array_key_exists($ability, $row['scores'])) {
                $scores[$ability] = (int) $row['scores'][$ability];

                continue;
            }
            $stored = $npc->creature?->{$ability};
            $scores[$ability] = is_numeric($stored) ? (int) $stored : 8;
        }

        return $scores;
    }

    /**
     * Les totaux de carrière reprennent la main. Un bonus de fiche (`*_context`) reste un écart.
     *
     * @param  string  $only  Caractéristique unique (reset d’un score). Vide = les six totaux.
     * @return list<string>|null
     */
    private function withoutAbilityOverrides(Npc $npc, string $only = ''): ?array
    {
        $drop = [];
        foreach (NpcCareerRules::ABILITIES as $ability) {
            if ($only !== '' && $ability !== $only) {
                continue;
            }
            $drop[$ability] = 1;
        }
        $kept = [];
        foreach (NpcStatOverrides::columns($npc) as $column) {
            if (! isset($drop[$column])) {
                $kept[] = $column;
            }
        }

        return $kept === [] ? null : $kept;
    }

    /**
     * Les scores forcés de carrière ne doivent plus masquer un choix de points.
     *
     * @param  array<int, array<string, mixed>>  $levels
     * @param  string  $only  Caractéristique unique. Vide = toutes les stats de scores.
     * @return array<int, array<string, mixed>>
     */
    private function withoutAbilityStats(array $levels, string $only = ''): array
    {
        foreach ($levels as $level => $row) {
            if (! is_array($row['stats'] ?? null)) {
                continue;
            }
            foreach (NpcCareerRules::ABILITIES as $ability) {
                if ($only !== '' && $ability !== $only) {
                    continue;
                }
                unset($row['stats'][$ability]);
            }
            if ($row['stats'] === []) {
                unset($row['stats']);
            }
            $levels[$level] = $row;
        }

        return $levels;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function skillChoices(Npc $npc, NpcCareer $career, int $level): array
    {
        $npc->loadMissing(['specialization', 'breed']);
        $progression = app(SpecializationProgressionCatalog::class)->forSpecialization($npc->specialization);
        $style = $career->style();
        $choices = [];
        $classFixed = $this->classFixedMasteries($npc);
        foreach (NpcCareerRules::SPEC_LEVELS as $choiceLevel) {
            $offer = is_array($progression['levels'][$choiceLevel] ?? null) ? $progression['levels'][$choiceLevel] : [];
            $pool = $this->skillPool($offer, $style);
            $expertise = (bool) ($offer['expertise'] ?? false);
            $fixed = $choiceLevel === 1 ? $classFixed : [];
            $saves = $this->fixedSaves($npc, $offer, $style, $choiceLevel);
            if ($pool === [] && (int) ($offer['skill_pick'] ?? 0) === 0 && ! $expertise && $fixed === [] && $saves === []) {
                continue;
            }
            if ($pool === [] && ((int) ($offer['skill_pick'] ?? 0) > 0 || $expertise)) {
                $pool = array_column(NpcCareerRules::skillOptions(), 'column');
            }
            $row = $career->level($choiceLevel);
            $choices[] = [
                'level' => $choiceLevel,
                'future' => $choiceLevel > $level,
                'skill_pick' => (int) ($offer['skill_pick'] ?? 0),
                'points' => (int) ($offer['points'] ?? 0),
                'other_points' => $this->otherSkillPoints($row, $choiceLevel),
                'expertise' => $expertise,
                'style' => $style,
                'source' => $this->skillSourceLabel($npc, $choiceLevel, $style, $pool !== []),
                'fixed' => $fixed,
                'class_masteries' => $classFixed,
                'saves' => $saves,
                'options' => $this->skillOptions($pool),
                'skills' => array_values(array_filter($row['skills'] ?? [], 'is_string')),
                'expertises' => array_values(array_filter($row['expertises'] ?? [], 'is_string')),
            ];
        }

        return $choices;
    }

    /**
     * Points déjà dépensés hors maîtrises et expertises de compétence.
     *
     * @param  array<string, mixed>  $row
     */
    private function otherSkillPoints(array $row, int $level): int
    {
        $languages = array_values(array_filter(
            array_map('intval', is_array($row['languages'] ?? null) ? $row['languages'] : []),
            static fn (int $id): bool => $id > 0,
        ));
        $cost = count($languages)
            + count(is_array($row['tools'] ?? null) ? $row['tools'] : [])
            + count(is_array($row['instruments'] ?? null) ? $row['instruments'] : [])
            + count(is_array($row['games'] ?? null) ? $row['games'] : [])
            + (2 * count(is_array($row['jobs'] ?? null) ? $row['jobs'] : []));
        if ($level === 20) {
            $cost += 2 * count(is_array($row['capabilities'] ?? null) ? $row['capabilities'] : []);
            $cost += 2 * count(is_array($row['aptitudes'] ?? null) ? $row['aptitudes'] : []);
            $cost += isset($row['trait_id']) ? 2 : 0;
        }

        return $cost;
    }

    /**
     * @return list<array{column: string, label: string, rank: int, origin: string}>
     */
    private function classFixedMasteries(Npc $npc): array
    {
        if ($npc->breed === null) {
            return [];
        }
        $fixed = [];
        foreach (NpcCareerRules::skillOptions() as $option) {
            $rank = (int) ($npc->breed->{$option['column']} ?? 0);
            if ($rank <= 0) {
                continue;
            }
            $fixed[] = [
                'column' => $option['column'],
                'label' => $option['label'],
                'rank' => min(2, $rank),
                'origin' => 'Classe '.$npc->breed->name,
            ];
        }

        return $fixed;
    }

    /**
     * @param  array<string, mixed>  $offer
     * @return list<array{column: string, label: string, origin: string}>
     */
    private function fixedSaves(Npc $npc, array $offer, ?string $style, int $level): array
    {
        $saves = [];
        $save = $offer['save'] ?? null;
        if (is_string($save) && $save !== '') {
            $saves[] = [
                'column' => $save,
                'label' => $this->saveLabel($save),
                'origin' => 'Spécialisation '.($npc->specialization?->name ?? ''),
            ];
        }
        $styleSave = $style !== null ? ($offer['style_saves'][$style] ?? null) : null;
        if ($level >= 3 && is_string($styleSave) && $styleSave !== '') {
            $saves[] = [
                'column' => $styleSave,
                'label' => $this->saveLabel($styleSave),
                'origin' => 'Style '.$style,
            ];
        }

        return $saves;
    }

    private function saveLabel(string $column): string
    {
        $flip = array_flip(NpcCareerRules::SAVE_BY_ABILITY);

        return 'Sauvegarde '.($flip[$column] ?? $column);
    }

    private function skillSourceLabel(Npc $npc, int $level, ?string $style, bool $hasChoice): string
    {
        $spec = $npc->specialization?->name ?? 'spécialisation';
        if (! $hasChoice) {
            return 'La spécialisation '.$spec.' fixe les maîtrises de ce niveau.';
        }
        if ($level >= 3 && $style !== null) {
            return 'Choix de la spécialisation '.$spec.', encadrés par le style.';
        }

        return 'Choix de la spécialisation '.$spec.'.';
    }

    /**
     * @param  array<string, mixed>  $offer
     * @return list<string>
     */
    private function skillPool(array $offer, ?string $style): array
    {
        $skills = is_array($offer['skills'] ?? null) ? $offer['skills'] : [];
        $extra = [];
        if ($style !== null) {
            $extra = is_array($offer['style_skills'][$style] ?? null) ? $offer['style_skills'][$style] : [];
        }

        return array_values(array_unique([...$skills, ...$extra]));
    }

    /**
     * @param  list<string>  $pool
     * @return list<array{column: string, label: string}>
     */
    private function skillOptions(array $pool): array
    {
        $labels = array_flip(NpcCareerRules::SKILL_LABELS);
        $options = [];
        foreach ($pool as $column) {
            if (! is_string($column) || ! NpcCareerRules::isSkillColumn($column)) {
                continue;
            }
            $options[] = [
                'column' => $column,
                'label' => (string) ($labels[$column] ?? $column),
            ];
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    private function columnList(mixed $raw, bool $skills): array
    {
        if (! is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $column) {
            if (! is_string($column)) {
                continue;
            }
            $ok = NpcCareerRules::isSkillColumn($column);
            if ($ok) {
                $out[] = $column;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * Retire le choix de carrière qui porte cette caractéristique.
     */
    public function resetColumn(Npc $npc, string $column): void
    {
        $npc->loadMissing(['creature', 'breed', 'specialization']);
        $levels = NpcCareer::fromArray(is_array($npc->career) ? $npc->career : null)->levels();

        if (in_array($column, NpcCareerRules::ABILITIES, true)) {
            $scores = is_array($levels[1]['scores'] ?? null) ? $levels[1]['scores'] : [];
            $scores[$column] = 8;
            $levels[1] = array_merge($levels[1] ?? [], ['scores' => $scores]);
            foreach ([4, 10, 16] as $choiceLevel) {
                $ability = $levels[$choiceLevel]['ability'] ?? null;
                if (! is_array($ability) || ($ability['mode'] ?? '') !== 'points') {
                    continue;
                }
                $grants = is_array($ability['grants'] ?? null) ? $ability['grants'] : [];
                unset($grants[$column]);
                if ($grants === []) {
                    unset($levels[$choiceLevel]['ability']);
                } else {
                    $levels[$choiceLevel]['ability'] = ['mode' => 'points', 'grants' => $grants];
                }
            }
            $levels = $this->withoutAbilityStats($levels, $column);
        }

        $skill = $this->masteryColumnForBonus($column);
        if ($skill !== null) {
            NpcSheetMastery::forget($npc, $skill);
        }
        if ($skill !== null) {
            foreach ($levels as $level => $row) {
                $levels[$level]['skills'] = array_values(array_filter(
                    $row['skills'] ?? [],
                    static fn ($item): bool => $item !== $skill,
                ));
                $levels[$level]['expertises'] = array_values(array_filter(
                    $row['expertises'] ?? [],
                    static fn ($item): bool => $item !== $skill,
                ));
            }
        }

        $save = $this->saveColumnForBonus($column);
        if ($save !== null) {
            foreach ($levels as $level => $row) {
                $levels[$level]['saves'] = array_values(array_filter(
                    $row['saves'] ?? [],
                    static fn ($item): bool => $item !== $save,
                ));
            }
        }

        $career = NpcCareer::fromArray(['levels' => $levels]);
        $npc->career = $career->toArray();
        if (in_array($column, NpcCareerRules::ABILITIES, true)) {
            $npc->stat_overrides = $this->withoutAbilityOverrides($npc, $column);
        }
        $npc->save();
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed.capabilities', 'specialization']));
    }

    /**
     * Pose la maîtrise ou l’expertise d’une compétence au niveau actuel.
     */
    public function setSkillRank(Npc $npc, string $masteryColumn, int $rank): void
    {
        if (! NpcCareerRules::isSkillColumn($masteryColumn) || $rank < 0 || $rank > 2) {
            throw ValidationException::withMessages(['mastery' => 'Maîtrise de compétence invalide.']);
        }
        $npc->loadMissing(['creature', 'specialization']);
        $level = max(1, (int) ($npc->creature?->level ?? 1));
        $levels = NpcCareer::fromArray(is_array($npc->career) ? $npc->career : null)->levels();
        foreach ($levels as $choiceLevel => $row) {
            $levels[$choiceLevel]['skills'] = array_values(array_filter(
                $row['skills'] ?? [],
                static fn ($item): bool => $item !== $masteryColumn,
            ));
            $levels[$choiceLevel]['expertises'] = array_values(array_filter(
                $row['expertises'] ?? [],
                static fn ($item): bool => $item !== $masteryColumn,
            ));
        }
        try {
            if ($rank >= 1) {
                $skillLevel = $this->skillChoiceLevel($npc, $masteryColumn, $level);
                $skills = $levels[$skillLevel]['skills'] ?? [];
                $skills[] = $masteryColumn;
                $levels[$skillLevel]['skills'] = array_values(array_unique($skills));
            }
            if ($rank >= 2) {
                $expertiseLevel = $this->expertiseLevel($level);
                $mastered = false;
                foreach ($levels as $rowLevel => $row) {
                    if ((int) $rowLevel <= $expertiseLevel && in_array($masteryColumn, $row['skills'] ?? [], true)) {
                        $mastered = true;
                        break;
                    }
                }
                if (! $mastered) {
                    $skills = $levels[$expertiseLevel]['skills'] ?? [];
                    $skills[] = $masteryColumn;
                    $levels[$expertiseLevel]['skills'] = array_values(array_unique($skills));
                }
                $expertises = $levels[$expertiseLevel]['expertises'] ?? [];
                $expertises[] = $masteryColumn;
                $levels[$expertiseLevel]['expertises'] = array_values(array_unique($expertises));
            }
            $this->storeCareer($npc, $levels);
        } catch (ValidationException) {
            // Le barème de carrière peut refuser le choix ; la fiche l’applique quand même.
        }
        NpcSheetMastery::put($npc->fresh(), $masteryColumn, $rank);
    }

    /**
     * Pose ou retire la maîtrise d’une sauvegarde au niveau actuel.
     */
    public function setSaveMastery(Npc $npc, string $saveColumn, int $rank): void
    {
        if (! NpcCareerRules::isSaveColumn($saveColumn) || $rank < 0 || $rank > 1) {
            throw ValidationException::withMessages(['mastery' => 'Maîtrise de sauvegarde invalide.']);
        }
        $npc->loadMissing(['creature', 'specialization']);
        $level = max(1, (int) ($npc->creature?->level ?? 1));
        $choiceLevel = $this->saveChoiceLevel($level);
        $levels = NpcCareer::fromArray(is_array($npc->career) ? $npc->career : null)->levels();
        foreach ($levels as $rowLevel => $row) {
            $levels[$rowLevel]['saves'] = array_values(array_filter(
                $row['saves'] ?? [],
                static fn ($item): bool => $item !== $saveColumn,
            ));
        }
        if ($rank >= 1) {
            $saves = $levels[$choiceLevel]['saves'] ?? [];
            $saves[] = $saveColumn;
            $levels[$choiceLevel]['saves'] = array_values(array_unique($saves));
        }
        $this->storeCareer($npc, $levels);
    }

    /**
     * Palier de spécialisation où poser une maîtrise de compétence.
     */
    private function skillChoiceLevel(Npc $npc, string $masteryColumn, int $level): int
    {
        $career = NpcCareer::fromArray(is_array($npc->career) ? $npc->career : null);
        $progression = app(SpecializationProgressionCatalog::class)->forSpecialization($npc->specialization);
        $style = $career->style();
        $fallback = null;
        $reached = null;
        foreach (NpcCareerRules::SPEC_LEVELS as $choiceLevel) {
            $offer = is_array($progression['levels'][$choiceLevel] ?? null) ? $progression['levels'][$choiceLevel] : [];
            $pool = $this->skillPool($offer, $style);
            if ($pool !== [] && ! in_array($masteryColumn, $pool, true)) {
                continue;
            }
            $fallback ??= $choiceLevel;
            if ($choiceLevel <= $level) {
                $reached = $choiceLevel;
            }
        }
        if ($reached !== null) {
            return $reached;
        }
        if ($fallback !== null) {
            return $fallback;
        }

        throw ValidationException::withMessages(['mastery' => 'Cette compétence n’est pas dans le menu de carrière.']);
    }

    /**
     * Dernier palier de spécialisation déjà atteint, pour une sauvegarde.
     */
    private function saveChoiceLevel(int $level): int
    {
        $chosen = NpcCareerRules::SPEC_LEVELS[0];
        foreach (NpcCareerRules::SPEC_LEVELS as $choiceLevel) {
            if ($choiceLevel <= $level) {
                $chosen = $choiceLevel;
            }
        }

        return $chosen;
    }

    public function careerSkillRank(Npc $npc, string $masteryColumn): int
    {
        $levels = is_array($npc->career['levels'] ?? null) ? $npc->career['levels'] : [];
        $rank = 0;
        foreach ($levels as $row) {
            if (! is_array($row)) {
                continue;
            }
            if (in_array($masteryColumn, $row['expertises'] ?? [], true)) {
                $rank = max($rank, 2);
            } elseif (in_array($masteryColumn, $row['skills'] ?? [], true)) {
                $rank = max($rank, 1);
            }
        }

        return $rank;
    }

    public function careerSaveRank(Npc $npc, string $saveColumn): int
    {
        $levels = is_array($npc->career['levels'] ?? null) ? $npc->career['levels'] : [];
        foreach ($levels as $row) {
            if (is_array($row) && in_array($saveColumn, $row['saves'] ?? [], true)) {
                return 1;
            }
        }

        return 0;
    }

    private function expertiseLevel(int $level): int
    {
        $chosen = NpcCareerRules::EXPERTISE_LEVELS[0];
        foreach (NpcCareerRules::EXPERTISE_LEVELS as $choiceLevel) {
            if ($choiceLevel <= $level) {
                $chosen = $choiceLevel;
            }
        }
        if ($level < NpcCareerRules::EXPERTISE_LEVELS[0]) {
            return NpcCareerRules::EXPERTISE_LEVELS[0];
        }

        return $chosen;
    }

    /**
     * @param  array<int, array<string, mixed>>  $levels
     */
    private function storeCareer(Npc $npc, array $levels): void
    {
        $career = NpcCareer::fromArray(['levels' => $levels]);
        $progression = app(SpecializationProgressionCatalog::class)->forSpecialization($npc->specialization);
        NpcCareerValidator::validate(
            $career,
            $npc->breed_id !== null ? (int) $npc->breed_id : null,
            $progression,
        );
        $npc->career = $career->toArray();
        $npc->save();
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed.capabilities', 'specialization']));
    }

    public function masteryColumnForBonus(string $column): ?string
    {
        $flip = [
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

        return $flip[$column] ?? null;
    }

    public function saveColumnForBonus(string $column): ?string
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
}
