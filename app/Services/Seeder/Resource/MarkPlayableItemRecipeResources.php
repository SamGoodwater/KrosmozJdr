<?php

declare(strict_types=1);

namespace App\Services\Seeder\Resource;

use App\Models\Entity\Consumable;
use App\Models\Entity\Item;
use App\Models\Entity\Resource;
use Illuminate\Database\Eloquent\Builder;

/**
 * Passe en `playable` les ressources liées aux recettes d’équipements ou de consommables
 * déjà utilisables en jeu (`playable` ou `auto`).
 *
 * Identité Dofus inchangée (nom, type). Le prix JDR est posé ensuite
 * ({@see ApplyPlayableResourceKamasPricing}).
 *
 * @example
 * $count = app(MarkPlayableItemRecipeResources::class)->mark();
 */
final class MarkPlayableItemRecipeResources
{
    /**
     * @return int Nombre de ressources dont l’état vient de passer à jouable
     */
    public function mark(): int
    {
        return Resource::query()
            ->where('state', '!=', Resource::STATE_PLAYABLE)
            ->where(function (Builder $query): void {
                $query
                    ->whereHas('items', static function (Builder $items): void {
                        $items->whereIn('items.state', [Item::STATE_PLAYABLE, Item::STATE_AUTO]);
                    })
                    ->orWhereHas('consumables', static function (Builder $consumables): void {
                        $consumables->whereIn('consumables.state', [
                            Consumable::STATE_PLAYABLE,
                            Consumable::STATE_AUTO,
                        ]);
                    });
            })
            ->update(['state' => Resource::STATE_PLAYABLE]);
    }
}
