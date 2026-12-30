<?php

namespace App\Http\Controllers\Entity;

use App\Http\Controllers\Concerns\GuardsPublicLibraryLinks;
use App\Http\Controllers\Concerns\RedirectsAfterEntityCreate;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Entity\Concerns\ProvidesAvailableEntitySections;
use App\Http\Controllers\Entity\Concerns\SyncsLeveledEntitySections;
use App\Http\Requests\Entity\StoreSpecializationRequest;
use App\Http\Requests\Entity\UpdateSpecializationAptitudesRequest;
use App\Http\Requests\Entity\UpdateSpecializationCapabilitiesRequest;
use App\Http\Requests\Entity\UpdateSpecializationConsumablesRequest;
use App\Http\Requests\Entity\UpdateSpecializationCreatureTraitsRequest;
use App\Http\Requests\Entity\UpdateSpecializationItemsRequest;
use App\Http\Requests\Entity\UpdateSpecializationRequest;
use App\Http\Requests\Entity\UpdateSpecializationResourcesRequest;
use App\Http\Requests\Entity\UpdateSpecializationSectionsRequest;
use App\Http\Requests\Entity\UpdateSpecializationSpellsRequest;
use App\Http\Resources\Entity\SpecializationResource;
use App\Models\Entity\Specialization;
use App\Models\User;
use App\Services\Entity\EntityDeletionService;
use App\Services\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SpecializationController extends Controller
{
    use GuardsPublicLibraryLinks;
    use ProvidesAvailableEntitySections;
    use RedirectsAfterEntityCreate;
    use SyncsLeveledEntitySections;

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        $this->authorize('viewAny', Specialization::class);

        $viewer = request()->user();
        $query = Specialization::query()
            ->visibleToUser($viewer)
            ->with([
                'createdBy',
                'npcs' => fn ($q) => $q->visibleToUser($viewer),
                'capabilities' => fn ($q) => $q->visibleToUser($viewer)->orderBy('name'),
                'aptitudes' => fn ($q) => $q->visibleToUser($viewer)->orderBy('name'),
                'spells' => fn ($q) => $q->visibleToUser($viewer)->orderBy('name'),
            ])
            ->withCount([
                'capabilities' => fn ($q) => $q->visibleToUser($viewer),
                'spells' => fn ($q) => $q->visibleToUser($viewer),
            ]);

        // Recherche
        if (request()->has('search') && request()->search) {
            $search = request()->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Tri
        $sortColumn = request()->get('sort', 'id');
        $sortOrder = request()->get('order', 'desc');

        if (in_array($sortColumn, ['id', 'name', 'capabilities_count', 'spells_count', 'created_at'])) {
            $query->orderBy($sortColumn, $sortOrder);
        } else {
            $query->latest();
        }

        $specializations = $query->paginate(20)->withQueryString();

        return Inertia::render('Pages/entity/specialization/Index', [
            'specializations' => SpecializationResource::collection($specializations),
            'filters' => request()->only(['search']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): RedirectResponse
    {
        $this->authorize('create', Specialization::class);

        return redirect()->route('entities.specializations.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreSpecializationRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Specialization::class);

        $validated = $request->validated();
        $validated['created_by'] = $request->user()?->id;

        $specialization = Specialization::create($validated);

        return $this->redirectAfterEntityStore(
            $request,
            $specialization,
            'entities.specializations.edit',
            'entities.specializations.index',
            'Spécialisation créée avec succès.',
            'edit',
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(Specialization $specialization): Response
    {
        $this->authorize('view', $specialization);

        $viewer = request()->user();
        $specialization->load([
            'createdBy',
            'npcs' => fn ($q) => $q->visibleToUser($viewer)->limit(100),
            'capabilities' => fn ($q) => $q->visibleToUser($viewer)->orderBy('name'),
            'aptitudes' => fn ($q) => $q->visibleToUser($viewer)->orderBy('name'),
            'spells' => fn ($q) => $q->visibleToUser($viewer)->orderBy('name'),
            'creatureTraits' => fn ($q) => $q->visibleToUser($viewer)->orderBy('name'),
            'consumables' => fn ($q) => $q->visibleToUser($viewer)->orderBy('name'),
            'resources' => fn ($q) => $q->visibleToUser($viewer)->orderBy('name'),
            'items' => fn ($q) => $q->visibleToUser($viewer)->orderBy('name'),
            'sections' => Specialization::visibleSectionsEagerLoadConstraint($viewer),
        ]);

        return Inertia::render('Pages/entity/specialization/Show', [
            'specialization' => new SpecializationResource($specialization),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Specialization $specialization): Response
    {
        $this->authorize('update', $specialization);

        $specialization->load([
            'createdBy',
            'capabilities' => fn ($q) => $q->orderBy('name'),
            'aptitudes' => fn ($q) => $q->orderBy('name'),
            'spells' => fn ($q) => $q->orderBy('name'),
            'creatureTraits' => fn ($q) => $q->orderBy('name'),
            'consumables' => fn ($q) => $q->orderBy('name'),
            'resources' => fn ($q) => $q->orderBy('name'),
            'items' => fn ($q) => $q->orderBy('name'),
            'sections' => Specialization::orderedSectionsEagerLoadConstraint(),
        ]);

        // Pas de dump Resource::collection : EntityPicker / api.tables.* côté front.
        return Inertia::render('Pages/entity/specialization/Edit', [
            'specialization' => new SpecializationResource($specialization),
            'availableSpells' => [],
            'availableCapabilities' => [],
            'availableAptitudes' => [],
            'availableCreatureTraits' => [],
            'availableConsumables' => [],
            'availableResources' => [],
            'availableItems' => [],
            'availableSections' => $this->availableSectionsPayload(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSpecializationRequest $request, Specialization $specialization): RedirectResponse
    {
        $this->authorize('update', $specialization);

        $validated = $request->validated();
        if (count($validated) > 0) {
            $specialization->update($validated);
        }

        return back()->with('success', 'Spécialisation mise à jour avec succès.');
    }

    public function updateSpells(UpdateSpecializationSpellsRequest $request, Specialization $specialization): RedirectResponse
    {
        $payload = $request->validatedLeveledSyncPayload();
        $this->assertPublicMayLinkLibraryChildren($specialization, 'spells', array_keys($payload));
        $specialization->spells()->sync($payload);

        return redirect()->back()->with('success', 'Sorts de la spécialisation mis à jour.');
    }

    public function updateCapabilities(UpdateSpecializationCapabilitiesRequest $request, Specialization $specialization): RedirectResponse
    {
        $payload = $request->validatedLeveledSyncPayload();
        $this->assertPublicMayLinkLibraryChildren($specialization, 'capabilities', array_keys($payload));
        $specialization->capabilities()->sync($payload);

        return redirect()->back()->with('success', 'Capacités de la spécialisation mises à jour.');
    }

    public function updateAptitudes(UpdateSpecializationAptitudesRequest $request, Specialization $specialization): RedirectResponse
    {
        $specialization->aptitudes()->sync($request->validatedLeveledSyncPayload());

        return redirect()->back()->with('success', 'Aptitudes de la spécialisation mises à jour.');
    }

    public function updateCreatureTraits(UpdateSpecializationCreatureTraitsRequest $request, Specialization $specialization): RedirectResponse
    {
        $specialization->creatureTraits()->sync($request->validatedCreatureTraitSyncPayload());

        return redirect()->back()
            ->with('success', 'Traits de la spécialisation mis à jour.');
    }

    public function updateConsumables(UpdateSpecializationConsumablesRequest $request, Specialization $specialization): RedirectResponse
    {
        $payload = $request->validatedLeveledQuantitySyncPayload();
        $this->assertPublicMayLinkLibraryChildren($specialization, 'consumables', array_keys($payload));
        $specialization->consumables()->sync($payload);

        return redirect()->back()->with('success', 'Consommables de la spécialisation mis à jour.');
    }

    public function updateResources(UpdateSpecializationResourcesRequest $request, Specialization $specialization): RedirectResponse
    {
        $specialization->resources()->sync($request->validatedLeveledQuantitySyncPayload());

        return redirect()->back()->with('success', 'Ressources de la spécialisation mises à jour.');
    }

    public function updateItems(UpdateSpecializationItemsRequest $request, Specialization $specialization): RedirectResponse
    {
        $payload = $request->validatedLeveledQuantitySyncPayload();
        $this->assertPublicMayLinkLibraryChildren($specialization, 'items', array_keys($payload));
        $specialization->items()->sync($payload);

        return redirect()->back()->with('success', 'Items de la spécialisation mis à jour.');
    }

    public function updateSections(UpdateSpecializationSectionsRequest $request, Specialization $specialization): RedirectResponse
    {
        return $this->syncLeveledEntitySections(
            $specialization,
            $request,
            'Sections de la spécialisation mises à jour.',
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function delete(Request $request, Specialization $specialization, EntityDeletionService $deletionService): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);

        $deletionService->softDelete($specialization, $actor);

        return redirect()->route('entities.specializations.index')
            ->with('success', 'Spécialisation placée en corbeille.');
    }

    /**
     * Télécharge un PDF pour un ou plusieurs specializations.
     *
     * @param  Specialization|null  $specialization  La specialization unique (si une seule)
     * @return \Illuminate\Http\Response
     */
    public function downloadPdf(?Specialization $specialization = null)
    {
        $ids = request()->get('ids');

        if (! empty($ids)) {
            if (is_string($ids)) {
                $ids = explode(',', $ids);
            }

            if (is_array($ids) && count($ids) > 0) {
                $this->authorize('viewAny', Specialization::class);
                $specializations = Specialization::query()
                    ->visibleToUser(request()->user())
                    ->whereIn('id', $ids)
                    ->get();

                $pdf = PdfService::generateForEntities($specializations, 'specialization');
                $filename = 'specializations-'.now()->format('Y-m-d-His').'.pdf';

                return $pdf->download($filename);
            }
        }

        if (! $specialization) {
            abort(404);
        }

        $this->authorize('view', $specialization);

        $pdf = PdfService::generateForEntity($specialization, 'specialization');
        $filename = 'specialization-'.$specialization->id.'-'.now()->format('Y-m-d-His').'.pdf';

        return $pdf->download($filename);
    }
}
