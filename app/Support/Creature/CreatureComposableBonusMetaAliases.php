<?php

declare(strict_types=1);

namespace App\Support\Creature;

/**
 * Alias colonnes composables de stockage (`*_bonus`) → clé caractéristique calculée (meta UI).
 *
 * Les totaux de sauvegarde / compétence sont indexés sous `*_creature` avec `db_column` null ;
 * l’édition monstre/PNJ écrit pourtant `save_*_bonus` / `acrobatie_bonus`, etc.
 * Sans ces alias, `byDbColumn` ne fournit ni libellé, ni icône, ni couleur.
 *
 * @see CharacteristicMetaByDbColumnService
 * @see resources/js/Support/Creature/creatureComposableBonusMetaAliases.js
 */
final class CreatureComposableBonusMetaAliases
{
    /**
     * @var array<string, string>
     */
    public const SAVE_BONUS_TO_CHARACTERISTIC_KEY = [
        'save_strength_bonus' => 'save_strength_creature',
        'save_intelligence_bonus' => 'save_intelligence_creature',
        'save_agility_bonus' => 'save_agility_creature',
        'save_chance_bonus' => 'save_chance_creature',
        'save_vitality_bonus' => 'save_vitality_creature',
        'save_wisdom_bonus' => 'save_wisdom_creature',
    ];

    /**
     * @var array<string, string>
     */
    public const SKILL_BONUS_TO_CHARACTERISTIC_KEY = [
        'acrobatie_bonus' => 'acrobatics_creature',
        'discretion_bonus' => 'stealth_creature',
        'escamotage_bonus' => 'sleight_of_hand_creature',
        'athletisme_bonus' => 'athletics_creature',
        'intimidation_bonus' => 'intimidation_creature',
        'dressage_bonus' => 'animal_handling_creature',
        'medecine_bonus' => 'medicine_creature',
        'nature_bonus' => 'nature_creature',
        'perception_bonus' => 'perception_creature',
        'perspicacite_bonus' => 'insight_creature',
        'survie_bonus' => 'survival_creature',
        'arcane_bonus' => 'arcana_creature',
        'histoire_bonus' => 'history_creature',
        'investigation_bonus' => 'investigation_creature',
        'religion_bonus' => 'religion_creature',
        'supercherie_bonus' => 'deception_creature',
        'representation_bonus' => 'performance_creature',
        'persuasion_bonus' => 'persuasion_creature',
    ];

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return self::SAVE_BONUS_TO_CHARACTERISTIC_KEY + self::SKILL_BONUS_TO_CHARACTERISTIC_KEY;
    }

    public static function characteristicKeyFor(string $column): ?string
    {
        return self::all()[$column] ?? null;
    }
}
