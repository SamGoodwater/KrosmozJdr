<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Entity;

use App\Http\Controllers\Controller;
use App\Http\Requests\Spell\SyncSpellDegreesBulkRequest;
use App\Http\Requests\Spell\UpdateSpellDegreeRequest;
use App\Models\Entity\Consumable;
use App\Models\SpellDegree;
use App\Services\Spell\SpellDegreeService;
use App\Services\Spell\SpellDegreesSerializer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API degrés d’effet rattachés à un consommable (même moteur que équipements / sorts).
 */
class ConsumableDegreeController extends Controller
{
    public function __construct(
        private readonly SpellDegreeService $service,
        private readonly SpellDegreesSerializer $serializer,
    ) {}

    public function index(Consumable $consumable): JsonResponse
    {
        $this->authorize('view', $consumable);

        return response()->json([
            'data' => $this->serializer->serializeConsumable($consumable),
        ]);
    }

    public function store(Request $request, Consumable $consumable): JsonResponse
    {
        $this->authorize('update', $consumable);
        $data = $request->validate([
            'required_level' => ['nullable', 'integer', 'min:0', 'max:255'],
            'pa' => ['nullable', 'string', 'max:64'],
            'area' => ['nullable', 'string', 'max:64'],
            'duration' => ['nullable', 'string', 'max:255'],
            'casting_time' => ['nullable', 'string', 'max:255'],
            'exclude_allies' => ['nullable', 'boolean'],
            'exclude_enemies' => ['nullable', 'boolean'],
            'pa_from_wakfu_reserve' => ['nullable', 'boolean'],
            'effects' => ['nullable', 'array'],
        ]);
        $effects = $data['effects'] ?? null;
        unset($data['effects']);

        $degree = $this->service->createDegreeForConsumable($consumable, $data);
        if (is_array($effects)) {
            $degree = $this->service->syncEffects($degree, $effects);
        }

        return response()->json([
            'data' => $this->serializer->serializeConsumable($consumable->fresh()),
            'degree_id' => $degree->id,
        ], 201);
    }

    public function syncBulk(SyncSpellDegreesBulkRequest $request, Consumable $consumable): JsonResponse
    {
        $this->authorize('update', $consumable);
        $this->service->syncDegreesBulkForOwner($consumable, $request->validated('degrees') ?? []);

        return response()->json([
            'data' => $this->serializer->serializeConsumable($consumable->fresh()),
        ]);
    }

    public function update(UpdateSpellDegreeRequest $request, Consumable $consumable, SpellDegree $degree): JsonResponse
    {
        $this->authorize('update', $consumable);
        $this->assertDegreeBelongsToConsumable($consumable, $degree);

        $data = $request->validated();
        $effects = $data['effects'] ?? null;
        unset($data['effects']);

        $degree = $this->service->updateDegree($degree, $data);
        if (is_array($effects)) {
            $degree = $this->service->syncEffects($degree, $effects);
        }

        return response()->json([
            'data' => $this->serializer->serializeConsumable($consumable->fresh()),
            'degree_id' => $degree->id,
        ]);
    }

    public function destroy(Consumable $consumable, SpellDegree $degree): JsonResponse
    {
        $this->authorize('update', $consumable);
        $this->assertDegreeBelongsToConsumable($consumable, $degree);
        $this->service->deleteDegree($degree);

        return response()->json([
            'data' => $this->serializer->serializeConsumable($consumable->fresh()),
        ]);
    }

    private function assertDegreeBelongsToConsumable(Consumable $consumable, SpellDegree $degree): void
    {
        abort_unless(
            $degree->degreeable_type === Consumable::class
            && (int) $degree->degreeable_id === (int) $consumable->id,
            404,
        );
    }
}
