<?php

namespace App\Http\Resources\Entity;

use App\Models\Entity\Spell;
use App\Services\Effect\SpellNestedPreviewSerializer;
use App\Support\Creature\CreatureComposableColumns;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource API/Frontend pour l'entité Creature.
 */
class CreatureResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        $composable = [];
        foreach (CreatureComposableColumns::all() as $column) {
            $composable[$column] = $this->{$column};
            $context = CreatureComposableColumns::contextColumn($column);
            $composable[$context] = $this->{$context};
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'hostility' => $this->hostility,
            'location' => $this->location,
            'level' => $this->level,
            'intimidation_ability' => $this->intimidation_ability,
            'image' => $this->image,
            'life_dice_total' => $this->life_dice_total,
            'life_dice' => $this->life_dice,
            ...$composable,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'deleted_at' => $this->deleted_at?->toISOString(),

            // Relations
            'createdBy' => $this->whenLoaded('createdBy'),
            'conditions' => $this->whenLoaded('conditions'),
            'creatureTraits' => $this->whenLoaded('creatureTraits', fn () => CreatureTraitResource::collection($this->creatureTraits)->resolve($request)),
            'capabilities' => $this->whenLoaded('capabilities'),
            'aptitudes' => $this->whenLoaded('aptitudes'),
            'items' => ($this->relationLoaded('items') || isset($this->items)) ? $this->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'description' => $item->description,
                    'level' => $item->level,
                    'image' => $item->image,
                    'rarity' => $item->rarity ?? null,
                    'bonus' => $item->bonus ?? null,
                    'item_type_id' => $item->item_type_id ?? null,
                    'itemType' => $item->relationLoaded('itemType') && $item->itemType
                        ? [
                            'id' => $item->itemType->id,
                            'name' => $item->itemType->name,
                            'dofusdb_type_id' => $item->itemType->dofusdb_type_id,
                        ]
                        : null,
                    'pivot' => $item->pivot ? [
                        'quantity' => $item->pivot->quantity ?? null,
                        'equipped' => (bool) ($item->pivot->equipped ?? true),
                        'slot' => $item->pivot->slot ?? null,
                        'slot_index' => (int) ($item->pivot->slot_index ?? 0),
                    ] : null,
                ];
            })->values()->all() : [],
            'resources' => ($this->relationLoaded('resources') || isset($this->resources)) ? $this->resources->map(function ($resource) {
                return [
                    'id' => $resource->id,
                    'name' => $resource->name,
                    'description' => $resource->description,
                    'level' => $resource->level,
                    'rarity' => $resource->rarity ?? null,
                    'image' => $resource->image ?? null,
                    'state' => $resource->state ?? null,
                    'pivot' => $resource->pivot ? [
                        'quantity' => $resource->pivot->quantity ?? null,
                        'drop_rate' => $resource->pivot->drop_rate ?? null,
                    ] : null,
                ];
            })->values()->all() : [],
            'spells' => $this->whenLoaded('spells', function () {
                $serializer = app(SpellNestedPreviewSerializer::class);
                foreach ($this->spells as $spell) {
                    if ($spell instanceof Spell) {
                        $serializer->decorate($spell);
                    }
                }

                return $this->spells;
            }),
            'consumables' => ($this->relationLoaded('consumables') || isset($this->consumables)) ? $this->consumables->map(function ($consumable) {
                return [
                    'id' => $consumable->id,
                    'name' => $consumable->name,
                    'description' => $consumable->description,
                    'level' => $consumable->level,
                    'rarity' => $consumable->rarity ?? null,
                    'image' => $consumable->image ?? null,
                    'state' => $consumable->state ?? null,
                    'pivot' => $consumable->pivot ? [
                        'quantity' => $consumable->pivot->quantity ?? null,
                    ] : null,
                ];
            })->values()->all() : [],
            'npc' => $this->whenLoaded('npc'),
            'monster' => $this->whenLoaded('monster'),

            // Droits d'accès
            'can' => [
                'update' => $user ? $user->can('update', $this->resource) : false,
                'publish' => $user ? $user->can('publish', $this->resource) : false,
                'delete' => $user ? $user->can('delete', $this->resource) : false,
                'view' => $user ? $user->can('view', $this->resource) : false,
            ],
        ];
    }
}
