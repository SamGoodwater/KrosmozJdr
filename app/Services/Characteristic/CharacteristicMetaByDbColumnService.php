<?php

declare(strict_types=1);

namespace App\Services\Characteristic;

use App\Enums\CharacteristicNature;
use App\Models\Characteristic;
use App\Models\CharacteristicConsumable;
use App\Models\CharacteristicCreature;
use App\Models\CharacteristicObject;
use App\Models\CharacteristicSpell;
use App\Services\Characteristic\Formula\FormulaResolutionService;
use App\Support\Creature\CreatureComposableBonusMetaAliases;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Construit les métadonnées "byDbColumn" pour les caractéristiques (creature, object, spell).
 * Utilisé par les API Table (format=entities) pour exposer icônes, couleurs, libellés au frontend.
 *
 * @see docs/features/entities/README.md
 */
final class CharacteristicMetaByDbColumnService
{
    /** Clé de cache pour le share Inertia `characteristics` (invalidée à la sauvegarde des pivots / masters). */
    public const FRONTEND_CACHE_KEY = 'characteristics:frontend:v14';

    /**
     * Mapping db_column → définition pour PJ / PNJ (entity `*` uniquement).
     * Les bornes monstre ne doivent pas fuiter ici.
     *
     * @return array<string, array{key: string, db_column: string, name: string, short_name: string|null, helper: string|null, descriptions: array|null, icon: string|null, color: string|null, unit: string|null, type: string|null}>
     */
    public function buildCreatureByDbColumn(): array
    {
        return $this->buildCreatureByDbColumnForEntities([CharacteristicCreature::ENTITY_ALL]);
    }

    /**
     * Mapping db_column → définition pour les monstres (`*` puis overlay `monster`).
     *
     * @return array<string, array{key: string, db_column: string, name: string, short_name: string|null, helper: string|null, descriptions: array|null, icon: string|null, color: string|null, unit: string|null, type: string|null}>
     */
    public function buildMonsterCreatureByDbColumn(): array
    {
        return $this->buildCreatureByDbColumnForEntities([
            CharacteristicCreature::ENTITY_ALL,
            CharacteristicCreature::ENTITY_MONSTER,
        ]);
    }

    /**
     * Mapping characteristic_key → définition pour les caractéristiques calculées (sans db_column).
     * Inclut les modificateurs (modifier_*_creature) et sauvegardes (save_*_creature).
     * Utilisé pour l'affichage des créatures (monstres, PNJ).
     *
     * @return array<string, array{key: string, db_column: string, name: string, short_name: string|null, helper: string|null, descriptions: array|null, icon: string|null, color: string|null, unit: string|null, type: string|null}>
     */
    public function buildCreatureComputedByKey(): array
    {
        $out = [];
        try {
            $charRows = CharacteristicCreature::query()
                ->whereIn('entity', [CharacteristicCreature::ENTITY_ALL, CharacteristicCreature::ENTITY_MONSTER])
                ->whereNull('db_column')
                ->with(['characteristic.masterCharacteristic'])
                ->get();

            foreach ($charRows as $row) {
                if ($row->characteristic === null) {
                    continue;
                }
                $entry = $this->rowToDefinitionFromCharacteristic($row->characteristic);
                if ($entry !== null && $entry['key'] !== '') {
                    $out[$entry['key']] = $entry;
                }
            }
        } catch (\Throwable $e) {
            $this->reportMetaBuildFailure('buildCreatureComputedByKey', $e);
        }

        return $out;
    }

    /**
     * Mapping db_column → définition pour une entité objet (item, consumable, resource, panoply).
     *
     * @param  string  $entity  Une des constantes CharacteristicObject::ENTITY_*
     * @return array<string, array{key: string, db_column: string, name: string, short_name: string|null, helper: string|null, descriptions: array|null, icon: string|null, color: string|null, unit: string|null, type: string|null, value_available: array|null}>
     */
    public function buildObjectByDbColumn(string $entity): array
    {
        $out = [];
        try {
            $charRows = CharacteristicObject::query()
                ->whereIn('entity', [CharacteristicObject::ENTITY_ALL, $entity])
                ->whereNotNull('db_column')
                ->with(['characteristic.masterCharacteristic'])
                ->get();

            $sorted = $this->sortPivotRowsEntityOverlayLast($charRows);

            foreach ($sorted as $row) {
                $entry = $this->rowToDefinition($row->db_column, $row->characteristic, array_merge(
                    $this->pivotLimitExtra($row),
                    ['value_available' => $row->value_available],
                ));
                if ($entry !== null) {
                    $out[$entry['db_column']] = $entry;
                }
            }
        } catch (\Throwable $e) {
            $this->reportMetaBuildFailure('buildObjectByDbColumn', $e);
        }

        return $out;
    }

    /**
     * Mapping characteristic_key (et forme courte) → définition pour une entité objet.
     * Permet de résoudre les effets items dont les clés sont "vitality", "agility", "critical_hit", "failure_hit"
     * (sortie de mapDofusdbEffectsToKrosmozBonuses qui utilise les clés courtes = key sans suffixe _object).
     *
     * @param  string  $entity  Une des constantes CharacteristicObject::ENTITY_*
     * @return array<string, array{key: string, db_column: string, name: string, short_name: string|null, helper: string|null, descriptions: array|null, icon: string|null, color: string|null, unit: string|null, type: string|null}>
     */
    public function buildObjectByCharacteristicKey(string $entity): array
    {
        $out = [];
        try {
            $charRows = CharacteristicObject::query()
                ->whereIn('entity', [CharacteristicObject::ENTITY_ALL, $entity])
                ->with(['characteristic.masterCharacteristic'])
                ->get();

            $sorted = $this->sortPivotRowsEntityOverlayLast($charRows);

            foreach ($sorted as $row) {
                if ($row->characteristic === null) {
                    continue;
                }
                $entry = $this->rowToDefinitionFromCharacteristic($row->characteristic, ['value_available' => $row->value_available]);
                if ($entry !== null) {
                    $key = $entry['key'];
                    $out[$key] = $entry;
                    if (str_ends_with($key, '_object')) {
                        $shortKey = substr($key, 0, -7);
                        if ($shortKey !== '') {
                            $out[$shortKey] = $entry;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            $this->reportMetaBuildFailure('buildObjectByCharacteristicKey', $e);
        }

        return $out;
    }

    /**
     * Mapping dofusdb_characteristic_id → définition pour une entité objet.
     * Permet de résoudre les effets items dont les clés sont des IDs DofusDB (ex. 11, 48, 85).
     *
     * @param  string  $entity  Une des constantes CharacteristicObject::ENTITY_*
     * @return array<string, array{key: string, db_column: string, name: string, short_name: string|null, helper: string|null, descriptions: array|null, icon: string|null, color: string|null, unit: string|null, type: string|null}>
     */
    public function buildObjectByDofusdbId(string $entity): array
    {
        $out = [];
        try {
            $charRows = CharacteristicObject::query()
                ->whereIn('entity', [CharacteristicObject::ENTITY_ALL, $entity])
                ->whereNotNull('dofusdb_characteristic_id')
                ->with(['characteristic.masterCharacteristic'])
                ->get();

            $sorted = $this->sortPivotRowsEntityOverlayLast($charRows);

            foreach ($sorted as $row) {
                $idKey = (string) $row->dofusdb_characteristic_id;
                $entry = $this->rowToDefinition($row->db_column ?? $idKey, $row->characteristic, $this->pivotLimitExtra($row));
                if ($entry !== null && $idKey !== '') {
                    $out[$idKey] = $entry;
                }
            }
        } catch (\Throwable $e) {
            $this->reportMetaBuildFailure('buildObjectByDofusdbId', $e);
        }

        return $out;
    }

    /**
     * Mapping db_column → définition pour le groupe consommable.
     *
     * @return array<string, array<string, mixed>>
     */
    public function buildConsumableByDbColumn(): array
    {
        $out = [];
        try {
            $charRows = CharacteristicConsumable::query()
                ->whereIn('entity', [CharacteristicConsumable::ENTITY_ALL, CharacteristicConsumable::ENTITY_CONSUMABLE])
                ->whereNotNull('db_column')
                ->with(['characteristic.masterCharacteristic', 'characteristic.intrinsicCharacteristic'])
                ->get();

            $sorted = $this->sortPivotRowsEntityOverlayLast($charRows);

            foreach ($sorted as $row) {
                $entry = $this->rowToDefinition($row->db_column, $row->characteristic, array_merge(
                    $this->pivotLimitExtra($row),
                    ['value_available' => $row->value_available],
                ));
                if ($entry !== null) {
                    $out[$entry['db_column']] = $entry;
                }
            }
        } catch (\Throwable $e) {
            $this->reportMetaBuildFailure('buildConsumableByDbColumn', $e);
        }

        return $out;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function buildConsumableByCharacteristicKey(): array
    {
        $out = [];
        try {
            $charRows = CharacteristicConsumable::query()
                ->whereIn('entity', [CharacteristicConsumable::ENTITY_ALL, CharacteristicConsumable::ENTITY_CONSUMABLE])
                ->with(['characteristic.masterCharacteristic', 'characteristic.intrinsicCharacteristic'])
                ->get();

            $sorted = $this->sortPivotRowsEntityOverlayLast($charRows);

            foreach ($sorted as $row) {
                if ($row->characteristic === null) {
                    continue;
                }
                $entry = $this->rowToDefinitionFromCharacteristic($row->characteristic, ['value_available' => $row->value_available]);
                if ($entry !== null) {
                    $key = $entry['key'];
                    $out[$key] = $entry;
                    if (str_ends_with($key, '_consumable')) {
                        $shortKey = substr($key, 0, -11);
                        if ($shortKey !== '') {
                            $out[$shortKey] = $entry;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            $this->reportMetaBuildFailure('buildConsumableByCharacteristicKey', $e);
        }

        return $out;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function buildConsumableByDofusdbId(): array
    {
        $out = [];
        try {
            $charRows = CharacteristicConsumable::query()
                ->whereIn('entity', [CharacteristicConsumable::ENTITY_ALL, CharacteristicConsumable::ENTITY_CONSUMABLE])
                ->whereNotNull('dofusdb_characteristic_id')
                ->with(['characteristic.masterCharacteristic', 'characteristic.intrinsicCharacteristic'])
                ->get();

            $sorted = $this->sortPivotRowsEntityOverlayLast($charRows);

            foreach ($sorted as $row) {
                $idKey = (string) $row->dofusdb_characteristic_id;
                $entry = $this->rowToDefinition($row->db_column ?? $idKey, $row->characteristic, $this->pivotLimitExtra($row));
                if ($entry !== null && $idKey !== '') {
                    $out[$idKey] = $entry;
                }
            }
        } catch (\Throwable $e) {
            $this->reportMetaBuildFailure('buildConsumableByDofusdbId', $e);
        }

        return $out;
    }

    /**
     * Mapping db_column → définition pour l'entité spell.
     *
     * @return array<string, array{key: string, db_column: string, name: string, short_name: string|null, helper: string|null, descriptions: array|null, icon: string|null, color: string|null, unit: string|null, type: string|null}>
     */
    public function buildSpellByDbColumn(): array
    {
        $out = [];
        try {
            $charRows = CharacteristicSpell::query()
                ->whereIn('entity', [CharacteristicSpell::ENTITY_ALL, CharacteristicSpell::ENTITY_SPELL])
                ->whereNotNull('db_column')
                ->with(['characteristic.masterCharacteristic', 'characteristic.intrinsicCharacteristic'])
                ->get();

            $sorted = $this->sortPivotRowsEntityOverlayLast($charRows);

            foreach ($sorted as $row) {
                $entry = $this->rowToDefinition($row->db_column, $row->characteristic, array_merge(
                    $this->pivotLimitExtra($row),
                    ['value_available' => $row->value_available],
                ));
                if ($entry !== null) {
                    $out[$entry['db_column']] = $entry;
                }
            }
        } catch (\Throwable $e) {
            $this->reportMetaBuildFailure('buildSpellByDbColumn', $e);
        }

        return $out;
    }

    /**
     * Caractéristiques de sort sans colonne SQL (badges d’action, montants d’effet…).
     * Indexées par clé métier pour le frontend.
     *
     * @return array<string, array<string, mixed>>
     */
    public function buildSpellByCharacteristicKey(): array
    {
        $out = [];
        try {
            $charRows = CharacteristicSpell::query()
                ->whereIn('entity', [CharacteristicSpell::ENTITY_ALL, CharacteristicSpell::ENTITY_SPELL])
                ->whereNull('db_column')
                ->with(['characteristic.masterCharacteristic', 'characteristic.intrinsicCharacteristic'])
                ->get();

            $sorted = $this->sortPivotRowsEntityOverlayLast($charRows);

            foreach ($sorted as $row) {
                $characteristic = $row->characteristic;
                if (! $characteristic instanceof Characteristic) {
                    continue;
                }
                $entry = $this->rowToDefinitionFromCharacteristic($characteristic, array_merge(
                    $this->pivotLimitExtra($row),
                    ['value_available' => $row->value_available],
                ));
                if ($entry === null) {
                    continue;
                }
                $key = is_string($entry['key'] ?? null) ? $entry['key'] : '';
                if ($key !== '') {
                    $out[$key] = $entry;
                }
            }
        } catch (\Throwable $e) {
            $this->reportMetaBuildFailure('buildSpellByCharacteristicKey', $e);
        }

        return $out;
    }

    /**
     * Métadonnées pour champs propres au modèle Monster (taille, race), indexés comme en UI (`size`, `monster_race`).
     *
     * @return array<string, array{key: string, db_column: string, name: string, short_name: string|null, helper: string|null, descriptions: array|null, icon: string|null, color: string|null, unit: string|null, type: string|null}>
     */
    public function buildMonsterFieldMeta(): array
    {
        $out = [];
        try {
            $map = [
                'monster_size' => 'size',
                'monster_race' => 'monster_race',
                'monster_is_boss' => 'is_boss',
            ];
            $chars = Characteristic::query()
                ->whereIn('key', array_keys($map))
                ->with('masterCharacteristic')
                ->get();
            foreach ($chars as $c) {
                $uiKey = $map[$c->key] ?? null;
                if ($uiKey === null) {
                    continue;
                }
                $entry = $this->rowToDefinitionFromCharacteristic($c);
                if ($entry !== null) {
                    $out[$uiKey] = $entry;
                }
            }
        } catch (\Throwable $e) {
            $this->reportMetaBuildFailure('buildMonsterFieldMeta', $e);
        }

        return $out;
    }

    /**
     * Invalide le cache des métadonnées caractéristiques (icônes, couleurs, libellés) exposé au frontend.
     */
    public function forgetFrontendCache(): void
    {
        Cache::forget(self::FRONTEND_CACHE_KEY);
    }

    /**
     * Agrège toutes les caractéristiques pour le frontend (chargement au démarrage).
     * Ne met pas en cache un payload vide (ex. panne DB temporaire).
     *
     * @return array<string, mixed>
     */
    public function buildAllForFrontend(): array
    {
        $cached = Cache::get(self::FRONTEND_CACHE_KEY);
        if (is_array($cached) && $this->frontendPayloadLooksPopulated($cached)) {
            return $cached;
        }

        $payload = $this->buildAllForFrontendUncached();
        if ($this->frontendPayloadLooksPopulated($payload)) {
            Cache::put(self::FRONTEND_CACHE_KEY, $payload, 3600);
        } else {
            Cache::forget(self::FRONTEND_CACHE_KEY);
            $this->reportMetaBuildFailure(
                'buildAllForFrontend',
                new \RuntimeException('Payload caractéristiques frontend vide — cache non écrit.'),
            );
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAllForFrontendUncached(): array
    {
        $spellByDbColumn = $this->buildSpellByDbColumn();
        $spellByCharacteristicKey = $this->buildSpellByCharacteristicKey();
        $creatureComputedByKey = $this->buildCreatureComputedByKey();

        return [
            'creature' => [
                'byDbColumn' => $this->applyComposableBonusAliases(
                    $this->buildCreatureByDbColumn(),
                    $creatureComputedByKey,
                ),
                'monsterByDbColumn' => $this->applyComposableBonusAliases(
                    $this->buildMonsterCreatureByDbColumn(),
                    $creatureComputedByKey,
                ),
                'byComputedKey' => $creatureComputedByKey,
                'byMonsterField' => $this->buildMonsterFieldMeta(),
            ],
            'spell' => [
                'byDbColumn' => $spellByDbColumn,
                'byCharacteristicKey' => $spellByCharacteristicKey,
            ],
            'capability' => [
                'byDbColumn' => $spellByDbColumn,
                'byCharacteristicKey' => $spellByCharacteristicKey,
            ],
            'item' => [
                'byDbColumn' => $this->buildObjectByDbColumn(CharacteristicObject::ENTITY_ITEM),
                'byCharacteristicKey' => $this->buildObjectByCharacteristicKey(CharacteristicObject::ENTITY_ITEM),
                'byDofusdbId' => $this->buildObjectByDofusdbId(CharacteristicObject::ENTITY_ITEM),
            ],
            'consumable' => [
                'byDbColumn' => $this->buildConsumableByDbColumn(),
                'byCharacteristicKey' => $this->buildConsumableByCharacteristicKey(),
                'byDofusdbId' => $this->buildConsumableByDofusdbId(),
            ],
            'resource' => [
                'byDbColumn' => [],
                'byCharacteristicKey' => [],
                'byDofusdbId' => [],
            ],
            'panoply' => [
                'byDbColumn' => $this->buildObjectByDbColumn(CharacteristicObject::ENTITY_PANOPLY),
                'byCharacteristicKey' => $this->buildObjectByCharacteristicKey(CharacteristicObject::ENTITY_PANOPLY),
                'byDofusdbId' => $this->buildObjectByDofusdbId(CharacteristicObject::ENTITY_PANOPLY),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function frontendPayloadLooksPopulated(array $payload): bool
    {
        $creatureByDb = $payload['creature']['byDbColumn'] ?? null;

        return is_array($creatureByDb) && $creatureByDb !== [];
    }

    /**
     * @param  list<string>  $entities
     * @return array<string, array{key: string, db_column: string, name: string, short_name: string|null, helper: string|null, descriptions: array|null, icon: string|null, color: string|null, unit: string|null, type: string|null}>
     */
    private function buildCreatureByDbColumnForEntities(array $entities): array
    {
        $out = [];
        try {
            $charRows = CharacteristicCreature::query()
                ->whereIn('entity', $entities)
                ->whereNotNull('db_column')
                ->with(['characteristic.masterCharacteristic'])
                ->get();

            $sorted = $this->sortPivotRowsEntityOverlayLast($charRows);

            foreach ($sorted as $row) {
                $entry = $this->rowToDefinition($row->db_column, $row->characteristic, $this->pivotLimitExtra($row));
                if ($entry !== null) {
                    $out[$entry['db_column']] = $entry;
                    $canonicalKey = (string) ($entry['key'] ?? '');
                    if ($canonicalKey !== '' && $canonicalKey !== $entry['db_column']) {
                        $out[$canonicalKey] = $entry;
                    }
                }
            }
        } catch (\Throwable $e) {
            $this->reportMetaBuildFailure('buildCreatureByDbColumnForEntities', $e);
        }

        return $out;
    }

    /**
     * Indexe les colonnes de stockage `*_bonus` (sauvegardes / compétences) sur la meta de la caractéristique calculée.
     *
     * @param  array<string, array<string, mixed>>  $byDbColumn
     * @param  array<string, array<string, mixed>>  $byComputedKey
     * @return array<string, array<string, mixed>>
     */
    private function applyComposableBonusAliases(array $byDbColumn, array $byComputedKey): array
    {
        foreach (CreatureComposableBonusMetaAliases::all() as $bonusColumn => $characteristicKey) {
            if (isset($byDbColumn[$bonusColumn])) {
                continue;
            }
            $computed = $byComputedKey[$characteristicKey] ?? null;
            if (! is_array($computed)) {
                continue;
            }
            $byDbColumn[$bonusColumn] = $computed;
        }

        return $byDbColumn;
    }

    /**
     * Limites du pivot (`min` / `max`) ; une borne dépendant du niveau prend sa valeur la plus large (niveaux 1 à 20).
     * Ajoute la valeur par défaut du pivot quand elle existe.
     *
     * @return array{limit_min?: string, limit_max?: string, limit_absolute?: bool, default_value?: string}
     */
    private function pivotLimitExtra(object $row): array
    {
        $extra = [];
        $min = $this->limitLabel($row->min ?? null, false);
        $max = $this->limitLabel($row->max ?? null, true);
        if ($min !== null) {
            $extra['limit_min'] = $min;
        }
        if ($max !== null) {
            $extra['limit_max'] = $max;
        }
        if (! empty($row->limit_absolute ?? null)) {
            $extra['limit_absolute'] = true;
        }
        $default = $row->default_value ?? null;
        if ($default !== null && trim((string) $default) !== '') {
            $extra['default_value'] = trim((string) $default);
        }
        $advisedStrong = $this->advisedBandByLevel($row, 'very_strong');
        $advisedWeak = $this->advisedBandByLevel($row, 'very_weak');
        if ($advisedStrong !== null) {
            $extra['advised_max_by_level'] = $advisedStrong;
        }
        if ($advisedWeak !== null) {
            $extra['advised_weak_by_level'] = $advisedWeak;
        }

        return $extra;
    }

    /**
     * Un palier du barème, une valeur par niveau à partir de 1.
     *
     * @return list<int|null>|null
     */
    private function advisedBandByLevel(object $row, string $bandKey): ?array
    {
        $grid = $row->norms_grid ?? null;
        if (! is_array($grid)) {
            return null;
        }
        $band = $grid[$bandKey] ?? null;
        if (! is_array($band) || $band === []) {
            return null;
        }

        $out = [];
        foreach ($band as $value) {
            if ($value === null || $value === '' || ! is_numeric($value)) {
                $out[] = null;

                continue;
            }
            $out[] = (int) round((float) $value);
        }

        return $out;
    }

    private function limitLabel(mixed $raw, bool $isMax): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_int($raw) || is_float($raw)) {
            return (string) (int) $raw;
        }
        $s = trim((string) $raw);
        if (preg_match('/^-?\d+$/', $s) === 1) {
            return $s;
        }
        if (! str_contains($s, 'level')) {
            return null;
        }

        $formulas = app(FormulaResolutionService::class);
        $best = null;
        for ($level = 1; $level <= 20; $level++) {
            $v = $formulas->evaluate($s, ['level' => $level, 'level_creature' => $level]);
            if ($v === null) {
                continue;
            }
            $v = (int) round($v);
            $best = $best === null ? $v : ($isMax ? max($best, $v) : min($best, $v));
        }

        return $best === null ? null : (string) $best;
    }

    /**
     * Construit une entrée à partir de la caractéristique seule (pour byCharacteristicKey).
     *
     * @param  array<string, mixed>  $extra  Champs additionnels (ex. value_available)
     * @return array{key: string, db_column: string, name: string, short_name: string|null, helper: string|null, descriptions: array|null, icon: string|null, color: string|null, unit: string|null, type: string|null, value_available?: array|null}|null
     */
    private function rowToDefinitionFromCharacteristic(Characteristic $characteristic, array $extra = []): ?array
    {
        $characteristic->loadMissing(['intrinsicCharacteristic', 'masterCharacteristic']);
        $c = $characteristic->effectiveCharacteristic();
        $key = $c->key ?? '';
        if ($key === '') {
            return null;
        }

        $icons = $this->resolveCharacteristicIconPaths($c);

        return array_merge([
            'key' => $key,
            'db_column' => $key,
            'name' => $c->name,
            'short_name' => $c->short_name,
            'medium_name' => $c->medium_name,
            'helper' => $c->helper,
            'descriptions' => null,
            'icon' => $icons['icon'],
            'icon_false' => $icons['icon_false'],
            'color' => $c->color,
            'value_overrides' => $this->normalizeValueOverridesIcons($c->value_overrides),
            'unit' => $c->unit,
            'type' => $c->type,
            'hide_when_empty' => (bool) ($c->hide_when_empty ?? false),
            'hide_when_false' => (bool) ($c->hide_when_false ?? false),
        ], $this->characteristicNatureExtra($characteristic), array_filter($extra, fn ($v) => $v !== null));
    }

    /**
     * @return array{nature?: string, status?: string, group?: string, intrinsic_characteristic_id?: int, intrinsic_key?: string}
     */
    private function characteristicNatureExtra(Characteristic $characteristic): array
    {
        $characteristic->loadMissing(['intrinsicCharacteristic', 'masterCharacteristic']);
        $c = $characteristic->effectiveCharacteristic();
        $extra = [];

        $nature = $c->nature;
        if ($nature instanceof CharacteristicNature) {
            $extra['nature'] = $nature->value;
        } elseif (is_string($nature) && $nature !== '') {
            $extra['nature'] = $nature;
        }

        $status = $c->status ?? null;
        if (is_string($status) && $status !== '') {
            $extra['status'] = $status;
        }

        $group = $c->group ?? null;
        if (is_string($group) && $group !== '') {
            $extra['group'] = $group;
        }

        if ($characteristic->intrinsic_characteristic_id !== null) {
            $extra['intrinsic_characteristic_id'] = (int) $characteristic->intrinsic_characteristic_id;
        }
        $intrinsicKey = $characteristic->intrinsicCharacteristic?->key;
        if (is_string($intrinsicKey) && $intrinsicKey !== '') {
            $extra['intrinsic_key'] = $intrinsicKey;
        }

        return $extra;
    }

    /**
     * @param  array<string, mixed>  $extra  Champs additionnels (ex. value_available)
     * @return array{key: string, db_column: string, name: string, short_name: string|null, helper: string|null, descriptions: array|null, icon: string|null, color: string|null, unit: string|null, type: string|null, hide_when_empty?: bool, hide_when_false?: bool, value_available?: array|null}|null
     */
    private function rowToDefinition(mixed $dbColumn, ?Characteristic $characteristic, array $extra = []): ?array
    {
        $dbColumn = is_string($dbColumn) ? trim($dbColumn) : '';
        if ($dbColumn === '') {
            return null;
        }
        if ($characteristic === null) {
            return null;
        }
        $characteristic->loadMissing(['intrinsicCharacteristic', 'masterCharacteristic']);
        $c = $characteristic->effectiveCharacteristic();

        $icons = $this->resolveCharacteristicIconPaths($c);

        return array_merge([
            'key' => $c->key,
            'db_column' => $dbColumn,
            'name' => $c->name,
            'short_name' => $c->short_name,
            'medium_name' => $c->medium_name,
            'helper' => $c->helper,
            // Descriptions lore omises du payload front (~200 Ko) — non requises pour icônes/couleurs/filtres.
            'descriptions' => null,
            'icon' => $icons['icon'],
            'icon_false' => $icons['icon_false'],
            'color' => $c->color,
            'value_overrides' => $this->normalizeValueOverridesIcons($c->value_overrides),
            'unit' => $c->unit,
            'type' => $c->type,
            'hide_when_empty' => (bool) ($c->hide_when_empty ?? false),
            'hide_when_false' => (bool) ($c->hide_when_false ?? false),
        ], $this->characteristicNatureExtra($characteristic), array_filter($extra, fn ($v) => $v !== null));
    }

    /**
     * Lignes pivot : `entity = *` d'abord, puis surcharge (valeurs finales prioritaires).
     *
     * @param  EloquentCollection<int, CharacteristicCreature|CharacteristicObject|CharacteristicSpell>  $rows
     * @return Collection<int, CharacteristicCreature|CharacteristicObject|CharacteristicSpell>
     */
    private function sortPivotRowsEntityOverlayLast(EloquentCollection $rows)
    {
        return $rows->sortBy(fn ($r) => $r->entity === CharacteristicCreature::ENTITY_ALL ? 0 : 1)->values();
    }

    /**
     * @return array{icon: string|null, icon_false: string|null}
     */
    private function resolveCharacteristicIconPaths(Characteristic $c): array
    {
        $icon = $c->icon;
        if (is_string($icon) && $icon !== '' && ! str_starts_with($icon, 'fa-') && ! str_contains($icon, '/')) {
            $icon = 'icons/caracteristics/'.$icon;
        }
        $iconFalse = $c->icon_false ?? null;
        if (is_string($iconFalse) && $iconFalse !== '' && ! str_starts_with($iconFalse, 'fa-') && ! str_contains($iconFalse, '/')) {
            $iconFalse = 'icons/caracteristics/'.$iconFalse;
        }

        return ['icon' => $icon, 'icon_false' => $iconFalse];
    }

    private function reportMetaBuildFailure(string $context, \Throwable $e): void
    {
        Log::warning('CharacteristicMetaByDbColumnService: échec construction métadonnées', [
            'context' => $context,
            'message' => $e->getMessage(),
        ]);
    }

    /**
     * Préfixe les noms d'icônes courts dans les entrées value_overrides.
     *
     * @param  array<int, array<string, mixed>>|null  $overrides
     * @return array<int, array<string, mixed>>|null
     */
    private function normalizeValueOverridesIcons(?array $overrides): ?array
    {
        if ($overrides === null || $overrides === []) {
            return null;
        }

        foreach ($overrides as &$entry) {
            if (! is_array($entry)) {
                continue;
            }
            $icon = $entry['icon'] ?? null;
            if (is_string($icon) && $icon !== '' && ! str_starts_with($icon, 'fa-') && ! str_contains($icon, '/')) {
                $entry['icon'] = 'icons/caracteristics/'.$icon;
            }
        }

        return $overrides;
    }
}
