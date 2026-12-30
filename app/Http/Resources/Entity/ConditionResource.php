<?php

namespace App\Http\Resources\Entity;

use App\Services\Spell\SpellDegreesSerializer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource API/Frontend pour l'entité Condition.
 *
 * Structure et expose les champs principaux, relations et droits d'accès pour le frontend/API.
 */
class ConditionResource extends JsonResource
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
            'name' => $this->name,
            'description' => $this->description,
            'state' => $this->state,
            'read_level' => (int) ($this->read_level ?? 0),
            'write_level' => (int) ($this->write_level ?? 0),
            'is_public' => (bool) ($this->is_public ?? true),
            'dissipable' => (bool) ($this->dissipable ?? true),
            ...$this->resource->mechanicalFlagValues(),
            'image' => $this->image,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'deleted_at' => $this->deleted_at?->toISOString(),

            // Relations (chargées uniquement si incluses)
            'createdBy' => $this->whenLoaded('createdBy'),
            'creatures' => $this->whenLoaded('creatures'),
            'spell_degrees' => $this->when(
                $this->resource->relationLoaded('degrees'),
                fn () => app(SpellDegreesSerializer::class)->serializeMorphOwner($this->resource),
            ),

            // Droits d'accès pour l'utilisateur courant
            'can' => [
                'update' => $user ? $user->can('update', $this->resource) : false,
                'publish' => $user ? $user->can('publish', $this->resource) : false,
                'delete' => $user ? $user->can('delete', $this->resource) : false,
                'view' => $user ? $user->can('view', $this->resource) : false,
            ],
        ];
    }
}
