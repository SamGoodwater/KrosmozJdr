<?php

namespace App\Http\Resources\Entity;

use App\Models\Entity\Npc;
use App\Models\Entity\Spell;
use App\Services\Effect\SpellNestedPreviewSerializer;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerApplier;
use App\Support\Npc\Career\NpcCareerNames;
use App\Support\Npc\Career\NpcCareerResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource API/Frontend pour l'entité Npc.
 */
class NpcResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'creature_id' => $this->creature_id,
            'story' => $this->story,
            'historical' => $this->historical,
            'age' => $this->age,
            'size' => $this->size,
            'npc_role' => $this->npc_role,
            'breed_id' => $this->breed_id,
            'specialization_id' => $this->specialization_id,
            'career' => $this->career,
            'specialization_style' => $this->resource instanceof Npc ? $this->resource->careerStyle() : null,
            'career_sheet' => $this->careerSheet(),
            'state' => $this->state,
            'read_level' => $this->read_level,
            'write_level' => $this->write_level,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),

            'creature' => $this->whenLoaded('creature', function () {
                $creature = $this->creature;
                // Lecture : grimoire classe (npc_spell) exposé sur creature.spells pour les vues existantes.
                if ($this->relationLoaded('spells') && $creature) {
                    $creature->setRelation('spells', $this->spells);
                }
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
            'spells' => $this->whenLoaded(
                'spells',
                fn () => SpellResource::collection($this->spells)->resolve($request)
            ),
            'official_id' => $this->official_id,
            'auto_update' => (bool) ($this->auto_update ?? false),
            'breed' => $this->whenLoaded(
                'breed',
                fn () => (new BreedResource($this->breed))->resolve($request)
            ),
            'specialization' => $this->whenLoaded(
                'specialization',
                fn () => (new SpecializationResource($this->specialization))->resolve($request)
            ),
            'panoplies' => $this->whenLoaded('panoplies'),
            'scenarios' => $this->whenLoaded('scenarios'),
            'campaigns' => $this->whenLoaded('campaigns'),
            'shop' => $this->whenLoaded('shop'),
            'languages' => $this->whenLoaded('languages', fn () => LanguageResource::collection($this->languages)->resolve($request)),

            'can' => [
                'update' => $user ? $user->can('update', $this->resource) : false,
                'publish' => $user ? $user->can('publish', $this->resource) : false,
                'delete' => $user ? $user->can('delete', $this->resource) : false,
                'view' => $user ? $user->can('view', $this->resource) : false,
            ],
        ];
    }

    /**
     * Fiche calculée (frise complète + tranche du niveau actuel).
     *
     * @return array<string, mixed>|null
     */
    private function careerSheet(): ?array
    {
        if (! $this->resource instanceof Npc || ! is_array($this->career)) {
            return null;
        }

        $resolver = app(NpcCareerResolver::class);
        $presented = app(NpcCareerNames::class)->apply($resolver->present(
            NpcCareer::fromArray($this->career),
            app(NpcCareerApplier::class)->context($this->resource),
        ));
        $level = (int) ($this->creature?->level ?? 1);

        return [
            'presented' => $presented,
            'active' => $resolver->active($presented, $level > 0 ? $level : 1),
        ];
    }
}
