<?php

declare(strict_types=1);

namespace App\Http\Controllers\Entity;

use App\Http\Controllers\Concerns\RedirectsAfterEntityCreate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Entity\StoreLanguageRequest;
use App\Http\Requests\Entity\UpdateLanguageRequest;
use App\Http\Resources\Entity\LanguageResource;
use App\Models\Entity\Language;
use App\Models\User;
use App\Services\Entity\EntityDeletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Fiche langue : lecture publique, écriture admin et super admin.
 *
 * @example route('entities.languages.show', $language)
 */
class LanguageController extends Controller
{
    use RedirectsAfterEntityCreate;

    public function index(): RedirectResponse
    {
        return redirect()->route('pages.show', ['page' => 'bibliotheque-language']);
    }

    public function show(Language $language): Response
    {
        $this->authorize('view', $language);

        return Inertia::render('Pages/entity/language/Show', [
            'language' => new LanguageResource($language),
        ]);
    }

    public function store(StoreLanguageRequest $request): RedirectResponse|JsonResponse
    {
        $language = Language::query()->create($request->validated());

        if ($request->header('X-Inertia')) {
            return $this->redirectAfterEntityStore(
                $request,
                $language,
                'entities.languages.edit',
                'entities.languages.index',
                'Langue créée.',
                'edit',
            );
        }

        return response()->json(['id' => $language->id], 201);
    }

    public function edit(Language $language): Response
    {
        $this->authorize('update', $language);

        return Inertia::render('Pages/entity/language/Edit', [
            'language' => new LanguageResource($language),
        ]);
    }

    public function update(UpdateLanguageRequest $request, Language $language): RedirectResponse|JsonResponse
    {
        $language->update($request->validated());

        if ($request->header('X-Inertia')) {
            return redirect()
                ->route('entities.languages.edit', $language)
                ->with('success', 'Langue enregistrée.');
        }

        return response()->json(new LanguageResource($language));
    }

    public function delete(Language $language, EntityDeletionService $deletionService): RedirectResponse|JsonResponse
    {
        $actor = request()->user();
        abort_unless($actor instanceof User, 401);

        $deletionService->softDelete($language, $actor);

        if (request()->header('X-Inertia')) {
            return redirect()
                ->route('pages.show', ['page' => 'bibliotheque-language'])
                ->with('success', 'Langue placée en corbeille.');
        }

        return response()->json(['message' => 'Entité placée en corbeille.']);
    }
}
