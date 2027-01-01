<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Models\Entity\Creature;
use App\Services\Entity\EntityLibraryAccessService;
use Illuminate\Database\Eloquent\Model;

/**
 * Une fiche publique ne peut lier que des fiches publiques du grimoire.
 * Toute liaison exige aussi `view` sur chaque enfant.
 */
trait GuardsPublicLibraryLinks
{
    /**
     * @param  list<int|string>  $ids
     */
    protected function assertPublicMayLinkLibraryChildren(Model $parent, string $childType, array $ids): void
    {
        $normalized = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $ids),
            static fn (int $id): bool => $id > 0,
        )));

        app(EntityLibraryAccessService::class)
            ->assertPublicParentMayLink($parent, $childType, $normalized, request()->user());
    }

    /**
     * @param  list<int|string>  $ids
     */
    protected function assertCreatureMayLinkLibraryChildren(Creature $creature, string $childType, array $ids): void
    {
        $normalized = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $ids),
            static fn (int $id): bool => $id > 0,
        )));

        app(EntityLibraryAccessService::class)
            ->assertCreatureMayLink($creature, $childType, $normalized, request()->user());
    }
}
