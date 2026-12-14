<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Entity;

use App\Http\Controllers\Controller;
use App\Http\Requests\Spell\SyncSpellDegreesBulkRequest;
use App\Http\Requests\Spell\UpdateSpellDegreeRequest;
use App\Models\Entity\Item;
use App\Models\SpellDegree;
use App\Services\Spell\SpellDegreeService;
use App\Services\Spell\SpellDegreesSerializer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API degrés d’effet rattachés à un équipement (même moteur que les sorts).
 */
class ItemDegreeController extends Controller
{
    public function __construct(
        private readonly SpellDegreeService $service,
        private readonly SpellDegreesSerializer $serializer,
    ) {}

    public function index(Item $item): JsonResponse
    {
        $this->authorize('view', $item);

        return response()->json([
            'data' => $this->serializer->serializeItem($item),
        ]);
    }

    public function store(Request $request, Item $item): JsonResponse
    {
        $this->authorize('update', $item);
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

        $degree = $this->service->createDegreeForItem($item, $data);
        if (is_array($effects)) {
            $degree = $this->service->syncEffects($degree, $effects);
        }

        return response()->json([
            'data' => $this->serializer->serializeItem($item->fresh()),
            'degree_id' => $degree->id,
        ], 201);
    }

    public function syncBulk(SyncSpellDegreesBulkRequest $request, Item $item): JsonResponse
    {
        $this->authorize('update', $item);
        $this->service->syncDegreesBulkForOwner($item, $request->validated('degrees') ?? []);

        return response()->json([
            'data' => $this->serializer->serializeItem($item->fresh()),
        ]);
    }

    public function update(UpdateSpellDegreeRequest $request, Item $item, SpellDegree $degree): JsonResponse
    {
        $this->authorize('update', $item);
        $this->assertDegreeBelongsToItem($item, $degree);

        $data = $request->validated();
        $effects = $data['effects'] ?? null;
        unset($data['effects']);

        $degree = $this->service->updateDegree($degree, $data);
        if (is_array($effects)) {
            $degree = $this->service->syncEffects($degree, $effects);
        }

        return response()->json([
            'data' => $this->serializer->serializeItem($item->fresh()),
            'degree_id' => $degree->id,
        ]);
    }

    public function destroy(Item $item, SpellDegree $degree): JsonResponse
    {
        $this->authorize('update', $item);
        $this->assertDegreeBelongsToItem($item, $degree);
        $this->service->deleteDegree($degree);

        return response()->json([
            'data' => $this->serializer->serializeItem($item->fresh()),
        ]);
    }

    private function assertDegreeBelongsToItem(Item $item, SpellDegree $degree): void
    {
        abort_unless(
            $degree->degreeable_type === Item::class
            && (int) $degree->degreeable_id === (int) $item->id,
            404,
        );
    }
}
