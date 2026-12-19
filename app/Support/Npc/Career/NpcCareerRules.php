<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Support\Profile\ProfileMasteryColumns;

/**
 * Barème de la carrière d’un personnage (classe et spécialisation).
 *
 * @example NpcCareerRules::specPoints(1) // 6
 */
final class NpcCareerRules
{
    /** @var list<int> */
    public const LEVELS = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20];

    /** @var list<int> */
    public const SPEC_LEVELS = [1, 3, 6, 9, 12, 15, 20];

    /** @var list<int> */
    public const ABILITY_LEVELS = [1, 4, 10, 16];

    /** @var list<int> */
    public const CLASS_CAPABILITY_LEVELS = [3, 9, 14];

    /** @var list<int> */
    public const SPELL_LEVELS = [1, 2, 4, 5, 6, 7, 8, 10, 11, 12];

    /** @var list<int> */
    public const EXPERTISE_LEVELS = [9, 12, 15, 20];

    /** @var list<int> */
    public const TRAIT_INSTEAD_LEVELS = [12, 15, 20];

    /** Limite de métiers par personnage (règles 4.3.1). Au-delà, la fiche Full le signale en rouge. */
    public const JOB_LIMIT = 6;

    /** @var list<string> Les 16 métiers. */
    public const JOB_NAMES = [
        'Bijoutier',
        'Cordonnier',
        'Tailleur',
        'Sculpteur',
        'Forgeron',
        'Bricoleur',
        'Boulanger',
        'Boucher',
        'Poissonnier',
        'Paysan',
        'Bûcheron',
        'Mineur',
        'Chasseur',
        'Pêcheur',
        'Alchimiste',
        'Forgemage',
    ];

    /**
     * Étiquettes de restriction des langues du catalogue de base.
     *
     * @var array<string, list<string>>
     */
    public const LANGUAGE_TAGS = [
        'Commun' => ['vivante'],
        'Brakmarien' => ['vivante', 'capitale', 'cour'],
        'Bontarien' => ['vivante', 'capitale', 'cour', 'commerce'],
        'Argot des brigandins' => ['secrete', 'argot'],
        'Eliotropien' => ['ancienne', 'liturgique'],
        'Frigostien' => ['vivante'],
        'Pandala' => ['vivante'],
        'Amaknien' => ['vivante', 'capitale', 'commerce'],
        'Sylvestre' => ['ancienne', 'vivante'],
        'Bworkien' => ['ancienne'],
        'Wabbit' => ['vivante'],
        'Valonien' => ['vivante', 'commerce'],
    ];

    /** @var array<int, int> */
    public const SPEC_POINTS = [1 => 6, 3 => 3, 6 => 2, 9 => 2, 12 => 4, 15 => 2, 20 => 4];

    /** Compétences fixes (coût 0) : 2 au niveau 1, 1 aux niveaux 6 et 12. */
    public const FIXED_SKILL_PICKS = [1 => 2, 6 => 1, 12 => 1];

    /** @var list<string> Colonnes créature des six scores. */
    public const ABILITIES = ['strong', 'intel', 'agi', 'chance', 'sagesse', 'vitality'];

    /** @var array<string, string> */
    public const ABILITY_LABELS = [
        'strong' => 'Force',
        'intel' => 'Intelligence',
        'agi' => 'Agilité',
        'chance' => 'Chance',
        'sagesse' => 'Sagesse',
        'vitality' => 'Vitalité',
    ];

    /** @var array<string, string> Libellé de compétence → colonne de maîtrise. */
    public const SKILL_LABELS = [
        'Acrobaties' => 'acrobatics_mastery',
        'Dressage' => 'animal_handling_mastery',
        'Arcanes' => 'arcana_mastery',
        'Athlétisme' => 'athletics_mastery',
        'Supercherie' => 'deception_mastery',
        'Histoire' => 'history_mastery',
        'Perspicacité' => 'insight_mastery',
        'Intimidation' => 'intimidation_mastery',
        'Investigation' => 'investigation_mastery',
        'Médecine' => 'medicine_mastery',
        'Nature' => 'nature_mastery',
        'Perception' => 'perception_mastery',
        'Représentation' => 'performance_mastery',
        'Persuasion' => 'persuasion_mastery',
        'Religion' => 'religion_mastery',
        'Escamotage' => 'sleight_of_hand_mastery',
        'Discrétion' => 'stealth_mastery',
        'Survie' => 'survival_mastery',
    ];

    /** @var array<string, string> */
    public const SAVE_BY_ABILITY = [
        'Force' => 'save_strength_mastery',
        'Intelligence' => 'save_intelligence_mastery',
        'Agilité' => 'save_agility_mastery',
        'Chance' => 'save_chance_mastery',
        'Vitalité' => 'save_vitality_mastery',
        'Sagesse' => 'save_wisdom_mastery',
    ];

    public static function specPoints(int $level): int
    {
        return self::SPEC_POINTS[$level] ?? 0;
    }

    public static function fixedSkillPicks(int $level): int
    {
        return self::FIXED_SKILL_PICKS[$level] ?? 0;
    }

    public static function isSpecLevel(int $level): bool
    {
        return in_array($level, self::SPEC_LEVELS, true);
    }

    public static function scoreCap(int $level): int
    {
        return 14 + intdiv(max(1, $level), 2);
    }

    public static function skillLabel(string $column): string
    {
        $flip = array_flip(self::SKILL_LABELS);

        return $flip[$column] ?? $column;
    }

    public static function isSkillColumn(string $column): bool
    {
        return in_array($column, ProfileMasteryColumns::SKILL_COLUMNS, true);
    }

    public static function isSaveColumn(string $column): bool
    {
        return in_array($column, ProfileMasteryColumns::SAVE_COLUMNS, true);
    }

    /**
     * @return list<array{column: string, label: string}>
     */
    public static function skillOptions(): array
    {
        $out = [];
        foreach (self::SKILL_LABELS as $label => $column) {
            $out[] = ['column' => $column, 'label' => $label];
        }

        return $out;
    }

    /**
     * Une offre commune reste ouverte ; une offre de style n’entre que si le style correspond.
     * Sans style choisi, l’union des styles reste acceptable (fiche encore ouverte).
     *
     * @example NpcCareerRules::offerMatchesStyle('ombre', 'ombre') // true
     */
    public static function offerMatchesStyle(mixed $offerStyle, ?string $style): bool
    {
        if (! is_string($offerStyle) || $offerStyle === '') {
            return true;
        }
        if ($style === null || $style === '') {
            return true;
        }

        return $offerStyle === $style;
    }

    /**
     * @return list<array{column: string, label: string}>
     */
    public static function abilityOptions(): array
    {
        $out = [];
        foreach (self::ABILITY_LABELS as $column => $label) {
            $out[] = ['column' => $column, 'label' => $label];
        }

        return $out;
    }
}
