<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Entity\OrphanPrivateSheetService;
use App\Support\Entity\LibraryEntityRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Fiches privées sans propriétaire : mise à la corbeille ou attribution par un admin.
 */
class OrphanPrivateSheetController extends Controller
{
    public function __construct(
        private readonly OrphanPrivateSheetService $orphans,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/orphan-sheets/Index', [
            'sheets' => $this->orphans->rows(),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.entity_type' => ['required', 'string', Rule::in(LibraryEntityRegistry::typeKeys())],
            'items.*.id' => ['required', 'integer', 'min:1'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $count = $this->orphans->trash(array_values($validated['items']), $actor);

        return back()->with('success', $count.' fiche(s) mise(s) à la corbeille.');
    }

    public function assign(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entity_type' => ['required', 'string', Rule::in(LibraryEntityRegistry::typeKeys())],
            'id' => ['required', 'integer', 'min:1'],
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
        ]);

        $model = $this->orphans->find($validated['entity_type'], (int) $validated['id']);
        abort_if($model === null, 404, 'Cette fiche a déjà un propriétaire ou n’existe plus.');

        $owner = User::query()->findOrFail($validated['user_id']);
        $this->orphans->assign($model, $owner);

        return back()->with('success', 'Fiche attribuée à '.$owner->name.'.');
    }
}
