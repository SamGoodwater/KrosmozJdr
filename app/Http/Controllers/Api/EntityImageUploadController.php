<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Services\Media\EntityImageMediaService;
use App\Support\EntityModelRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\HasMedia;

/**
 * Upload d’image principale pour une entité (Spatie Media Library).
 *
 * Monstres / PNJ : média attaché à la {@see Creature} liée (colonne `image`).
 * Autres entités HasMedia : collection `images`, sync colonne `image`.
 *
 * Uniquement le champ formulaire `image` : un appel depuis `image_full_male`
 * (classes) écraserait l’image principale.
 *
 * Réponse attendue par le front : { success: true, url: "..." }
 */
class EntityImageUploadController extends Controller
{
    public function __construct(
        private EntityImageMediaService $entityImageMediaService,
    ) {}

    public function upload(Request $request, string $entityType, int $id): JsonResponse
    {
        $entity = EntityModelRegistry::resolveModel($entityType, $id);
        if (! $entity instanceof Model) {
            return response()->json([
                'success' => false,
                'message' => "Type d'entité non pris en charge.",
            ], 404);
        }

        $this->authorize('update', $entity);

        if ($entity instanceof Monster || $entity instanceof Npc) {
            $entity->loadMissing('creature');
        }

        $mediaTarget = $this->resolveMediaTarget($entity);
        if (! $mediaTarget instanceof HasMedia) {
            return response()->json([
                'success' => false,
                'message' => 'Cette entité ne prend pas en charge l’upload d’image.',
            ], 422);
        }

        // Collection Spatie `images` en singleFile : un attach réussi remplace l’ancien.
        // Ne pas clear avant validation, sinon un SVG / fichier invalide efface l’image.
        $media = $this->entityImageMediaService->attachFromRequest(
            $mediaTarget,
            $request,
            'file',
            'images',
            'image',
        );

        return response()->json(array_merge(
            ['success' => true],
            $this->entityImageMediaService->mediaPayload($media),
        ));
    }

    /**
     * Cible media : créature pour coquilles monstre/PNJ, sinon l’entité elle-même.
     */
    private function resolveMediaTarget(Model $entity): ?HasMedia
    {
        if ($entity instanceof Monster || $entity instanceof Npc) {
            $creature = $entity->creature;
            if ($creature instanceof HasMedia) {
                return $creature;
            }

            return null;
        }

        return $entity instanceof HasMedia ? $entity : null;
    }
}
