<?php

declare(strict_types=1);

namespace App\Services\Creature;

use App\Models\Entity\Creature;
use App\Models\Entity\Npc;
use App\Models\User;
use App\Support\Entity\ItemPanoplyPayload;

/**
 * Instantané JSON du kit (pièces, consommables, ressources, panoplies).
 *
 * Ne sérialise que les entités `visibleToUser` : une mutation ne doit pas
 * révéler une pièce que la fiche lecture masque déjà. L’inverse est vrai
 * aussi : un `sync()` ne doit pas détacher une ligne masquée.
 *
 * @example
 * $payload = app(CreatureKitSnapshot::class)->payload($npc->creature, $npc);
 * // ['creature' => ['id' => 12, 'items' => [...], ...], 'panoplies' => [...]]
 */
final class CreatureKitSnapshot
{
    /**
     * Recharge les liaisons du kit et les sérialise pour le front.
     *
     * @param  Creature|null  $creature  Corps créature dont on lit le kit
     * @param  Npc|null  $npc  PNJ dont on inclut les panoplies liées
     * @param  User|null  $viewer  Visiteur ; défaut : utilisateur authentifié
     * @return array{creature: array<string, mixed>|null, panoplies?: list<array<string, mixed>>}
     *
     * @example
     * app(CreatureKitSnapshot::class)->payload($monster->creature);
     * // ['creature' => ['id' => 4, 'items' => [...], 'consumables' => [...], 'resources' => [...]]]
     */
    public function payload(?Creature $creature, ?Npc $npc = null, ?User $viewer = null): array
    {
        $viewer ??= auth()->user();
        $payload = ['creature' => null];

        if ($creature !== null) {
            $creature->unsetRelation('items');
            $creature->unsetRelation('consumables');
            $creature->unsetRelation('resources');
            $creature->load([
                'items' => fn ($query) => $query
                    ->visibleToUser($viewer)
                    ->orderBy('name')
                    ->with([
                        'itemType:id,name,dofusdb_type_id',
                        ...ItemPanoplyPayload::eagerLoad($viewer),
                    ]),
                'consumables' => fn ($query) => $query->visibleToUser($viewer)->orderBy('name'),
                'resources' => fn ($query) => $query->visibleToUser($viewer)->orderBy('name'),
            ]);

            $payload['creature'] = [
                'id' => $creature->id,
                'image' => $creature->image,
                'items' => $creature->items->toArray(),
                'consumables' => $creature->consumables->toArray(),
                'resources' => $creature->resources->toArray(),
            ];
        }

        if ($npc !== null) {
            $npc->unsetRelation('panoplies');
            $npc->load([
                'panoplies' => fn ($query) => $query
                    ->visibleToUser($viewer)
                    ->orderBy('name')
                    ->with([
                        'items' => fn ($itemQuery) => $itemQuery
                            ->visibleToUser($viewer)
                            ->with(['itemType:id,name,dofusdb_type_id']),
                    ]),
            ]);
            $payload['panoplies'] = $npc->panoplies->toArray();
        }

        return $payload;
    }
}
