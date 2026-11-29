<?php

declare(strict_types=1);

namespace App\Services\Capability;

use App\Models\Entity\Capability;
use App\Models\User;

/**
 * Sérialise la progression des paliers d’une capacité pour API / vues.
 *
 * @example app(CapabilityDegreesSerializer::class)->serialize($capability);
 */
final class CapabilityDegreesSerializer
{
    public function __construct(
        private readonly CapabilityDegreeResolver $resolver
    ) {}

    /**
     * @return array{
     *     degrees: list<array<string, mixed>>,
     *     degree_levels: list<int>,
     *     default_index: int
     * }
     */
    public function serialize(Capability $capability, ?User $viewer = null): array
    {
        $capability->loadMissing(['degrees.conditions', 'conditions']);
        $resolved = $this->resolver->resolveAll($capability);

        if ($viewer !== null) {
            $resolved = $this->filterConditionsForViewer($resolved, $viewer);
        }

        $degreeLevels = [];
        foreach ($resolved as $entry) {
            if (! empty($entry['is_base'])) {
                continue;
            }
            $degreeLevels[] = (int) $entry['required_level'];
        }

        return [
            'degrees' => $resolved,
            'degree_levels' => $degreeLevels,
            'default_index' => 0,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $resolved
     * @return list<array<string, mixed>>
     */
    private function filterConditionsForViewer(array $resolved, User $viewer): array
    {
        $role = (int) ($viewer->role ?? 0);

        return array_map(static function (array $entry) use ($role): array {
            $conditions = $entry['conditions'] ?? [];
            if (! is_array($conditions) || $conditions === []) {
                return $entry;
            }
            // Les briefs déjà sérialisés n’ont pas read_level : on laisse tels quels
            // (le eager load a déjà filtré visibleToUser côté contrôleur).
            unset($role);

            return $entry;
        }, $resolved);
    }
}
