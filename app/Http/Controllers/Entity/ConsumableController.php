<?php

namespace App\Http\Controllers\Entity;

use App\Http\Controllers\Concerns\RedirectsAfterEntityCreate;
use App\Http\Controllers\Concerns\ResolvesLibraryVisibilityOnCreate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Entity\StoreConsumableRequest;
use App\Http\Requests\Entity\UpdateConsumableRequest;
use App\Http\Requests\Entity\UpdateItemResourcesRequest;
use App\Http\Resources\Entity\ConsumableResource;
use App\Models\Effect;
use App\Models\Entity\Consumable;
use App\Models\Entity\Resource;
use App\Models\Type\ConsumableType;
use App\Models\User;
use App\Services\Characteristic\Pricing\EntityPriceRecalculator;
use App\Services\Effect\EffectGroupEditorDataService;
use App\Services\Entity\EntityDeletionService;
use App\Services\PdfService;
use App\Services\Spell\SpellDegreesSerializer;
use App\Support\Entity\EntityUpdateRedirect;
use App\Support\Entity\ItemBonusEntries;
use App\Support\Entity\ObjectEffectEditOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

class ConsumableController extends Controller
{
    use RedirectsAfterEntityCreate;
    use ResolvesLibraryVisibilityOnCreate;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('viewAny', Consumable::class);

        $viewer = request()->user();
        $query = Consumable::query()
            ->visibleToUser($viewer)
            ->with([
                'createdBy',
                'consumableType',
                'resources' => fn ($q) => $q->visibleToUser($viewer),
            ]);

        // Recherche
        if (request()->has('search') && request()->search) {
            $search = request()->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filtres
        if (request()->has('level') && request()->level !== '') {
            $query->where('level', request()->level);
        }

        if (request()->has('consumable_type_id') && request()->consumable_type_id !== '') {
            $query->where('consumable_type_id', request()->consumable_type_id);
        }

        // Tri
        $sortColumn = request()->get('sort', 'id');
        $sortOrder = request()->get('order', 'desc');

        if (in_array($sortColumn, ['id', 'name', 'level', 'dofusdb_id', 'created_at'])) {
            $query->orderBy($sortColumn, $sortOrder);
        } else {
            $query->latest();
        }

        $consumables = $query->paginate(20)->withQueryString();

        return Inertia::render('Pages/entity/consumable/Index', [
            'consumables' => ConsumableResource::collection($consumables),
            'filters' => request()->only(['search', 'level', 'consumable_type_id']),
            'consumableTypes' => ConsumableType::query()
                ->orderBy('name')
                ->get(['id', 'name', 'dofusdb_type_id', 'show_in_catalog']),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreConsumableRequest $request, EntityPriceRecalculator $priceRecalculator): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Consumable::class);

        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;
        $data['is_public'] = $this->resolveIsPublicOnCreate($request);
        $data['state'] = $data['state'] ?? Consumable::STATE_DRAFT;
        $data['read_level'] = array_key_exists('read_level', $data) && $data['read_level'] !== null
            ? (int) $data['read_level'] : User::ROLE_GUEST;
        $data['write_level'] = array_key_exists('write_level', $data) && $data['write_level'] !== null
            ? (int) $data['write_level'] : User::ROLE_GAME_MASTER;
        if ((int) $data['write_level'] < (int) $data['read_level']) {
            $data['write_level'] = (int) $data['read_level'];
        }
        $data['auto_update'] = array_key_exists('auto_update', $data) ? (bool) $data['auto_update'] : false;

        if (! array_key_exists('description', $data) || $data['description'] === null) {
            $data['description'] = '';
        }

        $consumable = Consumable::create($data);
        $priceRecalculator->recalculateConsumable($consumable, resetCustom: ! array_key_exists('price_custom', $data));

        return $this->redirectAfterEntityStore(
            $request,
            $consumable,
            'entities.consumables.edit',
            'entities.consumables.index',
            'Consommable créé avec succès.',
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(Consumable $consumable)
    {
        $this->authorize('view', $consumable);

        $viewer = request()->user();
        $consumable->load([
            'consumableType',
            'createdBy',
            'resources' => fn ($q) => $q->visibleToUser($viewer),
            'degrees.effects.subEffect',
            'effectUsages.effectDegree.effect',
            'objectEffects',
        ]);

        return Inertia::render('Pages/entity/consumable/Show', [
            'consumable' => new ConsumableResource($consumable),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(
        Consumable $consumable,
        SpellDegreesSerializer $degreesSerializer,
        EffectGroupEditorDataService $editorData,
    ) {
        $this->authorize('update', $consumable);

        $consumable->load([
            'createdBy',
            'consumableType',
            'resources',
            'degrees.effects.subEffect',
            'effectUsages.effectDegree.effect',
            'objectEffects',
        ]);

        $availableConsumableTypes = ConsumableType::query()
            ->orderBy('name')
            ->get(['id', 'name', 'dofusdb_type_id', 'show_in_catalog']);

        $effectUsages = $consumable->effectUsages()->with(['effectDegree.effect'])->get()->sortBy(fn ($u) => $u->effectDegree?->required_creature_level ?? 0)->values()->map(fn ($u) => [
            'id' => $u->id,
            'effect_degree_id' => $u->effect_degree_id,
            'effect' => $u->effectDegree ? [
                'id' => $u->effectDegree->id,
                'name' => ($u->effectDegree->effect->name ?? $u->effectDegree->effect->slug ?? 'Effet #'.$u->effectDegree->effect_id).' · D'.$u->effectDegree->degree,
                'slug' => $u->effectDegree->slug,
                'degree' => $u->effectDegree->degree,
                'target_type' => $u->effectDegree->effect->target_type ?? Effect::TARGET_DIRECT,
                'area' => $u->effectDegree->area,
                'effect_definition_id' => $u->effectDegree->effect_id,
            ] : null,
            'required_creature_level' => $u->effectDegree?->required_creature_level,
        ])->values()->all();

        // Liste complète non embarquée : recherche via GET /api/effects/effects (EffectUsagesManager).
        $availableEffects = [];

        return Inertia::render('Pages/entity/consumable/Edit', array_merge([
            'consumable' => new ConsumableResource($consumable),
            'availableConsumableTypes' => $availableConsumableTypes,
            'availableResources' => [],
            'spellDegrees' => $degreesSerializer->serializeConsumable($consumable),
            'effectFormOptions' => $editorData->formOptions(),
            'effectUsages' => $effectUsages,
            'availableEffects' => $availableEffects,
            'effectEntityType' => 'consumable',
        ], ObjectEffectEditOptions::inertiaPropsFor($consumable)));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateConsumableRequest $request, Consumable $consumable)
    {
        $this->authorize('update', $consumable);

        $data = $request->validated();
        unset($data['redirect_after_update']);

        if (array_key_exists('bonus_entries', $data)) {
            $entries = ItemBonusEntries::normalize($data['bonus_entries']);
            $data['bonus_entries'] = $entries;
            $flat = ItemBonusEntries::encodeFlat(ItemBonusEntries::flatNumericMap($entries));
            $data['bonus'] = $flat;
            $data['effect'] = $flat;
        }

        $consumable->update($data);

        $consumable->load(['createdBy', 'consumableType']);

        return EntityUpdateRedirect::respond(
            $request,
            'Consommable mis à jour avec succès.',
            fn () => back(),
            editRedirect: fn () => redirect()->route('entities.consumables.edit', $consumable),
            indexRedirect: fn () => redirect()->route('entities.consumables.index'),
            showRedirect: fn () => redirect()->route('entities.consumables.show', $consumable),
        );
    }

    /**
     * Recette de craft : ressources liées avec quantités.
     */
    public function updateResources(UpdateItemResourcesRequest $request, Consumable $consumable): RedirectResponse
    {
        $this->authorize('update', $consumable);

        $resources = $request->input('resources', []);
        $syncData = [];
        foreach ($resources as $resourceId => $pivotData) {
            $syncData[$resourceId] = ['quantity' => $pivotData['quantity']];
        }
        $consumable->resources()->sync($syncData);

        return redirect()->back()
            ->with('success', 'Ressources du consommable mises à jour avec succès.');
    }

    /**
     * Recalcule le prix automatique et remplace le total affiché (ajuste custom à null).
     */
    public function recalculatePrice(Consumable $consumable, EntityPriceRecalculator $priceRecalculator): RedirectResponse
    {
        $this->authorize('update', $consumable);
        if ($priceRecalculator->shouldSkipPlayableConsumable($consumable)) {
            return redirect()->back()->with(
                'error',
                'Le prix d’un consommable jouable n’est pas recalculé : le barème JDR resterait écrasé.'
            );
        }
        $priceRecalculator->recalculateConsumable($consumable, resetCustom: true);

        return redirect()->back()->with('success', 'Prix recalculé.');
    }

    /**
     * Remove the specified resource from storage.
     */
    /**
     * Place le consommable en corbeille (soft delete).
     */
    public function delete(Request $request, Consumable $consumable, EntityDeletionService $deletionService): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);

        $deletionService->softDelete($consumable, $actor);

        return redirect()->route('entities.consumables.index')
            ->with('success', 'Consommable placé en corbeille.');
    }

    /**
     * Télécharge un PDF pour un ou plusieurs consumables.
     *
     * @param  Consumable|null  $consumable  Le consumable unique (si un seul)
     * @return Response
     */
    public function downloadPdf(?Consumable $consumable = null)
    {
        $ids = request()->get('ids');

        if (! empty($ids)) {
            if (is_string($ids)) {
                $ids = explode(',', $ids);
            }

            if (is_array($ids) && count($ids) > 0) {
                $this->authorize('viewAny', Consumable::class);
                $consumables = Consumable::query()
                    ->visibleToUser(request()->user())
                    ->whereIn('id', $ids)
                    ->get();

                $pdf = PdfService::generateForEntities($consumables, 'consumable');
                $filename = 'consumables-'.now()->format('Y-m-d-His').'.pdf';

                return $pdf->download($filename);
            }
        }

        if (! $consumable) {
            abort(404);
        }

        $this->authorize('view', $consumable);

        $pdf = PdfService::generateForEntity($consumable, 'consumable');
        $filename = 'consumable-'.$consumable->id.'-'.now()->format('Y-m-d-His').'.pdf';

        return $pdf->download($filename);
    }
}
