<?php

declare(strict_types=1);

namespace App\Support\Npc;

/**
 * Filtres de bibliothèque pour les compétences et les sauvegardes d’un PNJ.
 *
 * Le bonus lit la colonne créature. La maîtrise et l’expertise lisent la carrière.
 *
 * @example NpcCatalogSkillFilters::find('skill_stealth')['bonus']
 */
final class NpcCatalogSkillFilters
{
    /**
     * @return array<string, array{label: string, bonus: string, mastery: string, expertise: bool}>
     */
    public static function all(): array
    {
        return [
            'skill_acrobatics' => self::skill('Acrobaties', 'acrobatie_bonus', 'acrobatics_mastery'),
            'skill_animal_handling' => self::skill('Dressage', 'dressage_bonus', 'animal_handling_mastery'),
            'skill_arcana' => self::skill('Arcanes', 'arcane_bonus', 'arcana_mastery'),
            'skill_athletics' => self::skill('Athlétisme', 'athletisme_bonus', 'athletics_mastery'),
            'skill_deception' => self::skill('Supercherie', 'supercherie_bonus', 'deception_mastery'),
            'skill_history' => self::skill('Histoire', 'histoire_bonus', 'history_mastery'),
            'skill_insight' => self::skill('Perspicacité', 'perspicacite_bonus', 'insight_mastery'),
            'skill_intimidation' => self::skill('Intimidation', 'intimidation_bonus', 'intimidation_mastery'),
            'skill_investigation' => self::skill('Investigation', 'investigation_bonus', 'investigation_mastery'),
            'skill_medicine' => self::skill('Médecine', 'medecine_bonus', 'medicine_mastery'),
            'skill_nature' => self::skill('Nature', 'nature_bonus', 'nature_mastery'),
            'skill_perception' => self::skill('Perception', 'perception_bonus', 'perception_mastery'),
            'skill_performance' => self::skill('Représentation', 'representation_bonus', 'performance_mastery'),
            'skill_persuasion' => self::skill('Persuasion', 'persuasion_bonus', 'persuasion_mastery'),
            'skill_religion' => self::skill('Religion', 'religion_bonus', 'religion_mastery'),
            'skill_sleight' => self::skill('Escamotage', 'escamotage_bonus', 'sleight_of_hand_mastery'),
            'skill_stealth' => self::skill('Discrétion', 'discretion_bonus', 'stealth_mastery'),
            'skill_survival' => self::skill('Survie', 'survie_bonus', 'survival_mastery'),
            'save_strength' => self::save('Sauvegarde Force', 'save_strength_bonus', 'save_strength_mastery'),
            'save_intelligence' => self::save('Sauvegarde Intelligence', 'save_intelligence_bonus', 'save_intelligence_mastery'),
            'save_agility' => self::save('Sauvegarde Agilité', 'save_agility_bonus', 'save_agility_mastery'),
            'save_chance' => self::save('Sauvegarde Chance', 'save_chance_bonus', 'save_chance_mastery'),
            'save_vitality' => self::save('Sauvegarde Vitalité', 'save_vitality_bonus', 'save_vitality_mastery'),
            'save_wisdom' => self::save('Sauvegarde Sagesse', 'save_wisdom_bonus', 'save_wisdom_mastery'),
        ];
    }

    /**
     * @return array{label: string, bonus: string, mastery: string, expertise: bool}|null
     */
    public static function find(string $id): ?array
    {
        return self::all()[$id] ?? null;
    }

    /**
     * @return array{label: string, bonus: string, mastery: string, expertise: bool}
     */
    private static function skill(string $label, string $bonus, string $mastery): array
    {
        return ['label' => $label, 'bonus' => $bonus, 'mastery' => $mastery, 'expertise' => true];
    }

    /**
     * @return array{label: string, bonus: string, mastery: string, expertise: bool}
     */
    private static function save(string $label, string $bonus, string $mastery): array
    {
        return ['label' => $label, 'bonus' => $bonus, 'mastery' => $mastery, 'expertise' => false];
    }
}
