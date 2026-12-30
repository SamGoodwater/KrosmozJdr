<?php

namespace App\Http\Resources\Entity;

use App\Services\Capability\CapabilityDegreesSerializer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource API/Frontend pour l'entité Capability.
 */
class CapabilityResource extends JsonResource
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
            'effect' => $this->effect,
            'level' => $this->level,
            'pa' => $this->pa,
            'pa_from_wakfu_reserve' => (bool) ($this->pa_from_wakfu_reserve ?? true),
            'po' => $this->po,
            'po_editable' => $this->po_editable,
            'time_before_use_again' => $this->time_before_use_again,
            'casting_time' => $this->casting_time,
            'duration' => $this->duration,
            'element' => $this->element,
            'is_magic' => $this->is_magic,
            'ritual_available' => $this->ritual_available,
            'is_passive' => (bool) ($this->is_passive ?? false),
            'powerful' => $this->powerful,
            'state' => $this->state,
            'read_level' => (int) ($this->read_level ?? 0),
            'write_level' => (int) ($this->write_level ?? 0),
            'is_public' => (bool) ($this->is_public ?? true),
            'image' => $this->image,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'deleted_at' => $this->deleted_at?->toISOString(),

            // Relations
            'createdBy' => $this->whenLoaded('createdBy'),
            'specializations' => $this->whenLoaded('specializations'),
            'creatures' => $this->whenLoaded('creatures'),
            'conditions' => $this->whenLoaded('conditions', fn () => ConditionResource::collection($this->conditions)->resolve($request)),
            'capability_degrees' => $this->when(
                $this->relationLoaded('degrees'),
                fn () => app(CapabilityDegreesSerializer::class)->serialize($this->resource, $user)
            ),

            // Pivot (ex. capability_specialization.level = palier 1/3/6/…)
            'pivot' => $this->when($this->pivot !== null, function () {
                $pivot = $this->pivot;

                return [
                    'level' => isset($pivot->level) ? (int) $pivot->level : null,
                ];
            }),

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
