<?php

namespace App\Http\Controllers\Type;

use App\Http\Controllers\Controller;
use App\Models\Type\ItemType;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Page d'administration des types d'équipements (ItemType).
 *
 * L’index redirige vers le registre commun `/admin/content/types/equipment`.
 */
class ItemTypeController extends Controller
{
    public function index(): RedirectResponse
    {
        $this->authorize('viewAny', ItemType::class);

        return redirect()->route('admin.content.types.show', ['kind' => 'equipment']);
    }

    /**
     * Création rapide depuis l’édition d’équipement (admin+).
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', ItemType::class);

        $user = $request->user();
        abort_unless($user instanceof User && $user->role >= User::ROLE_ADMIN, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $type = ItemType::query()->create([
            'name' => trim($data['name']),
            'state' => ItemType::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_ADMIN,
            'created_by' => $user->id,
            'show_in_catalog' => true,
            'allow_scrap' => false,
        ]);

        return response()->json([
            'id' => $type->id,
            'name' => $type->name,
        ], 201);
    }
}
