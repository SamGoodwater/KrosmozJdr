<?php

declare(strict_types=1);

namespace App\Services\Creature\Runtime;

use App\Models\Characteristic;
use App\Models\CharacteristicCreature;
use App\Models\Entity\Creature;
use App\Support\Creature\CreatureComposableColumns;
use Illuminate\Support\Collection;

/**
 * Construit la carte de variables [id] => valeur à partir des colonnes créature (+ métadonnées characteristic_creature).
 */
final class CreatureVariableMapBuilder
{
    /** Attributs créature exclus (non numériques / non stats). */
    private const EXCLUDED_ATTRIBUTES = [
        'id',
        'name',
        'description',
        'location',
        'other_info',
        'state',
        'image',
        'kamas',
        'drop_',
        'other_item',
        'other_consumable',
        'other_resource',
        'other_spell',
        'created_at',
        'updated_at',
        'deleted_at',
        'created_by',
        'read_level',
        'write_level',
        'hostility',
    ];

    /**
     * Carte initiale : lignes characteristic_creature (db_column) + colonnes scalaires non couvertes.
     *
     * @return array<string, int|float>
     */
    public function buildBaseMap(Creature $creature, string $entity): array
    {
        $variables = [];

        $rows = CharacteristicCreature::query()
            ->whereIn('entity', [CharacteristicCreature::ENTITY_ALL, $entity])
            ->whereNotNull('db_column')
            ->with('characteristic')
            ->get()
            ->groupBy('characteristic_id');

        foreach ($rows as $group) {
            /** @var Collection<int, CharacteristicCreature> $group */
            $base = $group->firstWhere('entity', CharacteristicCreature::ENTITY_ALL);
            $overlay = $group->firstWhere('entity', $entity);
            $row = $overlay ?? $base;
            if ($row === null || $row->characteristic === null) {
                continue;
            }
            /** @var Characteristic $characteristic */
            $characteristic = $row->characteristic;
            $col = $this->inheritedDbColumn($base, $overlay);
            if ($col === null) {
                continue;
            }
            $key = $characteristic->key;
            $raw = $creature->getAttribute($col);
            // Total explicite absent → ne pas injecter 0 (la composition prendra le relais).
            if (CreatureComposableColumns::isComposable($col) && ($raw === null || $raw === '')) {
                continue;
            }
            $variables[$key] = $this->parseNumeric($raw);
        }

        foreach ($creature->getAttributes() as $attr => $value) {
            if (in_array($attr, self::EXCLUDED_ATTRIBUTES, true)) {
                continue;
            }
            // Les colonnes *_context ne sont pas des variables de base.
            if (str_ends_with((string) $attr, '_context')) {
                continue;
            }
            if (isset($variables[$attr])) {
                continue;
            }
            if (CreatureComposableColumns::isComposable((string) $attr) && ($value === null || $value === '')) {
                continue;
            }
            if (! $this->isLikelyScalarStat($value)) {
                continue;
            }
            $variables[$attr] = $this->parseNumeric($value);
        }

        return $variables;
    }

    /**
     * Colonne de stockage : surcharge si elle en pose une.
     *
     * Les invocations monstre n’ont pas de colonne propre : on garde `invocation`.
     */
    private function inheritedDbColumn(?CharacteristicCreature $base, ?CharacteristicCreature $overlay): ?string
    {
        $overlayCol = $overlay?->db_column;
        if (is_string($overlayCol) && $overlayCol !== '') {
            return $overlayCol;
        }
        $key = $overlay?->characteristic?->key ?? $base?->characteristic?->key;
        if ($overlay !== null && $key !== 'summoning_creature') {
            return null;
        }
        $baseCol = $base?->db_column;

        return (is_string($baseCol) && $baseCol !== '') ? $baseCol : null;
    }

    private function isLikelyScalarStat(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        if (is_int($value) || is_float($value)) {
            return true;
        }
        if (is_string($value)) {
            return is_numeric($value);
        }

        return false;
    }

    private function parseNumeric(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }

        return 0.0;
    }
}
