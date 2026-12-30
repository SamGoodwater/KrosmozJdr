<?php

namespace App\Http\Controllers\Entity;

use App\Http\Controllers\Concerns\RedirectsAfterEntityCreate;
use App\Http\Controllers\Concerns\ResolvesLibraryVisibilityOnCreate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Entity\StoreItemRequest;
use App\Http\Requests\Entity\UpdateItemRequest;
use App\Http\Requests\Entity\UpdateItemResourcesRequest;
use App\Http\Resources\Entity\ItemResource;
use App\Models\Entity\Item;
use App\Models\Entity\Resource;
use App\Models\Type\ItemType;
use App\Models\User;
use App\Services\Characteristic\Pricing\EntityPriceRecalculator;
use App\Services\Effect\EffectGroupEditorDataService;
use App\Services\Entity\EntityDeletionService;
use App\Services\PdfService;
use App\Services\Spell\SpellDegreesSerializer;
use App\Support\Entity\EntityUpdateRedirect;
use App\Support\Entity\ItemBonusEntries;
use App\Support\Entity\ItemPanoplyPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

class ItemController extends Controller
{
    use RedirectsAfterEntityCreate;
    use ResolvesLibraryVisibilityOnCreate;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('viewAny', Item::class);

        // Liste chargée par EntityTanStackTable (api.tables.items) — pas de collection Inertia.
        return Inertia::render('Pages/entity/item/Index', [
            'filters' => request()->only(['search', 'level', 'rarity', 'item_type_id']),
            'itemTypes' => ItemType::query()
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
    public function store(StoreItemRequest $request, EntityPriceRecalculator $priceRecalculator): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Item::class);

        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;
        $data['is_public'] = $this->resolveIsPublicOnCreate($request);
        $data['state'] = $data['state'] ?? Item::STATE_DRAFT;
        $data['rarity'] = array_key_exists('rarity', $data) && $data['rarity'] !== null ? (int) $data['rarity'] : 0;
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

        $item = Item::create($data);
        $priceRecalculator->recalculateItem($item, resetCustom: ! array_key_exists('price_custom', $data));

        return $this->redirectAfterEntityStore(
            $request,
            $item,
            'entities.items.edit',
            'entities.items.index',
            'Objet créé avec succès.',
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(Item $item)
    {
        $this->authorize('view', $item);

        $viewer = request()->user();
        $item->load([
            'itemType',
            'createdBy',
            'resources' => fn ($q) => $q->visibleToUser($viewer),
            'degrees.effects.subEffect',
            'effectUsages.effectDegree.effect',
            'objectEffects',
            ...ItemPanoplyPayload::eagerLoad($viewer),
        ]);

        return Inertia::render('Pages/entity/item/Show', [
            'item' => new ItemResource($item),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(
        Item $item,
        SpellDegreesSerializer $degreesSerializer,
        EffectGroupEditorDataService $editorData,
        EntityPriceRecalculator $priceRecalculator,
    ) {
        $this->authorize('update', $item);

        $item->load([
            'itemType',
            'createdBy',
            'resources',
            'degrees.effects.subEffect',
            ...ItemPanoplyPayload::eagerLoad(request()->user()),
        ]);

        return Inertia::render('Pages/entity/item/Edit', [
            'item' => new ItemResource($item),
            'availableResources' => [],
            'itemTypes' => ItemType::query()
                ->orderBy('name')
                ->get(['id', 'name', 'dofusdb_type_id', 'show_in_catalog']),
            'spellDegrees' => $degreesSerializer->serializeItem($item),
            'effectFormOptions' => $editorData->formOptions(),
            'priceBonusBreakdown' => $priceRecalculator->explainItem($item),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateItemRequest $request, Item $item)
    {
        $this->authorize('update', $item);

        $data = $request->validated();
        unset($data['redirect_after_update']);

        if (array_key_exists('bonus_entries', $data)) {
            $entries = ItemBonusEntries::normalize($data['bonus_entries']);
            $data['bonus_entries'] = $entries;
            $flat = ItemBonusEntries::encodeFlat(ItemBonusEntries::flatNumericMap($entries));
            $data['bonus'] = $flat;
            $data['effect'] = $flat;
        }

        $item->update($data);
        $item->load(['itemType', 'createdBy']);

        return EntityUpdateRedirect::respond(
            $request,
            'Item mis à jour avec succès.',
            fn () => back(),
            editRedirect: fn () => redirect()->route('entities.items.edit', $item),
            indexRedirect: fn () => redirect()->route('entities.items.index'),
            showRedirect: fn () => redirect()->route('entities.items.show', $item),
        );
    }

    /**
     * Place l’item en corbeille (soft delete).
     */
    public function delete(Request $request, Item $item, EntityDeletionService $deletionService): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);

        $deletionService->softDelete($item, $actor);

        return redirect()->route('entities.items.index')
            ->with('success', 'Item placé en corbeille.');
    }

    /**
     * Update the resources of an item (recette de craft avec quantités).
     */
    public function updateResources(UpdateItemResourcesRequest $request, Item $item)
    {
        $this->authorize('update', $item);

        // Les données sont déjà normalisées et validées par la FormRequest
        $resources = $request->input('resources', []);
        $syncData = [];

        foreach ($resources as $resourceId => $pivotData) {
            $syncData[$resourceId] = ['quantity' => $pivotData['quantity']];
        }

        $item->resources()->sync($syncData);

        return redirect()->back()
            ->with('success', 'Ressources de l\'objet mises à jour avec succès.');
    }

    /**
     * Recalcule le prix automatique et remplace le total affiché (ajuste custom à null).
     */
    public function recalculatePrice(Item $item, EntityPriceRecalculator $priceRecalculator): RedirectResponse
    {
        $this->authorize('update', $item);
        $priceRecalculator->recalculateItem($item, resetCustom: true);

        return redirect()->back()->with('success', 'Prix recalculé.');
    }

    /**
     * Télécharge un PDF pour un ou plusieurs items.
     *
     * @param  Item|null  $item  L'item unique (si un seul)
     * @return Response
     */
    public function downloadPdf(?Item $item = null)
    {
        // Si des IDs sont fournis dans la query string, on peut télécharger plusieurs items
        $ids = request()->get('ids');

        if (! empty($ids)) {
            // Convertir en tableau si c'est une chaîne
            if (is_string($ids)) {
                $ids = explode(',', $ids);
            }

            if (is_array($ids) && count($ids) > 0) {
                // Génération pour plusieurs items
                $this->authorize('viewAny', Item::class);
                $items = Item::query()
                    ->visibleToUser(request()->user())
                    ->whereIn('id', $ids)
                    ->get();

                $pdf = PdfService::generateForEntities($items, 'item');
                $filename = 'items-'.now()->format('Y-m-d-His').'.pdf';

                return $pdf->download($filename);
            }
        }

        // Génération pour un seul item
        if (! $item) {
            abort(404);
        }

        $this->authorize('view', $item);

        $pdf = PdfService::generateForEntity($item, 'item');
        $filename = 'item-'.$item->id.'-'.now()->format('Y-m-d-His').'.pdf';

        return $pdf->download($filename);
    }
}
