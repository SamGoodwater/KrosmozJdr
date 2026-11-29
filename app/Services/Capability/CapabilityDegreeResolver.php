<?php

declare(strict_types=1);

namespace App\Services\Capability;

use App\Models\CapabilityDegree;
use App\Models\Entity\Capability;
use App\Models\Entity\Condition;
use Illuminate\Support\Collection;

/**
 * Résolution des paliers de capacité : héritage en chaîne depuis la fiche de base.
 *
 * Une valeur null (ou chaîne vide pour les textes) reprend le palier précédent.
 *
 * @example $resolver->resolveAll($capability);
 * // [ ['is_base' => true, ...], ['required_level' => 5, ...], ... ]
 */
final class CapabilityDegreeResolver
{
    /**
     * Liste ordonnée : base (index 0) puis chaque palier résolu.
     *
     * @return list<array<string, mixed>>
     */
    public function resolveAll(Capability $capability): array
    {
        $capability->loadMissing(['degrees.conditions', 'conditions']);
        $degrees = $capability->degrees->sortBy('position')->values();

        $resolved = [];
        $resolved[] = $this->resolveBase($capability);

        $previous = $resolved[0];
        foreach ($degrees as $degree) {
            $entry = $this->resolveDegree($capability, $degree, $previous);
            $resolved[] = $entry;
            $previous = $entry;
        }

        return $resolved;
    }

    /**
     * Dernier palier dont required_level ≤ $level (ou la base).
     *
     * @return array<string, mixed>
     */
    public function selectForLevel(Capability $capability, ?int $level): array
    {
        $all = $this->resolveAll($capability);
        if ($level === null) {
            return $all[0];
        }

        $eligible = array_values(array_filter(
            $all,
            static fn (array $entry): bool => (int) ($entry['required_level'] ?? 0) <= $level
        ));

        return $eligible !== [] ? $eligible[array_key_last($eligible)] : $all[0];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveBase(Capability $capability): array
    {
        $properties = [];
        $sources = [];
        foreach (CapabilityDegree::PROPERTY_KEYS as $key) {
            $properties[$key] = $capability->getAttribute($key);
            $sources[$key] = 'base';
        }

        $conditions = $capability->relationLoaded('conditions')
            ? $capability->conditions
            : collect();

        return [
            'id' => null,
            'is_base' => true,
            'position' => 0,
            'required_level' => $this->parseBaseLevel($capability->level),
            'note' => null,
            'properties' => $properties,
            'property_sources' => $sources,
            'effect' => (string) ($capability->effect ?? ''),
            'effect_source' => 'base',
            'inherits_conditions' => true,
            'conditions' => $this->serializeConditions($conditions),
            'condition_ids' => $conditions->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'conditions_source' => 'base',
        ];
    }

    /**
     * @param  array<string, mixed>  $previous
     * @return array<string, mixed>
     */
    private function resolveDegree(Capability $capability, CapabilityDegree $degree, array $previous): array
    {
        $properties = [];
        $sources = [];
        foreach (CapabilityDegree::PROPERTY_KEYS as $key) {
            $raw = $degree->getAttribute($key);
            if ($this->isOverride($key, $raw)) {
                $properties[$key] = $raw;
                $sources[$key] = 'degree';
            } else {
                $properties[$key] = $previous['properties'][$key] ?? null;
                $prevSource = (string) ($previous['property_sources'][$key] ?? 'base');
                $sources[$key] = $prevSource === 'degree' ? 'previous' : $prevSource;
            }
        }

        $effectRaw = $degree->effect;
        if (is_string($effectRaw) && trim($effectRaw) !== '') {
            $effect = $effectRaw;
            $effectSource = 'degree';
        } else {
            $effect = (string) ($previous['effect'] ?? '');
            $prevEffectSource = (string) ($previous['effect_source'] ?? 'base');
            $effectSource = $prevEffectSource === 'degree' ? 'previous' : $prevEffectSource;
        }

        $inheritsConditions = (bool) ($degree->inherits_conditions ?? true);
        if ($inheritsConditions) {
            $conditionIds = $previous['condition_ids'] ?? [];
            $conditions = $previous['conditions'] ?? [];
            $prevCondSource = (string) ($previous['conditions_source'] ?? 'base');
            $conditionsSource = $prevCondSource === 'degree' ? 'previous' : $prevCondSource;
        } else {
            $degree->loadMissing('conditions');
            $conditionCollection = $degree->conditions;
            $conditions = $this->serializeConditions($conditionCollection);
            $conditionIds = $conditionCollection->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
            $conditionsSource = 'degree';
        }

        return [
            'id' => $degree->id,
            'is_base' => false,
            'position' => (int) $degree->position,
            'required_level' => (int) $degree->required_level,
            'note' => $degree->note,
            'properties' => $properties,
            'property_sources' => $sources,
            'effect' => $effect,
            'effect_source' => $effectSource,
            'inherits_conditions' => $inheritsConditions,
            'conditions' => $conditions,
            'condition_ids' => $conditionIds,
            'conditions_source' => $conditionsSource,
            'raw' => [
                'pa' => $degree->pa,
                'pa_from_wakfu_reserve' => $degree->pa_from_wakfu_reserve,
                'po' => $degree->po,
                'po_editable' => $degree->po_editable,
                'time_before_use_again' => $degree->time_before_use_again,
                'casting_time' => $degree->casting_time,
                'duration' => $degree->duration,
                'ritual_available' => $degree->ritual_available,
                'powerful' => $degree->powerful,
                'effect' => $degree->effect,
                'note' => $degree->note,
                'inherits_conditions' => $inheritsConditions,
                'condition_ids' => $inheritsConditions
                    ? []
                    : $degree->conditions->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            ],
        ];
    }

    private function isOverride(string $key, mixed $raw): bool
    {
        if (in_array($key, CapabilityDegree::BOOL_PROPERTY_KEYS, true)) {
            return $raw !== null;
        }

        if ($raw === null) {
            return false;
        }

        if (is_string($raw) && trim($raw) === '') {
            return false;
        }

        return true;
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

    /**
     * @param  Collection<int, Condition>|iterable<int, Condition>  $conditions
     * @return list<array{id: int, name: string, image: string|null, dissipable: bool}>
     */
    private function serializeConditions(iterable $conditions): array
    {
        $out = [];
        foreach ($conditions as $condition) {
            if (! $condition instanceof Condition) {
                continue;
            }
            $out[] = [
                'id' => (int) $condition->id,
                'name' => (string) $condition->name,
                'image' => $condition->image,
                'dissipable' => (bool) ($condition->dissipable ?? true),
            ];
        }

        return $out;
    }
}
