<?php

namespace App\Http\Resources\Entity;

use App\Models\Entity\Spell;
use App\Services\Effect\SpellNestedPreviewSerializer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource API/Frontend pour l'entité Monster.
 */
class MonsterResource extends JsonResource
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
            'creature_id' => $this->creature_id,
            'official_id' => $this->official_id,
            'dofusdb_id' => $this->dofusdb_id,
            'dofusdb_link_id' => $this->dofusdbLinkId(),
            'dofus_version' => $this->dofus_version,
            'auto_update' => $this->auto_update,
            'size' => $this->size,
            'monster_race_id' => $this->monster_race_id,
            'is_boss' => $this->is_boss,
            'boss_pa' => $this->boss_pa,
            'life_formula' => $this->life_formula,
            'state' => $this->state,
            'read_level' => $this->read_level,
            'write_level' => $this->write_level,
            'is_public' => (bool) ($this->is_public ?? true),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),

            // Relations
            'creature' => $this->whenLoaded('creature', function () {
                $creature = $this->creature;
                if ($creature?->relationLoaded('spells')) {
                    $serializer = app(SpellNestedPreviewSerializer::class);
                    foreach ($creature->spells as $spell) {
                        if ($spell instanceof Spell) {
                            $serializer->decorate($spell);
                        }
                    }
                }

                return $creature;
            }),
            'monsterRace' => $this->whenLoaded('monsterRace'),
            'scenarios' => $this->whenLoaded('scenarios'),
            'campaigns' => $this->whenLoaded('campaigns'),
            'spellInvocations' => $this->whenLoaded('spellInvocations'),
            'languages' => $this->whenLoaded('languages', fn () => LanguageResource::collection($this->languages)->resolve($request)),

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
