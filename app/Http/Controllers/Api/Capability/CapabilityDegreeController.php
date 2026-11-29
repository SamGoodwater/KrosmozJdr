<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Capability;

use App\Http\Controllers\Controller;
use App\Http\Requests\Capability\SyncCapabilityDegreesRequest;
use App\Models\Entity\Capability;
use App\Services\Capability\CapabilityDegreeService;
use App\Services\Capability\CapabilityDegreesSerializer;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

/**
 * API paliers d’une capacité (lecture + synchronisation complète).
 */
class CapabilityDegreeController extends Controller
{
    public function __construct(
        private readonly CapabilityDegreeService $service,
        private readonly CapabilityDegreesSerializer $serializer
    ) {}

    public function index(Capability $capability): JsonResponse
    {
        $this->authorize('view', $capability);

        return response()->json([
            'data' => $this->serializer->serialize($capability, request()->user()),
        ]);
    }

    /**
     * Remplace toute la liste des paliers.
     */
    public function sync(SyncCapabilityDegreesRequest $request, Capability $capability): JsonResponse
    {
        $this->authorize('update', $capability);

        try {
            $fresh = $this->service->syncAll($capability, $request->validated('degrees') ?? []);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'data' => $this->serializer->serialize($fresh, $request->user()),
        ]);
    }
}
