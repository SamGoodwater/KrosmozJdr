<?php

declare(strict_types=1);

namespace App\Support\Table;

use App\Models\Entity\Creature;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Tri catalogue monstre / PNJ : sous-requête `creatures` (évite JOIN ambigu avec visibleToUser).
 *
 * Défaut : état (rang métier) → niveau numérique → nom.
 *
 * @example
 * CreatureCatalogSort::apply($query, $request, ['id', 'size', 'npc_role'], ['breed' => 'breed_id']);
 */
final class CreatureCatalogSort
{
    /**
     * Alias de colonnes catalogue → colonnes `creatures`.
     *
     * @return array<string, string>
     */
    public static function creatureFieldMap(): array
    {
        return [
            'name' => 'name',
            'creature_name' => 'name',
            'creature_level' => 'level',
            'creature_life' => 'life',
            'creature_pa' => 'pa',
            'creature_pm' => 'pm',
            'creature_po' => 'po',
            'creature_ini' => 'ini',
            'creature_ca' => 'ca',
            'creature_hostility' => 'hostility',
            'creature_state' => 'state',
            'creature_location' => 'location',
            'creature_strong' => 'strong',
            'creature_intel' => 'intel',
            'creature_agi' => 'agi',
            'creature_chance' => 'chance',
            'creature_vitality' => 'vitality',
            'creature_critical_hit' => 'critical_hit',
            'creature_failure_hit' => 'failure_hit',
            'creature_heal_bonus' => 'heal_bonus',
        ];
    }

    /**
     * @param  Builder<Model>  $query  Requête monstre ou PNJ avec `creature_id`
     * @param  list<string>  $allowedOwnColumns  Colonnes SQL sur la table entité
     * @param  array<string, string>  $ownAliases  Alias front → colonne SQL
     */
    public static function apply(
        Builder $query,
        Request $request,
        array $allowedOwnColumns,
        array $ownAliases = [],
    ): void {
        $items = CatalogTableOrder::sortItemsFromRequest($request);
        if ($items === []) {
            CatalogTableOrder::orderByState($query, 'state');
            self::orderByCreatureColumn($query, 'level', 'asc');
            self::orderByCreatureColumn($query, 'name', 'asc');

            return;
        }

        $applied = false;
        foreach ($items as $item) {
            if (self::applyOne($query, $item['field'], $item['dir'], $allowedOwnColumns, $ownAliases)) {
                $applied = true;
            }
        }
        if (! $applied) {
            $query->latest();
        }
    }

    /**
     * @param  Builder<Model>  $query
     * @param  list<string>  $allowedOwnColumns
     * @param  array<string, string>  $ownAliases
     */
    public static function applyOne(
        Builder $query,
        string $sort,
        string $order,
        array $allowedOwnColumns,
        array $ownAliases = [],
    ): bool {
        if ($sort === 'state') {
            CatalogTableOrder::orderByState($query, 'state', $order);

            return true;
        }

        $creatureSort = self::creatureFieldMap();
        if (array_key_exists($sort, $creatureSort)) {
            self::orderByCreatureColumn($query, $creatureSort[$sort], $order);

            return true;
        }

        $ownField = $ownAliases[$sort] ?? $sort;
        if (in_array($ownField, $allowedOwnColumns, true)) {
            $query->orderBy($ownField, $order);

            return true;
        }

        return false;
    }

    /**
     * @param  Builder<Model>  $query
     */
    public static function orderByCreatureColumn(Builder $query, string $column, string $direction): void
    {
        $select = $column === 'level' ? 'CAST(`level` AS SIGNED)' : '`'.$column.'`';
        $query->orderBy(
            Creature::query()
                ->selectRaw($select)
                ->whereColumn('creatures.id', $query->qualifyColumn('creature_id'))
                ->limit(1),
            $direction
        );
    }
}
