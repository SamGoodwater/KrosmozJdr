<?php

namespace App\Http\Resources\Entity;

use App\Services\Spell\SpellDegreesSerializer;
use App\Support\Entity\ItemPanoplyPayload;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource API/Frontend pour l'entité Item.
 */
class ItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'official_id' => $this->official_id,
            'dofusdb_id' => $this->dofusdb_id,
            'name' => $this->name,
            'level' => $this->level,
            'description' => $this->description,
            'effect' => $this->effect,
            'bonus' => $this->bonus,
            'bonus_entries' => is_array($this->bonus_entries) ? $this->bonus_entries : [],
            'recipe' => $this->recipe,
            'price' => $this->displayPriceKamas(),
            'price_calculated' => $this->price_calculated !== null ? (int) $this->price_calculated : null,
            'price_custom' => $this->price_custom !== null ? (int) $this->price_custom : null,
            'price_formula' => $this->price_formula,
            'price_total_forced' => (bool) ($this->price_total_forced ?? false),
            'price_include_bonus' => (bool) ($this->price_include_bonus ?? true),
            'price_include_resources' => (bool) ($this->price_include_resources ?? false),
            'price_resources' => $this->relationLoaded('resources')
                ? $this->resourcesPriceKamas()
                : null,
            'rarity' => $this->rarity,
            'dofus_version' => $this->dofus_version,
            'state' => $this->state,
            'read_level' => (int) ($this->read_level ?? 0),
            'write_level' => (int) ($this->write_level ?? 0),
            'is_public' => (bool) ($this->is_public ?? true),
            'image' => $this->image,
            'auto_update' => $this->auto_update,
            'item_type_id' => $this->item_type_id,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'deleted_at' => $this->deleted_at?->toISOString(),

            // Relations
            'createdBy' => $this->whenLoaded('createdBy'),
            'itemType' => $this->whenLoaded('itemType'),
            'resources' => $this->getResourcesArray(),
            'spellDegrees' => $this->when(
                $this->relationLoaded('degrees'),
                fn () => app(SpellDegreesSerializer::class)->serializeItem($this->resource)
            ),
            'panoplies' => $this->whenLoaded(
                'panoplies',
                fn () => ItemPanoplyPayload::fromItem($this->resource, $request->user())
            ),
            'scenarios' => $this->whenLoaded('scenarios'),
            'campaigns' => $this->whenLoaded('campaigns'),
            'shops' => $this->whenLoaded('shops'),

            // Droits d'accès
            'can' => [
                'update' => $user ? $user->can('update', $this->resource) : false,
                'publish' => $user ? $user->can('publish', $this->resource) : false,
                'delete' => $user ? $user->can('delete', $this->resource) : false,
                'view' => $user ? $user->can('view', $this->resource) : false,
            ],
        ];
    }

    /**
     * Retourne toujours un tableau pour les ressources, même si la relation n'est pas chargée.
     */
    protected function getResourcesArray(): array
    {
        try {
            if ($this->relationLoaded('resources')) {
                return $this->resources->map(function ($resource) {
                    $price = $resource->price;
                    $priceInt = is_numeric($price) ? (int) round((float) $price) : null;

                    return [
                        'id' => $resource->id,
                        'name' => $resource->name,
                        'description' => $resource->description,
                        'level' => $resource->level,
                        'image' => $resource->image,
                        'price' => $priceInt !== null && $priceInt > 0 ? $priceInt : ($priceInt === 0 ? 0 : null),
                        'pivot' => $resource->pivot ? [
                            'quantity' => $resource->pivot->quantity ?? null,
                        ] : null,
                    ];
                })->values()->all();
            }
        } catch (\Exception $e) {
            // Si la relation n'existe pas ou n'est pas chargée, retourner un tableau vide
        }

        return [];
    }
}
