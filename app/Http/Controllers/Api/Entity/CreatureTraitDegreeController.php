<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Entity;

use App\Http\Controllers\Controller;
use App\Http\Requests\Entity\StoreMorphDegreeRequest;
use App\Http\Requests\Spell\SyncSpellDegreesBulkRequest;
use App\Http\Requests\Spell\UpdateSpellDegreeRequest;
use App\Models\Entity\CreatureTrait;
use App\Models\SpellDegree;
use App\Services\Spell\SpellDegreeService;
use App\Services\Spell\SpellDegreesSerializer;
use Illuminate\Http\JsonResponse;

/**
 * API degrés d’effet rattachés à un trait (même moteur que les sorts).
 */
class CreatureTraitDegreeController extends Controller
{
    public function __construct(
        private readonly SpellDegreeService $service,
        private readonly SpellDegreesSerializer $serializer,
    ) {}

    public function index(CreatureTrait $creatureTrait): JsonResponse
    {
        $this->authorize('view', $creatureTrait);

        return response()->json([
            'data' => $this->serializer->serializeMorphOwner($creatureTrait),
        ]);
    }

    public function store(StoreMorphDegreeRequest $request, CreatureTrait $creatureTrait): JsonResponse
    {
        $this->authorize('update', $creatureTrait);
        $data = $request->validated();
        $effects = $data['effects'] ?? null;
        unset($data['effects']);

        $degree = $this->service->createDegreeForMorphOwner($creatureTrait, $data);
        if (is_array($effects)) {
            $degree = $this->service->syncEffects($degree, $effects);
        }

        return response()->json([
            'data' => $this->serializer->serializeMorphOwner($creatureTrait->fresh()),
            'degree_id' => $degree->id,
        ], 201);
    }

    public function syncBulk(SyncSpellDegreesBulkRequest $request, CreatureTrait $creatureTrait): JsonResponse
    {
        $this->authorize('update', $creatureTrait);
        $this->service->syncDegreesBulkForOwner($creatureTrait, $request->validated('degrees') ?? []);

        return response()->json([
            'data' => $this->serializer->serializeMorphOwner($creatureTrait->fresh()),
        ]);
    }

    public function update(UpdateSpellDegreeRequest $request, CreatureTrait $creatureTrait, SpellDegree $degree): JsonResponse
    {
        $this->authorize('update', $creatureTrait);
        $this->assertDegreeBelongsToTrait($creatureTrait, $degree);

        $data = $request->validated();
        $effects = $data['effects'] ?? null;
        unset($data['effects']);

        $degree = $this->service->updateDegree($degree, $data);
        if (is_array($effects)) {
            $degree = $this->service->syncEffects($degree, $effects);
        }

        return response()->json([
            'data' => $this->serializer->serializeMorphOwner($creatureTrait->fresh()),
            'degree_id' => $degree->id,
        ]);
    }

    public function destroy(CreatureTrait $creatureTrait, SpellDegree $degree): JsonResponse
    {
        $this->authorize('update', $creatureTrait);
        $this->assertDegreeBelongsToTrait($creatureTrait, $degree);
        $this->service->deleteDegree($degree);

        return response()->json([
            'data' => $this->serializer->serializeMorphOwner($creatureTrait->fresh()),
        ]);
    }

    private function assertDegreeBelongsToTrait(CreatureTrait $creatureTrait, SpellDegree $degree): void
    {
        abort_unless(
            $degree->degreeable_type === CreatureTrait::class
            && (int) $degree->degreeable_id === (int) $creatureTrait->id,
            404,
        );
    }
}
