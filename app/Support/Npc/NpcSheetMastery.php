<?php

declare(strict_types=1);

namespace App\Support\Npc;

use App\Models\Entity\Npc;
use App\Support\Profile\ProfileMasteryColumns;

/**
 * Maîtrises posées depuis la fiche Full, hors palier de carrière.
 *
 * Une expertise choisie avant le niveau 9 reste un écart de fiche :
 * la carrière la range au palier, la fiche l’applique tout de suite.
 *
 * @example NpcSheetMastery::rank($npc, 'deception_mastery') // 2
 */
final class NpcSheetMastery
{
    /**
     * Palier enregistré, ou null si la fiche n’a pas d’écart.
     */
    public static function rank(Npc $npc, string $column): ?int
    {
        $map = self::map($npc);
        if (! array_key_exists($column, $map)) {
            return null;
        }

        return $map[$column];
    }

    /**
     * Enregistre le palier de fiche.
     */
    public static function put(Npc $npc, string $column, int $rank): void
    {
        if (! in_array($column, ProfileMasteryColumns::all(), true)) {
            return;
        }
        $map = self::map($npc);
        $map[$column] = max(0, min(ProfileMasteryColumns::maxFor($column), $rank));
        $npc->sheet_mastery = $map;
        $npc->save();
    }

    /**
     * Retire l’écart d’une colonne.
     */
    public static function forget(Npc $npc, string $column): void
    {
        $map = self::map($npc);
        if (! array_key_exists($column, $map)) {
            return;
        }
        unset($map[$column]);
        $npc->sheet_mastery = $map === [] ? null : $map;
        $npc->save();
    }

    /**
     * Les choix de carrière reprennent les compétences.
     */
    public static function forgetSkills(Npc $npc): void
    {
        $map = self::map($npc);
        foreach (ProfileMasteryColumns::SKILL_COLUMNS as $column) {
            unset($map[$column]);
        }
        $npc->sheet_mastery = $map === [] ? null : $map;
    }

    /**
     * @return array<string, int>
     */
    public static function map(Npc $npc): array
    {
        $raw = $npc->sheet_mastery;
        if (! is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $column => $rank) {
            if (! is_string($column) || ! in_array($column, ProfileMasteryColumns::all(), true) || ! is_numeric($rank)) {
                continue;
            }
            $out[$column] = max(0, min(ProfileMasteryColumns::maxFor($column), (int) $rank));
        }

        return $out;
    }
}
