<?php

declare(strict_types=1);

namespace App\Services\Capability;

use App\Models\CapabilityDegree;
use App\Models\Entity\Capability;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Synchronisation complète des paliers d’une capacité (création, mise à jour, suppression).
 *
 * @example $service->syncAll($capability, [['required_level' => 5, 'pa' => '2']]);
 */
final class CapabilityDegreeService
{
    /**
     * Remplace la liste des paliers. Les ids absents sont supprimés.
     *
     * @param  list<array<string, mixed>>  $degreesPayload
     */
    public function syncAll(Capability $capability, array $degreesPayload): Capability
    {
        return DB::transaction(function () use ($capability, $degreesPayload): Capability {
            $capability->loadMissing('degrees');
            $baseLevel = $this->parseBaseLevel($capability->level);

            $normalized = [];
            foreach ($degreesPayload as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $required = isset($item['required_level']) ? (int) $item['required_level'] : 0;
                if ($required <= $baseLevel) {
                    throw new InvalidArgumentException(
                        "Le palier de niveau {$required} doit être strictement supérieur au niveau de base ({$baseLevel})."
                    );
                }
                $normalized[] = $item;
            }

            usort($normalized, static function (array $a, array $b): int {
                return ((int) ($a['required_level'] ?? 0)) <=> ((int) ($b['required_level'] ?? 0));
            });

            $seenLevels = [];
            foreach ($normalized as $item) {
                $lvl = (int) $item['required_level'];
                if (isset($seenLevels[$lvl])) {
                    throw new InvalidArgumentException("Deux paliers ont le même niveau requis ({$lvl}).");
                }
                $seenLevels[$lvl] = true;
            }

            $incomingIds = [];
            foreach ($normalized as $item) {
                $id = isset($item['id']) ? (int) $item['id'] : 0;
                if ($id > 0) {
                    $incomingIds[] = $id;
                }
            }

            // Supprimer d’abord les absents, puis décaler les positions pour éviter
            // le conflit unique (capability_id, position) à la création.
            CapabilityDegree::query()
                ->where('capability_id', $capability->id)
                ->when(
                    $incomingIds !== [],
                    fn ($q) => $q->whereNotIn('id', $incomingIds),
                    fn ($q) => $q
                )
                ->delete();

            CapabilityDegree::query()
                ->where('capability_id', $capability->id)
                ->update(['position' => DB::raw('position + 10000')]);

            $capability->unsetRelation('degrees');
            $capability->load('degrees');

            foreach ($normalized as $index => $item) {
                $id = isset($item['id']) ? (int) $item['id'] : 0;
                $attrs = $this->attributesFromPayload($item);
                $attrs['capability_id'] = $capability->id;
                $attrs['position'] = $index + 1;
                $attrs['required_level'] = (int) $item['required_level'];

                if ($id > 0) {
                    /** @var CapabilityDegree|null $degree */
                    $degree = $capability->degrees->firstWhere('id', $id);
                    if ($degree === null) {
                        $degree = CapabilityDegree::query()->create($attrs);
                    } else {
                        $degree->update($attrs);
                    }
                } else {
                    $degree = CapabilityDegree::query()->create($attrs);
                }

                $this->syncConditions($degree, $item);
            }

            return $capability->fresh(['degrees.conditions', 'conditions']) ?? $capability;
        });
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function attributesFromPayload(array $item): array
    {
        $attrs = [
            'inherits_conditions' => array_key_exists('inherits_conditions', $item)
                ? (bool) $item['inherits_conditions']
                : true,
            'note' => $this->nullableString($item['note'] ?? null),
            'effect' => $this->nullableText($item['effect'] ?? null),
        ];

        foreach (CapabilityDegree::PROPERTY_KEYS as $key) {
            if (! array_key_exists($key, $item)) {
                $attrs[$key] = null;

                continue;
            }
            $raw = $item[$key];
            if (in_array($key, CapabilityDegree::BOOL_PROPERTY_KEYS, true)) {
                $attrs[$key] = $raw === null || $raw === '' ? null : (bool) $raw;
            } else {
                $attrs[$key] = $this->nullableString(is_scalar($raw) || $raw === null ? $raw : null);
            }
        }

        return $attrs;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function syncConditions(CapabilityDegree $degree, array $item): void
    {
        $inherits = array_key_exists('inherits_conditions', $item)
            ? (bool) $item['inherits_conditions']
            : true;

        if ($inherits) {
            $degree->conditions()->sync([]);

            return;
        }

        $ids = [];
        foreach ((array) ($item['condition_ids'] ?? []) as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        $degree->conditions()->sync(array_values(array_unique($ids)));
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $str = trim((string) $value);

        return $str === '' ? null : $str;
    }

    private function nullableText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $str = (string) $value;
        if (trim(strip_tags($str)) === '' && ! str_contains($str, '<img')) {
            return null;
        }

        return $str;
    }

    private function parseBaseLevel(mixed $level): int
    {
        if (is_numeric($level)) {
            return max(0, (int) $level);
        }
        if (is_string($level) && preg_match('/\d+/', $level, $m) === 1) {
            return max(0, (int) $m[0]);
        }

        return 1;
    }
}
