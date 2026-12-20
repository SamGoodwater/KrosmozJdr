<?php

declare(strict_types=1);

namespace App\Support\Characteristic;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Transforme un ancien malus de critique en bonus d’échec de même magnitude.
 *
 * @example CriticalFailureLegacyMigrator::migrateStoredValues();
 */
final class CriticalFailureLegacyMigrator
{
    /**
     * Parcourt créatures, objets, consommables et effets déjà enregistrés.
     */
    public static function migrateStoredValues(): void
    {
        self::migrateCreatures();
        self::migrateJsonColumn('items', 'effect');
        self::migrateJsonColumn('panoplies', 'bonus');
        self::migrateJsonColumn('consumables', 'bonus');
        self::migrateEffectRows('spell_degree_effects');
        self::migrateEffectRows('effect_sub_effect');
    }

    /**
     * Un total ou un contexte numérique négatif devient de l’échec.
     */
    private static function migrateCreatures(): void
    {
        if (! Schema::hasTable('creatures') || ! Schema::hasColumn('creatures', 'failure_hit')) {
            return;
        }

        $columns = ['id', 'critical_hit', 'failure_hit'];
        if (Schema::hasColumn('creatures', 'critical_hit_context')) {
            $columns[] = 'critical_hit_context';
            $columns[] = 'failure_hit_context';
        }

        DB::table('creatures')->orderBy('id')->select($columns)->chunkById(200, function ($rows): void {
            foreach ($rows as $row) {
                $update = [];
                $split = self::splitNumeric($row->critical_hit ?? null, $row->failure_hit ?? null);
                if ($split !== null) {
                    $update['critical_hit'] = $split['critical'];
                    $update['failure_hit'] = $split['failure'];
                }
                if (Schema::hasColumn('creatures', 'critical_hit_context')) {
                    $context = self::splitNumeric($row->critical_hit_context ?? null, $row->failure_hit_context ?? null);
                    if ($context !== null) {
                        $update['critical_hit_context'] = $context['critical'];
                        $update['failure_hit_context'] = $context['failure'];
                    }
                }
                if ($update !== []) {
                    DB::table('creatures')->where('id', $row->id)->update($update);
                }
            }
        });
    }

    private static function migrateJsonColumn(string $table, string $column): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        DB::table($table)->orderBy('id')->select(['id', $column])->chunkById(200, function ($rows) use ($table, $column): void {
            foreach ($rows as $row) {
                $decoded = self::decodeJson($row->{$column} ?? null);
                if ($decoded === null) {
                    continue;
                }
                $migrated = self::migrateBonusTree($decoded);
                if ($migrated === $decoded) {
                    continue;
                }
                DB::table($table)->where('id', $row->id)->update([
                    $column => json_encode($migrated, JSON_UNESCAPED_UNICODE),
                ]);
            }
        });
    }

    private static function migrateEffectRows(string $table): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'params')) {
            return;
        }

        DB::table($table)->orderBy('id')->select(['id', 'params', 'value_min', 'value_max'])->chunkById(200, function ($rows) use ($table): void {
            foreach ($rows as $row) {
                $params = self::decodeJson($row->params ?? null);
                if (! is_array($params)) {
                    continue;
                }
                $characteristic = (string) ($params['characteristic'] ?? '');
                if (! self::isCriticalKey($characteristic)) {
                    continue;
                }

                $changed = false;
                $update = [];
                foreach (['value_converted', 'value'] as $field) {
                    if (! isset($params[$field]) || ! is_numeric($params[$field]) || (float) $params[$field] >= 0) {
                        continue;
                    }
                    $params['characteristic'] = self::failureKeyFor($characteristic);
                    $params[$field] = abs((float) $params[$field]);
                    if (isset($params['value_formula']) && is_numeric($params['value_formula'])) {
                        $params['value_formula'] = (string) abs((float) $params['value_formula']);
                    }
                    $changed = true;
                }

                $min = $row->value_min;
                $max = $row->value_max;
                if (is_numeric($min) && (float) $min < 0) {
                    $update['value_min'] = abs((int) $min);
                    $changed = true;
                    $params['characteristic'] = self::failureKeyFor($characteristic);
                }
                if (is_numeric($max) && (float) $max < 0) {
                    $update['value_max'] = abs((int) $max);
                    $changed = true;
                    $params['characteristic'] = self::failureKeyFor($characteristic);
                }

                if (! $changed) {
                    continue;
                }
                $update['params'] = json_encode($params, JSON_UNESCAPED_UNICODE);
                DB::table($table)->where('id', $row->id)->update($update);
            }
        });
    }

    /**
     * @param  array<mixed>  $tree
     * @return array<mixed>
     */
    private static function migrateBonusTree(array $tree): array
    {
        if (self::looksLikeBonusMap($tree)) {
            return self::migrateBonusMap($tree);
        }

        $out = [];
        foreach ($tree as $key => $value) {
            $out[$key] = is_array($value) ? self::migrateBonusTree($value) : $value;
        }

        return $out;
    }

    /**
     * @param  array<mixed>  $map
     */
    private static function looksLikeBonusMap(array $map): bool
    {
        foreach (array_keys($map) as $key) {
            if (is_string($key) && (self::isCriticalKey($key) || self::isFailureKey($key))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $map
     * @return array<string, mixed>
     */
    private static function migrateBonusMap(array $map): array
    {
        foreach (['critical_hit', 'critical', 'critical_hit_object', 'critical_spell', 'critical_consumable'] as $critKey) {
            if (! array_key_exists($critKey, $map) || ! is_numeric($map[$critKey])) {
                continue;
            }
            $value = (float) $map[$critKey];
            if ($value >= 0) {
                continue;
            }
            $failureKey = self::failureKeyFor($critKey);
            $existing = isset($map[$failureKey]) && is_numeric($map[$failureKey]) ? (float) $map[$failureKey] : 0.0;
            $sum = $existing + abs($value);
            $map[$failureKey] = self::clampFailure($failureKey, $sum);
            unset($map[$critKey]);
        }

        return $map;
    }

    /**
     * @return array{critical: string, failure: string}|null
     */
    private static function splitNumeric(mixed $critical, mixed $failure): ?array
    {
        if (! is_numeric($critical) || (float) $critical >= 0) {
            return null;
        }

        $failureValue = is_numeric($failure) ? (float) $failure : 0.0;

        return [
            'critical' => '0',
            'failure' => (string) ($failureValue + abs((float) $critical)),
        ];
    }

    /**
     * @return array<mixed>|null
     */
    private static function decodeJson(mixed $raw): ?array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    public static function isCriticalKey(string $key): bool
    {
        return in_array($key, [
            'critical',
            'critical_hit',
            'critical_hit_creature',
            'critical_hit_object',
            'critical_spell',
            'critical_consumable',
        ], true);
    }

    public static function isFailureKey(string $key): bool
    {
        return str_contains($key, 'failure');
    }

    public static function failureKeyFor(string $criticalKey): string
    {
        return match ($criticalKey) {
            'critical' => 'failure',
            'critical_spell' => 'failure_spell',
            'critical_consumable' => 'failure_consumable',
            'critical_hit_object' => 'failure_hit_object',
            'critical_hit_creature' => 'failure_hit_creature',
            default => 'failure_hit',
        };
    }

    /**
     * Borne l’échec d’objet à 3, de sort/consommable à 5.
     */
    private static function clampFailure(string $failureKey, float $value): int
    {
        $max = in_array($failureKey, ['failure', 'failure_spell', 'failure_consumable'], true) ? 5 : 3;

        return (int) max(0, min($max, $value));
    }
}
