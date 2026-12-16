<?php

declare(strict_types=1);

namespace App\Services\Spell;

use Illuminate\Support\Facades\DB;

/**
 * Remplit area / casting_time (et duration si déjà sur un degré) pour les sorts.
 *
 * Conventions alignées sur l’accès consommable : zone unique = `point`,
 * délai d’incantation manquant = Instantané. La durée n’est jamais inventée.
 *
 * @example $n = app(SpellUsageDefaultsFiller::class)->fill();
 */
final class SpellUsageDefaultsFiller
{
    public const DEFAULT_AREA = 'point';

    public const DEFAULT_CASTING_TIME = 'Instantané';

    /**
     * @return array{
     *     spells_area: int,
     *     spells_casting_time: int,
     *     spells_duration: int,
     *     degrees_area: int,
     *     degrees_casting_time: int
     * }
     */
    public function fill(): array
    {
        return [
            'spells_area' => $this->fillSpellAreasFromDegrees(),
            'spells_casting_time' => $this->fillSpellCastingTimes(),
            'spells_duration' => $this->fillSpellDurationsFromDegrees(),
            'degrees_area' => $this->fillDegreeAreas(),
            'degrees_casting_time' => $this->fillDegreeCastingTimes(),
        ];
    }

    /**
     * Copie l’area du 1er degré (position min) ; sinon `point`.
     */
    private function fillSpellAreasFromDegrees(): int
    {
        $before = (int) DB::table('spells')->whereNull('area')->count();

        DB::statement(<<<'SQL'
            UPDATE spells s
            LEFT JOIN (
                SELECT d.spell_id, d.area
                FROM spell_degrees d
                INNER JOIN (
                    SELECT spell_id, MIN(position) AS min_position
                    FROM spell_degrees
                    WHERE spell_id IS NOT NULL
                    GROUP BY spell_id
                ) first_deg
                    ON first_deg.spell_id = d.spell_id
                    AND first_deg.min_position = d.position
                WHERE d.spell_id IS NOT NULL
            ) src ON src.spell_id = s.id
            SET s.area = COALESCE(NULLIF(TRIM(src.area), ''), ?)
            WHERE s.area IS NULL OR TRIM(s.area) = ''
        SQL, [self::DEFAULT_AREA]);

        $after = (int) DB::table('spells')->whereNull('area')->orWhere('area', '')->count();

        return max(0, $before - $after);
    }

    private function fillSpellCastingTimes(): int
    {
        return DB::table('spells')
            ->where(function ($q): void {
                $q->whereNull('casting_time')->orWhere('casting_time', '');
            })
            ->update(['casting_time' => self::DEFAULT_CASTING_TIME]);
    }

    /**
     * Pousse la duration du 1er degré vers le sort seulement si le sort n’en a pas.
     */
    private function fillSpellDurationsFromDegrees(): int
    {
        $before = (int) DB::table('spells')->whereNull('duration')->count();

        DB::statement(<<<'SQL'
            UPDATE spells s
            INNER JOIN (
                SELECT d.spell_id, d.duration
                FROM spell_degrees d
                INNER JOIN (
                    SELECT spell_id, MIN(position) AS min_position
                    FROM spell_degrees
                    WHERE spell_id IS NOT NULL
                      AND duration IS NOT NULL
                      AND TRIM(duration) != ''
                    GROUP BY spell_id
                ) first_with_duration
                    ON first_with_duration.spell_id = d.spell_id
                    AND first_with_duration.min_position = d.position
                WHERE d.spell_id IS NOT NULL
                  AND d.duration IS NOT NULL
                  AND TRIM(d.duration) != ''
            ) src ON src.spell_id = s.id
            SET s.duration = src.duration
            WHERE s.duration IS NULL OR TRIM(s.duration) = ''
        SQL);

        $after = (int) DB::table('spells')->whereNull('duration')->count();

        return max(0, $before - $after);
    }

    private function fillDegreeAreas(): int
    {
        return DB::table('spell_degrees')
            ->whereNotNull('spell_id')
            ->where(function ($q): void {
                $q->whereNull('area')->orWhere('area', '');
            })
            ->update(['area' => self::DEFAULT_AREA]);
    }

    private function fillDegreeCastingTimes(): int
    {
        return DB::table('spell_degrees')
            ->whereNotNull('spell_id')
            ->where(function ($q): void {
                $q->whereNull('casting_time')->orWhere('casting_time', '');
            })
            ->update(['casting_time' => self::DEFAULT_CASTING_TIME]);
    }
}
