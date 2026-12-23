<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Entity\Breed;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Models\Entity\Specialization;
use App\Models\Type\MonsterRace;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Listes du mode Modifier de la fiche Full PNJ / monstre.
 *
 * @example GET /api/entities/creature-sheet-edit-options?kind=npc
 */
class CreatureSheetEditOptionsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $kind = (string) $request->query('kind', '');
        $viewer = $request->user();

        if ($kind === 'npc') {
            $this->authorize('viewAny', Npc::class);

            return response()->json([
                'breeds' => Breed::query()
                    ->visibleToUser($viewer)
                    ->orderBy('name')
                    ->get(['id', 'name']),
                'specializations' => Specialization::query()
                    ->visibleToUser($viewer)
                    ->orderBy('name')
                    ->get(['id', 'name']),
                'owners' => $this->owners($viewer),
            ]);
        }

        if ($kind === 'monster') {
            $this->authorize('viewAny', Monster::class);

            return response()->json([
                'monster_races' => MonsterRace::query()
                    ->orderBy('name')
                    ->get(['id', 'name']),
                'owners' => $this->owners($viewer),
            ]);
        }

        return response()->json([
            'message' => 'Type de fiche inconnu.',
        ], 422);
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function owners(?User $viewer): array
    {
        if ($viewer?->isAdmin() !== true) {
            return [];
        }

        return User::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => [
                'id' => (int) $user->id,
                'name' => (string) $user->name,
            ])
            ->values()
            ->all();
    }
}
