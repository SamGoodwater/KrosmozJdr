<?php

namespace App\Http\Resources\Entity;

use App\Services\Spell\SpellDegreesSerializer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource API/Frontend pour l'entité Consumable.
 */
class ConsumableResource extends JsonResource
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
            'description' => $this->description,
            'effect' => $this->effect,
            'bonus' => $this->bonus,
            'bonus_entries' => is_array($this->bonus_entries) ? $this->bonus_entries : [],
            'level' => $this->level,
            'po_min' => $this->po_min,
            'po_max' => $this->po_max,
            'area' => $this->area,
            'duration' => $this->duration,
            'casting_time' => $this->casting_time,
            'recipe' => $this->recipe,
            'price' => $this->displayPriceKamas(),
            'price_calculated' => $this->price_calculated !== null ? (int) $this->price_calculated : null,
            'price_custom' => $this->price_custom !== null ? (int) $this->price_custom : null,
            'price_formula' => $this->price_formula,
            'price_total_forced' => (bool) ($this->price_total_forced ?? false),
            'price_include_bonus' => (bool) ($this->price_include_bonus ?? false),
            'price_include_resources' => (bool) ($this->price_include_resources ?? true),
            'price_resources' => $this->relationLoaded('resources')
                ? $this->resourcesPriceKamas()
                : null,
            'rarity' => $this->rarity,
            'state' => $this->state,
            'read_level' => (int) ($this->read_level ?? 0),
            'write_level' => (int) ($this->write_level ?? 0),
            'is_public' => (bool) ($this->is_public ?? true),
            'dofus_version' => $this->dofus_version,
            'image' => $this->image,
            'auto_update' => $this->auto_update,
            'consumable_type_id' => $this->consumable_type_id,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'deleted_at' => $this->deleted_at?->toISOString(),

            // Relations
            'createdBy' => $this->whenLoaded('createdBy'),
            'consumableType' => $this->whenLoaded('consumableType'),
            'resources' => $this->whenLoaded('resources'),
            'spellDegrees' => $this->when(
                $this->relationLoaded('degrees'),
                fn () => app(SpellDegreesSerializer::class)->serializeConsumable($this->resource)
            ),
            'creatures' => $this->whenLoaded('creatures'),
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
}
