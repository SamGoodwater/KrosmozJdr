<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Entity;

use App\Http\Controllers\Controller;
use App\Http\Requests\Entity\StoreMorphDegreeRequest;
use App\Http\Requests\Spell\SyncSpellDegreesBulkRequest;
use App\Http\Requests\Spell\UpdateSpellDegreeRequest;
use App\Models\Entity\Condition;
use App\Models\SpellDegree;
use App\Services\Spell\SpellDegreeService;
use App\Services\Spell\SpellDegreesSerializer;
use Illuminate\Http\JsonResponse;

/**
 * API degrés d’effet rattachés à un état (même moteur que les sorts).
 */
class ConditionDegreeController extends Controller
{
    public function __construct(
        private readonly SpellDegreeService $service,
        private readonly SpellDegreesSerializer $serializer,
    ) {}

    public function index(Condition $condition): JsonResponse
    {
        $this->authorize('view', $condition);

        return response()->json([
            'data' => $this->serializer->serializeMorphOwner($condition),
        ]);
    }

    public function store(StoreMorphDegreeRequest $request, Condition $condition): JsonResponse
    {
        $this->authorize('update', $condition);
        $data = $request->validated();
        $effects = $data['effects'] ?? null;
        unset($data['effects']);

        $degree = $this->service->createDegreeForMorphOwner($condition, $data);
        if (is_array($effects)) {
            $degree = $this->service->syncEffects($degree, $effects);
        }

        return response()->json([
            'data' => $this->serializer->serializeMorphOwner($condition->fresh()),
            'degree_id' => $degree->id,
        ], 201);
    }

    public function syncBulk(SyncSpellDegreesBulkRequest $request, Condition $condition): JsonResponse
    {
        $this->authorize('update', $condition);
        $this->service->syncDegreesBulkForOwner($condition, $request->validated('degrees') ?? []);

        return response()->json([
            'data' => $this->serializer->serializeMorphOwner($condition->fresh()),
        ]);
    }

    public function update(UpdateSpellDegreeRequest $request, Condition $condition, SpellDegree $degree): JsonResponse
    {
        $this->authorize('update', $condition);
        $this->assertDegreeBelongsToCondition($condition, $degree);

        $data = $request->validated();
        $effects = $data['effects'] ?? null;
        unset($data['effects']);

        $degree = $this->service->updateDegree($degree, $data);
        if (is_array($effects)) {
            $degree = $this->service->syncEffects($degree, $effects);
        }

        return response()->json([
            'data' => $this->serializer->serializeMorphOwner($condition->fresh()),
            'degree_id' => $degree->id,
        ]);
    }

    public function destroy(Condition $condition, SpellDegree $degree): JsonResponse
    {
        $this->authorize('update', $condition);
        $this->assertDegreeBelongsToCondition($condition, $degree);
        $this->service->deleteDegree($degree);

        return response()->json([
            'data' => $this->serializer->serializeMorphOwner($condition->fresh()),
        ]);
    }

    private function assertDegreeBelongsToCondition(Condition $condition, SpellDegree $degree): void
    {
        abort_unless(
            $degree->degreeable_type === Condition::class
            && (int) $degree->degreeable_id === (int) $condition->id,
            404,
        );
    }
}
