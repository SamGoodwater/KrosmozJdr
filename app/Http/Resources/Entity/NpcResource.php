<?php

namespace App\Http\Resources\Entity;

use App\Models\Entity\Npc;
use App\Models\Entity\Spell;
use App\Services\Effect\SpellNestedPreviewSerializer;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerSheet;
use App\Support\Npc\NpcGrimoirePresenter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Attributes\PreserveKeys;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource API/Frontend pour l'entité Npc.
 *
 * Les clés numériques de `career.levels` doivent rester les numéros de niveau :
 * sans PreserveKeys, JsonResource les réindexe en liste.
 */
#[PreserveKeys]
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
            'temperament' => $this->temperament,
            'age' => $this->age,
            'size' => $this->size,
            'weight' => $this->weight,
            'stat_overrides' => $this->stat_overrides,
            'npc_role' => $this->npc_role,
            'breed_id' => $this->breed_id,
            'specialization_id' => $this->specialization_id,
            'career' => $user?->can('update', $this->resource) && is_array($this->career)
                ? NpcCareer::fromArray($this->career)->toArray()
                : null,
            'specialization_style' => $this->resource instanceof Npc ? $this->resource->careerStyle() : null,
            'career_sheet' => $this->careerSheet($request),
            'grimoire' => $this->when(
                $request->routeIs('entities.npcs.show') && $this->resource instanceof Npc,
                fn () => app(NpcGrimoirePresenter::class)->forNpc($this->resource, $request),
            ),
            'state' => $this->state,
            'read_level' => $this->read_level,
            'write_level' => $this->write_level,
            'is_public' => (bool) ($this->is_public ?? true),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),

            'creature' => $this->whenLoaded('creature', function () use ($request) {
                $creature = $this->creature;
                // Lecture : grimoire classe (npc_spell) exposé sur creature.spells pour les vues existantes.
                if ($this->relationLoaded('spells') && $creature) {
                    $creature->setRelation('spells', $this->spells);
                }
                if ($creature?->relationLoaded('spells') && ! $request->routeIs('entities.npcs.edit')) {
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
    private function careerSheet(Request $request): ?array
    {
        if (! $this->resource instanceof Npc) {
            return null;
        }

        $user = $request->user();

        return app(NpcCareerSheet::class)->forNpc(
            $this->resource,
            $user,
            $user?->can('update', $this->resource) === true,
        );
    }
}
