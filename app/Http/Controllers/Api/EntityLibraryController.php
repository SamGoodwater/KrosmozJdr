<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EntityUserShare;
use App\Models\User;
use App\Services\Entity\EntityLibraryAccessService;
use App\Services\Entity\EntityLibraryCopyService;
use App\Support\Entity\LibraryEntityRegistry;
use App\Support\EntityModelRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Grimoire : résumé, copie, partage, publication publique.
 */
class EntityLibraryController extends Controller
{
    public function __construct(
        private readonly EntityLibraryAccessService $library,
        private readonly EntityLibraryCopyService $copyService,
    ) {}

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'counts' => $this->library->libraryCountsFor($user),
        ]);
    }

    /**
     * Copie une fiche accessible (publique ou grimoire) vers le grimoire du MJ.
     *
     * @example
     * POST /api/entities/spells/12/copy-to-library
     */
    public function copy(Request $request, string $entityType, int $id): JsonResponse
    {
        $model = $this->resolveLibraryModel($entityType, $id);
        $this->authorize('view', $model);
        $this->authorize('create', $model::class);

        $copy = $this->copyService->copyToLibrary($model, $request->user());
        $type = LibraryEntityRegistry::normalize($entityType);

        return response()->json([
            'id' => $copy->getKey(),
            'entity_type' => $type,
            'is_public' => false,
        ]);
    }

    public function shares(Request $request, string $entityType, int $id): JsonResponse
    {
        $model = $this->resolveLibraryModel($entityType, $id);
        $this->authorize('view', $model);

        if (! $this->library->isPrivate($model)) {
            return response()->json(['shares' => []]);
        }

        $shares = EntityUserShare::query()
            ->where('shareable_type', $model->getMorphClass())
            ->where('shareable_id', $model->getKey())
            ->with('user:id,name')
            ->get()
            ->map(fn (EntityUserShare $share) => [
                'user_id' => $share->user_id,
                'name' => $share->user?->name,
                'permission' => $share->permission,
            ]);

        return response()->json([
            'shares' => $shares,
            'can_share' => $this->library->userCanShare($request->user(), $model),
        ]);
    }

    public function share(Request $request, string $entityType, int $id): JsonResponse
    {
        $model = $this->resolveLibraryModel($entityType, $id);
        abort_unless($this->library->userCanShare($request->user(), $model), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'permission' => ['required', 'string', Rule::in([EntityUserShare::PERMISSION_READ, EntityUserShare::PERMISSION_EDIT])],
        ]);

        abort_if((int) $validated['user_id'] === (int) $request->user()->id, 422, 'Tu ne peux pas te partager ta propre fiche.');

        EntityUserShare::query()->updateOrCreate(
            [
                'shareable_type' => $model->getMorphClass(),
                'shareable_id' => $model->getKey(),
                'user_id' => (int) $validated['user_id'],
            ],
            [
                'permission' => $validated['permission'],
                'granted_by' => $request->user()->id,
            ],
        );

        return $this->shares($request, $entityType, $id);
    }

    public function unshare(Request $request, string $entityType, int $id, int $userId): JsonResponse
    {
        $model = $this->resolveLibraryModel($entityType, $id);
        abort_unless($this->library->userCanShare($request->user(), $model), 403);

        EntityUserShare::query()
            ->where('shareable_type', $model->getMorphClass())
            ->where('shareable_id', $model->getKey())
            ->where('user_id', $userId)
            ->delete();

        return $this->shares($request, $entityType, $id);
    }

    public function publish(Request $request, string $entityType, int $id): JsonResponse
    {
        $request->merge(['is_public' => true]);

        return $this->setVisibility($request, $entityType, $id);
    }

    public function setVisibility(Request $request, string $entityType, int $id): JsonResponse
    {
        $model = $this->resolveLibraryModel($entityType, $id);
        abort_unless($request->user()?->isAdmin() === true, 403);

        $validated = $request->validate([
            'is_public' => ['required', 'boolean'],
        ]);

        $makePublic = (bool) $validated['is_public'];
        if ($makePublic) {
            $this->library->assertCanPublishToPublic($model);
        } else {
            $this->library->assertCanMoveToLibrary($model);
            $this->library->assignLibraryOwnerIfMissing($model, $request->user());
        }

        $model->forceFill(['is_public' => $makePublic])->save();

        return response()->json(['ok' => true, 'is_public' => $makePublic]);
    }

    public function searchUsers(Request $request): JsonResponse
    {
        $q = trim((string) $request->get('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['users' => []]);
        }

        $users = User::query()
            ->where('name', 'like', '%'.addcslashes($q, '%_\\').'%')
            ->orderBy('name')
            ->limit(12)
            ->get(['id', 'name']);

        return response()->json(['users' => $users]);
    }

    private function resolveLibraryModel(string $entityType, int $id): Model
    {
        $normalized = LibraryEntityRegistry::normalize($entityType);
        abort_unless(LibraryEntityRegistry::supports($normalized), 404);
        $model = EntityModelRegistry::resolveModel($normalized, $id);
        abort_if($model === null, 404);

        return $model;
    }
}
