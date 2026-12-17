<?php

declare(strict_types=1);

namespace App\Support\Table;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Ordre catalogue : état (jouable, auto, archivé, brouillon, brut), puis autres colonnes.
 *
 * @example
 * CatalogTableOrder::orderByState($query, 'state', 'asc');
 */
final class CatalogTableOrder
{
    /**
     * @param  Builder<Model>  $query
     */
    public static function orderByState(Builder $query, string $column = 'state', string $direction = 'asc'): void
    {
        $dir = self::direction($direction);
        $qualified = $query->getModel()->qualifyColumn($column);
        $query->orderByRaw(
            "CASE {$qualified} WHEN 'playable' THEN 0 WHEN 'auto' THEN 1 WHEN 'archived' THEN 2 WHEN 'draft' THEN 3 WHEN 'raw' THEN 4 ELSE 5 END {$dir}"
        );
    }

    /**
     * Niveau stocké en chaîne (`'2'` avant `'10'` en tri texte).
     *
     * @param  Builder<Model>  $query
     */
    public static function orderByNumeric(Builder $query, string $column, string $direction = 'asc'): void
    {
        $dir = self::direction($direction);
        $qualified = $query->getModel()->qualifyColumn($column);
        $query->orderByRaw("CAST({$qualified} AS SIGNED) {$dir}");
    }

    /**
     * Critères explicites de la requête (`sorts[]` ou `sort` + `order`).
     * Tableau vide = aucun tri demandé, le catalogue applique son défaut.
     *
     * @return list<array{field: string, dir: 'asc'|'desc'}>
     */
    public static function sortItemsFromRequest(Request $request): array
    {
        $sorts = $request->input('sorts');
        if (is_array($sorts) && $sorts !== []) {
            $items = [];
            foreach ($sorts as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $field = trim((string) ($item['field'] ?? $item['column'] ?? ''));
                if ($field === '') {
                    continue;
                }
                $items[] = [
                    'field' => $field,
                    'dir' => self::direction((string) ($item['dir'] ?? $item['order'] ?? 'asc')),
                ];
            }
            if ($items !== []) {
                return $items;
            }
        }

        if (! $request->exists('sort')) {
            return [];
        }

        $field = trim((string) $request->get('sort', ''));
        if ($field === '') {
            return [];
        }

        return [[
            'field' => $field,
            'dir' => self::direction((string) $request->get('order', 'asc')),
        ]];
    }

    /**
     * @return 'asc'|'desc'
     */
    public static function direction(string $direction): string
    {
        return strtolower($direction) === 'desc' ? 'desc' : 'asc';
    }
}
