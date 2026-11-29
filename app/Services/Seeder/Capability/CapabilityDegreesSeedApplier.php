<?php

declare(strict_types=1);

namespace App\Services\Seeder\Capability;

use App\Models\Entity\Capability;
use App\Services\Capability\CapabilityDegreeService;

/**
 * Applique une clé optionnelle `degrees` depuis les sources de seed.
 *
 * Règle : seulement si `$overwrite` est vrai, ou si la capacité n’a encore aucun palier
 * (la base reste la source de vérité hors overwrite).
 *
 * @example app(CapabilityDegreesSeedApplier::class)->apply($cap, $entry['degrees'] ?? null, $overwrite);
 */
final class CapabilityDegreesSeedApplier
{
    public function __construct(
        private readonly CapabilityDegreeService $service
    ) {}

    /**
     * @param  list<array<string, mixed>>|null  $degrees
     */
    public function apply(Capability $capability, ?array $degrees, bool $overwrite): void
    {
        if ($degrees === null || $degrees === []) {
            return;
        }

        $capability->loadMissing('degrees');
        if (! $overwrite && $capability->degrees->isNotEmpty()) {
            return;
        }

        $this->service->syncAll($capability, $degrees);
    }
}
