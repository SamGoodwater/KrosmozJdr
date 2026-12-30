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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
            return response()->json(['shares' => [], 'can_share' => false, 'can_grant_edit' => false]);
        }

        $viewer = $request->user();
        $shares = EntityUserShare::query()
            ->where('shareable_type', $model->getMorphClass())
            ->where('shareable_id', $model->getKey())
            ->with('user:id,name')
            ->get()
            ->map(fn (EntityUserShare $share) => [
                'user_id' => $share->user_id,
                'name' => $share->user?->name,
                'can_edit' => $share->can_edit,
                'can_share' => $share->can_share,
                'is_self' => (int) $share->user_id === (int) $viewer?->id,
            ]);

        return response()->json([
            'shares' => $shares,
            'can_share' => $this->library->userCanShare($viewer, $model),
            'can_grant_edit' => $this->library->userCanGrantEdit($viewer, $model),
        ]);
    }

    /**
     * Donne la lecture, plus l’écriture et le partage s’ils sont cochés.
     *
     * @example
     * POST /api/entities/spells/12/share { "user_id": 4, "can_edit": true, "can_share": false }
     */
    public function share(Request $request, string $entityType, int $id): JsonResponse
    {
        $model = $this->resolveLibraryModel($entityType, $id);
        abort_unless($this->library->userCanShare($request->user(), $model), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'can_edit' => ['sometimes', 'boolean'],
            'can_share' => ['sometimes', 'boolean'],
        ]);

        abort_if((int) $validated['user_id'] === (int) $request->user()->id, 422, 'Tu ne peux pas te partager ta propre fiche.');

        abort_if((int) $validated['user_id'] === $this->library->ownerId($model), 422, 'Cette personne possède déjà la fiche.');

        $share = $this->shareQuery($model, (int) $validated['user_id'])->first() ?? new EntityUserShare([
            'shareable_type' => $model->getMorphClass(),
            'shareable_id' => $model->getKey(),
            'user_id' => (int) $validated['user_id'],
        ]);
        $canEdit = (bool) ($validated['can_edit'] ?? $share->can_edit ?? false);
        abort_if(
            $canEdit !== (bool) $share->can_edit && ! $this->library->userCanGrantEdit($request->user(), $model),
            403,
            'Il faut avoir l’écriture sur cette fiche pour la donner ou la retirer.',
        );

        $share->fill([
            'can_edit' => $canEdit,
            'can_share' => (bool) ($validated['can_share'] ?? $share->can_share ?? false),
            'granted_by' => $request->user()->id,
        ])->save();

        return $this->shares($request, $entityType, $id);
    }

    /**
     * Retire un partage. Chacun peut toujours retirer le sien.
     */
    public function unshare(Request $request, string $entityType, int $id, int $userId): JsonResponse
    {
        $model = $this->resolveLibraryModel($entityType, $id);
        $share = $this->shareQuery($model, $userId)->first();

        if ($userId === (int) $request->user()->id) {
            abort_if($share === null, 404);
            $share->delete();

            return response()->json(['shares' => [], 'can_share' => false, 'can_grant_edit' => false, 'left' => true]);
        }

        abort_unless($this->library->userCanShare($request->user(), $model), 403);
        abort_if(
            $share?->can_edit === true && ! $this->library->userCanGrantEdit($request->user(), $model),
            403,
            'Il faut avoir l’écriture sur cette fiche pour la donner ou la retirer.',
        );
        $share?->delete();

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

    /**
     * @return Builder<EntityUserShare>
     */
    private function shareQuery(Model $model, int $userId): Builder
    {
        return EntityUserShare::query()
            ->where('shareable_type', $model->getMorphClass())
            ->where('shareable_id', $model->getKey())
            ->where('user_id', $userId);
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
