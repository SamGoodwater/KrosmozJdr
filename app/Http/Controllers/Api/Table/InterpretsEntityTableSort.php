<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Table;

use App\Support\Table\CatalogTableOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Tri tableau API : format legacy `sort` + `order`, ou multi `sort[i][field]` + `sort[i][dir]`.
 *
 * @see resources/js/Composables/table/useTableServerParams.js (buildFetchUrl)
 */
trait InterpretsEntityTableSort
{
    /**
     * Alias colonne UI → colonne SQL (ids de colonnes TanStack ≠ noms de colonnes).
     *
     * @return array<string, string>
     */
    protected function entityTableSortAliases(): array
    {
        return [
            'item_type' => 'item_type_id',
            'resource_type' => 'resource_type_id',
            'consumable_type' => 'consumable_type_id',
            'monster_race' => 'monster_race_id',
            'price' => 'price_custom',
        ];
    }

    /**
     * @param  array<int, string>  $allowedSort
     */
    protected function resolveEntityTableSortField(string $field, array $allowedSort): ?string
    {
        if ($field === '') {
            return null;
        }

        $aliases = $this->entityTableSortAliases();
        $candidate = $aliases[$field] ?? $field;
        if (in_array($candidate, $allowedSort, true)) {
            return $candidate;
        }
        if (in_array($field, $allowedSort, true)) {
            return $field;
        }

        return null;
    }

    /**
     * @param  array<int, string>  $allowedSort
     */
    protected function applyEntityTableSort(Builder $query, Request $request, array $allowedSort, string $defaultSort = 'id', string $defaultOrder = 'desc'): void
    {
        $items = CatalogTableOrder::sortItemsFromRequest($request);
        if ($items === []) {
            $this->applyCatalogDefaultOrder($query, $allowedSort);

            return;
        }

        $applied = false;
        foreach ($items as $item) {
            $resolved = $this->resolveEntityTableSortField($item['field'], $allowedSort);
            if ($resolved === null) {
                continue;
            }
            $this->applyResolvedEntitySort($query, $resolved, $item['dir']);
            $applied = true;
        }
        if ($applied) {
            return;
        }

        $resolved = $this->resolveEntityTableSortField($defaultSort, $allowedSort);
        if ($resolved !== null) {
            $this->applyResolvedEntitySort($query, $resolved, CatalogTableOrder::direction($defaultOrder));

            return;
        }

        $query->latest();
    }

    /**
     * État (rang métier), niveau croissant, nom A–Z — seulement les colonnes autorisées.
     *
     * @param  Builder<Model>  $query
     * @param  array<int, string>  $allowedSort
     */
    protected function applyCatalogDefaultOrder(Builder $query, array $allowedSort): void
    {
        $applied = false;
        if (in_array('state', $allowedSort, true)) {
            CatalogTableOrder::orderByState($query, 'state');
            $applied = true;
        }
        if (in_array('level', $allowedSort, true)) {
            CatalogTableOrder::orderByNumeric($query, 'level');
            $applied = true;
        }
        if (in_array('name', $allowedSort, true)) {
            $query->orderBy('name', 'asc');
            $applied = true;
        }
        if (! $applied) {
            $fallback = in_array('id', $allowedSort, true) ? 'id' : ($allowedSort[0] ?? 'id');
            if (in_array($fallback, $allowedSort, true)) {
                $query->orderBy($fallback, 'asc');
            }
        }
    }

    /**
     * @param  Builder<Model>  $query
     */
    protected function applyResolvedEntitySort(Builder $query, string $column, string $direction): void
    {
        if ($column === 'state') {
            CatalogTableOrder::orderByState($query, 'state', $direction);

            return;
        }
        if ($column === 'level') {
            CatalogTableOrder::orderByNumeric($query, 'level', $direction);

            return;
        }

        $query->orderBy($column, CatalogTableOrder::direction($direction));
    }
}
