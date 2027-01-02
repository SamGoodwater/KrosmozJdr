<?php

namespace App\Http\Controllers\Entity;

use App\Http\Controllers\Concerns\GuardsPublicLibraryLinks;
use App\Http\Controllers\Concerns\MutatesCreatureEquipmentKit;
use App\Http\Controllers\Concerns\MutatesCreatureTemporaryEffects;
use App\Http\Controllers\Concerns\RedirectsAfterEntityCreate;
use App\Http\Controllers\Concerns\ResolvesLibraryVisibilityOnCreate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Entity\RecalculateCreatureLifeRequest;
use App\Http\Requests\Entity\ShowCreatureSheetCharacteristicRequest;
use App\Http\Requests\Entity\StoreMonsterRequest;
use App\Http\Requests\Entity\UpdateCreatureLifeDiceRequest;
use App\Http\Requests\Entity\UpdateCreatureSheetCharacteristicRequest;
use App\Http\Requests\Entity\UpdateMonsterCreatureTraitsRequest;
use App\Http\Requests\Entity\UpdateMonsterLanguagesRequest;
use App\Http\Requests\Entity\UpdateMonsterRequest;
use App\Http\Requests\Entity\UpdateMonsterResourcesRequest;
use App\Http\Resources\Entity\AptitudeResource;
use App\Http\Resources\Entity\CapabilityResource;
use App\Http\Resources\Entity\CreatureTraitResource;
use App\Http\Resources\Entity\LanguageResource;
use App\Http\Resources\Entity\MonsterResource;
use App\Http\Resources\Entity\SpellResource;
use App\Models\CreatureActionLog;
use App\Models\CreatureTemporaryEffect;
use App\Models\Entity\Aptitude;
use App\Models\Entity\Campaign;
use App\Models\Entity\Capability;
use App\Models\Entity\Consumable;
use App\Models\Entity\Creature;
use App\Models\Entity\CreatureTrait;
use App\Models\Entity\Item;
use App\Models\Entity\Language;
use App\Models\Entity\Monster;
use App\Models\Entity\Scenario;
use App\Models\Entity\Spell;
use App\Models\Type\MonsterRace;
use App\Models\User;
use App\Services\Creature\CreatureActionLogService;
use App\Services\Creature\CreatureComposableCharacteristicsPersister;
use App\Services\Creature\CreatureEquipmentKit;
use App\Services\Creature\CreatureLifeDiceSheetService;
use App\Services\Creature\CreatureSheetCharacteristicMutator;
use App\Services\Creature\CreatureTemporaryEffectService;
use App\Services\Effect\SpellNestedPreviewSerializer;
use App\Services\Entity\EntityDeletionService;
use App\Services\Entity\EntityLibraryAccessService;
use App\Services\PdfService;
use App\Support\Entity\EntityUpdateRedirect;
use App\Support\Entity\ItemPanoplyPayload;
use App\Support\Profile\ProfileMasteryColumns;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MonsterController extends Controller
{
    use GuardsPublicLibraryLinks;
    use MutatesCreatureEquipmentKit;
    use MutatesCreatureTemporaryEffects;
    use RedirectsAfterEntityCreate;
    use ResolvesLibraryVisibilityOnCreate;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('viewAny', Monster::class);

        // Liste chargée par EntityTanStackTable (api.tables.monsters) — pas de collection Inertia.
        return Inertia::render('Pages/entity/monster/Index', [
            'filters' => request()->only(['search', 'size', 'is_boss', 'monster_race_id']),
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
    public function store(StoreMonsterRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Monster::class);

        $data = $request->validated();
        $creatureId = $data['creature_id'] ?? null;

        if ($creatureId === null) {
            // Fiche vide (totaux null = composition). Pas Creature::factory() : Faker écrirait des stats aléatoires.
            $creature = Creature::query()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? '',
                'level' => (string) ($data['level'] ?? '1'),
                'state' => $data['state'] ?? 'draft',
                'created_by' => $request->user()?->id,
            ]);
            $creatureId = $creature->id;
        }

        $monster = Monster::create([
            'creature_id' => $creatureId,
            'official_id' => $data['official_id'] ?? null,
            'dofusdb_id' => $data['dofusdb_id'] ?? null,
            'dofus_version' => $data['dofus_version'] ?? '3',
            'auto_update' => array_key_exists('auto_update', $data) ? (bool) $data['auto_update'] : false,
            'size' => array_key_exists('size', $data) && $data['size'] !== null ? (int) $data['size'] : 2,
            'is_boss' => array_key_exists('is_boss', $data) ? (int) (bool) $data['is_boss'] : 0,
            'boss_pa' => $data['boss_pa'] ?? '',
            'monster_race_id' => $data['monster_race_id'] ?? null,
            'state' => $data['state'] ?? 'draft',
            'read_level' => array_key_exists('read_level', $data) && $data['read_level'] !== null
                ? (int) $data['read_level'] : User::ROLE_GUEST,
            'write_level' => array_key_exists('write_level', $data) && $data['write_level'] !== null
                ? (int) $data['write_level'] : User::ROLE_GAME_MASTER,
            'is_public' => $this->resolveIsPublicOnCreate($request),
        ]);

        return $this->redirectAfterEntityStore(
            $request,
            $monster,
            'entities.monsters.edit',
            'entities.monsters.index',
            'Monstre créé avec succès.',
            'edit',
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Monster $monster): Response
    {
        $this->authorize('view', $monster);

        $monster->load([
            'creature' => fn ($q) => $q->with([
                'creatureTraits' => fn ($tq) => $tq
                    ->visibleToUser($request->user())
                    ->orderBy('name'),
                'spells' => fn ($sq) => $sq
                    ->visibleToUser($request->user())
                    ->orderBy('name')
                    ->with([
                        'spellTypes',
                        'degrees:id,spell_id,position,required_level',
                        'effects.degrees.effectSubEffects.subEffect',
                    ]),
                'items' => fn ($iq) => $iq
                    ->visibleToUser($request->user())
                    ->orderBy('name')
                    ->with([
                        'itemType:id,name,dofusdb_type_id',
                        ...ItemPanoplyPayload::eagerLoad($request->user()),
                    ]),
                ...$this->creatureKitRelations($request),
                'temporaryEffects.caster',
            ]),
            'monsterRace',
            'scenarios',
            'campaigns',
            'spellInvocations' => fn ($q) => $q->visibleToUser($request->user()),
            'languages',
        ]);

        return Inertia::render('Pages/entity/monster/Show', [
            'monster' => new MonsterResource($monster),
        ]);
    }

    /**
     * Capacités, aptitudes, consommables et butin de la créature, filtrés par visibilité.
     *
     * @return array<string, \Closure>
     */
    private function creatureKitRelations(Request $request): array
    {
        $user = $request->user();

        return [
            'capabilities' => fn ($q) => $q
                ->visibleToUser($user)
                ->orderBy('level')
                ->orderBy('name')
                ->with(['degrees' => fn ($dq) => $dq->orderBy('position')]),
            'aptitudes' => fn ($q) => $q
                ->visibleToUser($user)
                ->orderBy('name'),
            'consumables' => fn ($q) => $q->visibleToUser($user)->orderBy('name'),
            'resources' => fn ($q) => $q->visibleToUser($user)->orderBy('name'),
        ];
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, Monster $monster)
    {
        $this->authorize('update', $monster);

        $monster->load([
            'creature' => fn ($q) => $q->with([
                'creatureTraits',
                'spells' => fn ($sq) => $sq->orderBy('name'),
                'capabilities' => fn ($cq) => $cq->orderBy('level')->orderBy('name'),
                'aptitudes' => fn ($aq) => $aq->orderBy('name'),
                'items' => fn ($iq) => $iq->orderBy('name')->with([
                    'itemType:id,name,dofusdb_type_id',
                    ...ItemPanoplyPayload::eagerLoad($request->user()),
                ]),
                'consumables' => fn ($cq) => $cq->orderBy('name'),
                'resources' => fn ($rq) => $rq->orderBy('name'),
            ]),
            'monsterRace', 'scenarios', 'campaigns', 'spellInvocations', 'languages',
        ]);

        // Catalogues bornés (évite Spell::all / dumps 5k) ; la recherche locale reste utilisable sur ce sous-ensemble.
        $availableScenarios = Scenario::query()
            ->visibleToUser($request->user())
            ->select('id', 'name', 'description')
            ->orderBy('name')
            ->limit(200)
            ->get();

        $availableCampaigns = Campaign::query()
            ->visibleToUser($request->user())
            ->select('id', 'name', 'description')
            ->orderBy('name')
            ->limit(200)
            ->get();

        $availableSpells = Spell::query()
            ->visibleToUser($request->user())
            ->select('id', 'name', 'description', 'level')
            ->orderBy('name')
            ->limit(100)
            ->get();

        $availableLanguages = LanguageResource::collection(
            Language::query()->orderBy('name')->limit(500)->get()
        )->toArray(request());

        $availableCreatureTraits = CreatureTraitResource::collection(
            CreatureTrait::query()
                ->visibleToUser($request->user())
                ->orderBy('name')
                ->limit(500)
                ->get()
        )->toArray(request());

        $availableCapabilities = Capability::query()
            ->visibleToUser($request->user())
            ->select('id', 'name', 'description', 'level', 'is_passive')
            ->orderBy('level')
            ->orderBy('name')
            ->limit(200)
            ->get();

        $availableAptitudes = Aptitude::query()
            ->visibleToUser($request->user())
            ->select('id', 'name', 'description')
            ->orderBy('name')
            ->limit(200)
            ->get();

        $viewer = $request->user();
        $availableItems = Item::query()
            ->visibleToUser($viewer)
            ->whereHas('itemType', fn ($q) => $q->where('show_in_catalog', true))
            ->select('id', 'name', 'description', 'level', 'item_type_id')
            ->orderBy('name')
            ->limit(100)
            ->get();

        $availableConsumables = Consumable::query()
            ->visibleToUser($viewer)
            ->select('id', 'name', 'description', 'level')
            ->orderBy('name')
            ->limit(100)
            ->get();

        $availableMonsterRaces = MonsterRace::query()
            ->select('id', 'name')
            ->orderBy('name')
            ->get()
            ->map(fn (MonsterRace $race) => [
                'value' => $race->id,
                'label' => $race->name,
            ])
            ->values()
            ->all();

        return Inertia::render('Pages/entity/monster/Edit', [
            'monster' => new MonsterResource($monster),
            'availableScenarios' => $availableScenarios,
            'availableCampaigns' => $availableCampaigns,
            'availableSpells' => $availableSpells,
            'availableCapabilities' => $availableCapabilities,
            'availableAptitudes' => $availableAptitudes,
            'availableItems' => $availableItems,
            'availableConsumables' => $availableConsumables,
            'availableLanguages' => $availableLanguages,
            'availableCreatureTraits' => $availableCreatureTraits,
            'availableMonsterRaces' => $availableMonsterRaces,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function updateLanguages(UpdateMonsterLanguagesRequest $request, Monster $monster): RedirectResponse|JsonResponse
    {
        $sync = [];
        foreach ($request->validatedLanguageIdsOrdered() as $index => $id) {
            $sync[$id] = ['sort_order' => $index];
        }
        $monster->languages()->sync($sync);

        if ($request->wantsJson()) {
            $monster->load('languages');

            return response()->json([
                'ok' => true,
                'message' => 'Langues du monstre mises à jour.',
                'languages' => LanguageResource::collection($monster->languages)->resolve($request),
            ]);
        }

        return redirect()->back()
            ->with('success', 'Langues du monstre mises à jour.');
    }

    public function update(
        UpdateMonsterRequest $request,
        Monster $monster,
        CreatureComposableCharacteristicsPersister $composablePersister,
    ) {
        $this->authorize('update', $monster);

        $validated = $request->validated();
        $monsterPayload = array_intersect_key($validated, array_flip([
            'size', 'is_boss', 'boss_pa', 'life_formula', 'monster_race_id', 'dofus_version', 'auto_update',
            'state', 'read_level', 'write_level',
            ...ProfileMasteryColumns::all(),
        ]));
        if ($monsterPayload !== []) {
            $monster->update($monsterPayload);
        }

        $creature = $monster->creature;
        if ($creature) {
            $creaturePayload = [];
            if (array_key_exists('name', $validated) && is_string($validated['name']) && trim($validated['name']) !== '') {
                $creaturePayload['name'] = trim($validated['name']);
            }
            if (array_key_exists('description', $validated)) {
                $creaturePayload['description'] = $validated['description'] ?? '';
            }
            if (array_key_exists('level', $validated)
                && $validated['level'] !== null
                && $validated['level'] !== ''
            ) {
                $creaturePayload['level'] = $validated['level'];
            }
            if (array_key_exists('life_dice_total', $validated)) {
                $creaturePayload['life_dice_total'] = $validated['life_dice_total'];
            }
            if (array_key_exists('life_dice', $validated)) {
                $creaturePayload['life_dice'] = $validated['life_dice'];
            }
            if (array_key_exists('image', $validated)) {
                $creaturePayload['image'] = $validated['image'];
            }
            if (array_key_exists('location', $validated)) {
                $creaturePayload['location'] = $validated['location'];
            }
            if (array_key_exists('hostility', $validated)) {
                $creaturePayload['hostility'] = $validated['hostility'];
            }
            $composablePersister->apply($creature, $composablePersister->extractPayload($validated));
            if ($creaturePayload !== []) {
                $creature->update($creaturePayload);
            }
            if (array_key_exists('created_by', $validated) && $request->user()?->isAdmin() === true && $validated['created_by'] !== null) {
                $creature->forceFill(['created_by' => (int) $validated['created_by']])->save();
            }
        }

        $monster->load(['creature', 'monsterRace']);

        return EntityUpdateRedirect::respond(
            $request,
            'Monstre mis à jour avec succès.',
            fn () => redirect()->route('entities.monsters.edit', $monster),
            editRedirect: fn () => redirect()->route('entities.monsters.edit', $monster),
            indexRedirect: fn () => redirect()->route('entities.monsters.index'),
            showRedirect: fn () => redirect()->route('entities.monsters.show', $monster),
        );
    }

    public function updateCreatureTraits(UpdateMonsterCreatureTraitsRequest $request, Monster $monster): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $monster);
        $creature = $monster->creature;
        if (! $creature) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => 'Ce monstre n’a pas de créature associée.'], 422);
            }

            return redirect()->back()
                ->withErrors(['creature_traits' => 'Ce monstre n’a pas de créature associée.']);
        }

        $creature->creatureTraits()->sync($request->validatedCreatureTraitIds());

        if ($request->wantsJson()) {
            $creature->load('creatureTraits');

            return response()->json([
                'ok' => true,
                'message' => 'Traits du monstre mis à jour.',
                'creature_traits' => CreatureTraitResource::collection($creature->creatureTraits)->resolve($request),
            ]);
        }

        return redirect()->back()
            ->with('success', 'Traits du monstre mis à jour.');
    }

    /**
     * Synchronise les sorts de la créature du monstre.
     */
    public function updateSpells(Request $request, Monster $monster): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $monster);
        $creature = $monster->creature;
        if (! $creature) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => 'Ce monstre n’a pas de créature associée.'], 422);
            }

            return redirect()->back()
                ->withErrors(['spells' => 'Ce monstre n’a pas de créature associée.']);
        }

        if ($request->wantsJson() && $request->filled('action')) {
            return $this->mutateMonsterSpellsJson($request, $monster, $creature);
        }

        $request->validate([
            'spells' => ['nullable', 'array', 'max:50'],
            'spells.*' => ['integer', 'exists:spells,id'],
        ]);

        $this->assertPublicMayLinkLibraryChildren($monster, 'spells', (array) $request->input('spells', []));
        $creature->spells()->sync($request->input('spells', []));

        return redirect()->back()
            ->with('success', 'Sorts du monstre mis à jour.');
    }

    /**
     * Synchronise les capacités de la créature du monstre.
     */
    public function updateCapabilities(Request $request, Monster $monster): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $monster);
        $creature = $monster->creature;
        if (! $creature) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => 'Ce monstre n’a pas de créature associée.'], 422);
            }

            return redirect()->back()
                ->withErrors(['capabilities' => 'Ce monstre n’a pas de créature associée.']);
        }

        if ($request->wantsJson() && $request->filled('action')) {
            return $this->mutateMonsterCapabilitiesJson($request, $monster, $creature);
        }

        $request->validate([
            'capabilities' => ['nullable', 'array', 'max:50'],
            'capabilities.*' => ['integer', 'exists:capabilities,id'],
        ]);

        $this->assertPublicMayLinkLibraryChildren($monster, 'capabilities', (array) $request->input('capabilities', []));
        $creature->capabilities()->sync($request->input('capabilities', []));

        return redirect()->back()
            ->with('success', 'Capacités du monstre mises à jour.');
    }

    /**
     * État d’une caractéristique pour le modal Full.
     */
    public function characteristic(
        ShowCreatureSheetCharacteristicRequest $request,
        Monster $monster,
        CreatureSheetCharacteristicMutator $mutator,
    ): JsonResponse {
        $this->authorize('update', $monster);
        $monster->loadMissing('creature');
        if ($monster->creature === null) {
            abort(404);
        }

        return response()->json($mutator->show(
            $monster->creature,
            (string) $request->validated('column'),
            'monster',
            $monster,
        ));
    }

    /**
     * Bonus, formule ou total forcé depuis la fiche Full. Réponse JSON.
     */
    public function updateCharacteristic(
        UpdateCreatureSheetCharacteristicRequest $request,
        Monster $monster,
        CreatureSheetCharacteristicMutator $mutator,
    ): JsonResponse {
        $this->authorize('update', $monster);
        $monster->loadMissing('creature');
        if ($monster->creature === null) {
            abort(404);
        }
        $data = $request->validated();
        $lifeDice = app(CreatureLifeDiceSheetService::class);
        $beforeLife = $lifeDice->snapshot($monster->creature, 'monster');
        $mutator->apply(
            $monster->creature,
            (string) $data['column'],
            (string) $data['mode'],
            $data['value'] ?? null,
            'monster',
            null,
            $monster,
            $data['mastery'] ?? null,
            $data['save_mastery'] ?? null,
            $data['resistance_percent'] ?? null,
        );
        $monster->refresh();
        $afterLife = $lifeDice->snapshot($monster->creature->fresh(), 'monster');
        $characteristic = $mutator->show($monster->creature->fresh(), (string) $data['column'], 'monster', $monster);
        $kind = ($data['mastery'] ?? null) !== null || ($data['save_mastery'] ?? null) !== null
            ? CreatureActionLog::KIND_SKILL
            : CreatureActionLog::KIND_SHEET;
        app(CreatureActionLogService::class)->record(
            $monster->creature,
            $request->user(),
            $kind,
            'Caractéristique '.$data['column'].' mise à jour.',
            [
                'column' => $data['column'],
                'mode' => $data['mode'],
                'value' => $data['value'] ?? null,
                'mastery' => $data['mastery'] ?? null,
                'save_mastery' => $data['save_mastery'] ?? null,
            ],
        );

        return response()->json([
            'ok' => true,
            'message' => 'Caractéristique mise à jour.',
            'characteristic' => $characteristic,
            'mastery_column' => $characteristic['mastery_column'],
            'mastery' => $characteristic['mastery'],
            'vita_catchup' => $lifeDice->catchUp($beforeLife, $afterLife),
        ]);
    }

    /**
     * Applique le calculateur de PV (part des dés + formule) depuis la fiche Full.
     */
    public function updateLifeDice(
        UpdateCreatureLifeDiceRequest $request,
        Monster $monster,
        CreatureLifeDiceSheetService $lifeDice,
        CreatureSheetCharacteristicMutator $mutator,
    ): JsonResponse {
        $this->authorize('update', $monster);
        $monster->loadMissing('creature');
        if ($monster->creature === null) {
            abort(404);
        }
        $lifeDice->apply($monster->creature, $request->validated(), null, $monster);
        $monster->refresh();
        app(CreatureActionLogService::class)->record(
            $monster->creature,
            $request->user(),
            CreatureActionLog::KIND_SHEET,
            'Dés de vie mis à jour.',
            $request->validated(),
        );

        return response()->json([
            'ok' => true,
            'message' => 'Points de vie mis à jour.',
            'characteristic' => $mutator->show($monster->creature->fresh(), 'life', 'monster', $monster),
            'life_dice' => $monster->creature?->life_dice,
            'life_dice_total' => $monster->creature?->life_dice_total,
            'life_formula' => $monster->life_formula,
        ]);
    }

    /**
     * Recalcule les PV après un gain rétroactif de Vitalité.
     */
    public function recalculateLife(
        RecalculateCreatureLifeRequest $request,
        Monster $monster,
        CreatureLifeDiceSheetService $lifeDice,
        CreatureSheetCharacteristicMutator $mutator,
    ): JsonResponse {
        $this->authorize('update', $monster);
        $monster->loadMissing('creature');
        if ($monster->creature === null) {
            abort(404);
        }
        $hpDelta = (int) $request->validated('hp_delta');
        $lifeDice->recalculate($monster->creature, $hpDelta);
        $monster->refresh();
        app(CreatureActionLogService::class)->record(
            $monster->creature,
            $request->user(),
            CreatureActionLog::KIND_SHEET,
            'PV recalculés après Vitalité (+'.$hpDelta.').',
            ['hp_delta' => $hpDelta],
        );

        return response()->json([
            'ok' => true,
            'message' => 'Points de vie recalculés.',
            'hp_delta' => $hpDelta,
            'characteristic' => $mutator->show($monster->creature->fresh(), 'life', 'monster', $monster),
        ]);
    }

    /**
     * Synchronise les aptitudes de la créature du monstre.
     */
    public function updateAptitudes(Request $request, Monster $monster): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $monster);
        $creature = $monster->creature;
        if (! $creature) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'message' => 'Ce monstre n’a pas de créature associée.'], 422);
            }

            return redirect()->back()
                ->withErrors(['aptitudes' => 'Ce monstre n’a pas de créature associée.']);
        }

        if ($request->wantsJson() && $request->filled('action')) {
            return $this->mutateMonsterAptitudesJson($request, $monster, $creature);
        }

        $request->validate([
            'aptitudes' => ['nullable', 'array', 'max:50'],
            'aptitudes.*' => ['integer', 'exists:aptitudes,id'],
        ]);

        $creature->aptitudes()->sync($request->input('aptitudes', []));

        return redirect()->back()
            ->with('success', 'Aptitudes du monstre mises à jour.');
    }

    /**
     * Remplace le kit porté du monstre. Les pièces hors liste restent dans l’inventaire.
     */
    public function updateItems(Request $request, Monster $monster, CreatureEquipmentKit $kit): RedirectResponse
    {
        $this->authorize('update', $monster);
        $creature = $monster->creature;
        if (! $creature) {
            return redirect()->back()
                ->withErrors(['items' => 'Ce monstre n’a pas de créature associée.']);
        }

        $request->validate([
            'items' => ['nullable', 'array', 'max:50'],
            'items.*' => ['integer', 'exists:items,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $request->input('items', []))));
        $this->assertPublicMayLinkLibraryChildren($monster, 'items', $ids);
        $kit->replaceWornKit($creature, $ids, false);

        return redirect()->back()
            ->with('success', 'Équipements du monstre mis à jour.');
    }

    /**
     * Ajoute une pièce à l’inventaire du monstre.
     */
    public function possessItem(Request $request, Monster $monster, CreatureEquipmentKit $kit): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $monster);

        return $this->possessCreatureItem($request, $monster->creature, $kit);
    }

    /**
     * Équipe une pièce de l’inventaire du monstre.
     */
    public function equipItem(Request $request, Monster $monster, Item $item, CreatureEquipmentKit $kit): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $monster);

        return $this->equipCreatureItem($request, $monster->creature, $item, $kit);
    }

    /**
     * Déséquipe une pièce du monstre sans la retirer de l’inventaire.
     */
    public function unequipItem(Request $request, Monster $monster, Item $item, CreatureEquipmentKit $kit): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $monster);

        return $this->unequipCreatureItem($request, $monster->creature, $item, $kit);
    }

    /**
     * Ajuste la quantité d’une pièce de l’inventaire du monstre.
     */
    public function updateItemQuantity(Request $request, Monster $monster, Item $item, CreatureEquipmentKit $kit): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $monster);

        return $this->updateCreatureItemQuantity($request, $monster->creature, $item, $kit);
    }

    /**
     * Supprime une pièce de l’inventaire du monstre.
     */
    public function removeItem(Request $request, Monster $monster, Item $item, CreatureEquipmentKit $kit): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $monster);

        return $this->removeCreatureItem($request, $monster->creature, $item, $kit);
    }

    /**
     * Synchronise les consommables de la créature du monstre (quantité pivot).
     */
    public function updateConsumables(Request $request, Monster $monster): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $monster);
        $creature = $monster->creature;
        if (! $creature) {
            return $this->kitMissingCreature($request, 'consumables', 'Ce monstre n’a pas de créature associée.');
        }

        $request->validate([
            'consumables' => ['nullable', 'array', 'max:50'],
            'consumables.*' => ['array'],
            'consumables.*.quantity' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ]);

        $sync = [];
        foreach ($request->input('consumables', []) as $consumableId => $pivotData) {
            $consumableId = (int) $consumableId;
            if ($consumableId < 1 || ! is_array($pivotData)) {
                continue;
            }
            $quantity = (int) ($pivotData['quantity'] ?? 1);
            if ($quantity < 1) {
                continue;
            }
            $sync[$consumableId] = ['quantity' => $quantity];
        }

        if ($sync !== []) {
            $existing = Consumable::query()->whereIn('id', array_keys($sync))->pluck('id')->all();
            $invalid = array_diff(array_keys($sync), $existing);
            if ($invalid !== []) {
                return $this->kitMissingCreature($request, 'consumables', 'Certains consommables n’existent pas.');
            }
        }

        $this->assertPublicMayLinkLibraryChildren($monster, 'consumables', array_keys($sync));
        $creature->consumables()->sync($sync);

        return $this->kitMutationResponse($request, $creature, null, 'Consommables du monstre mis à jour.');
    }

    /**
     * Consomme une unité et pose les effets temporaires.
     */
    public function consumeConsumable(
        Request $request,
        Monster $monster,
        Consumable $consumable,
        CreatureTemporaryEffectService $effects,
    ): RedirectResponse|JsonResponse {
        $this->authorize('update', $monster);

        return $this->consumeCreatureConsumable($request, $monster->creature, $consumable, $effects);
    }

    /**
     * Pose un sort ou une capacité sur ce monstre.
     */
    public function applyTemporaryEffect(
        Request $request,
        Monster $monster,
        CreatureTemporaryEffectService $effects,
    ): RedirectResponse|JsonResponse {
        $this->authorize('update', $monster);

        return $this->applyCreatureTemporaryEffect($request, $monster->creature, $effects);
    }

    /**
     * Retire un effet temporaire de ce monstre.
     */
    public function removeTemporaryEffect(
        Request $request,
        Monster $monster,
        CreatureTemporaryEffect $temporaryEffect,
        CreatureTemporaryEffectService $effects,
    ): RedirectResponse|JsonResponse {
        $this->authorize('update', $monster);

        return $this->removeCreatureTemporaryEffect($request, $monster->creature, $temporaryEffect, $effects);
    }

    /**
     * Synchronise le butin (ressources) de la créature du monstre.
     */
    public function updateResources(UpdateMonsterResourcesRequest $request, Monster $monster): RedirectResponse|JsonResponse
    {
        $creature = $monster->creature;
        if (! $creature) {
            return $this->kitMissingCreature($request, 'resources', 'Ce monstre n’a pas de créature associée.');
        }

        $creature->resources()->sync($request->validatedSyncPayload());

        return $this->kitMutationResponse($request, $creature, null, 'Butin du monstre mis à jour.');
    }

    /**
     * Place le monstre en corbeille (soft delete).
     */
    public function delete(Request $request, Monster $monster, EntityDeletionService $deletionService): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);

        $deletionService->softDelete($monster, $actor);

        return redirect()
            ->route('entities.monsters.index')
            ->with('success', 'Monstre placé en corbeille.');
    }

    /**
     * Update the scenarios of a monster.
     */
    public function updateScenarios(Request $request, Monster $monster)
    {
        $this->authorize('update', $monster);

        $request->validate([
            'scenarios' => 'required|array',
            'scenarios.*' => 'exists:scenarios,id',
        ]);

        app(EntityLibraryAccessService::class)
            ->assertMayBindToPlayTable($monster, Scenario::class, (array) $request->scenarios, $request->user());

        $monster->scenarios()->sync($request->scenarios);

        return redirect()->back()
            ->with('success', 'Scénarios du monstre mis à jour avec succès.');
    }

    /**
     * Update the campaigns of a monster.
     */
    public function updateCampaigns(Request $request, Monster $monster)
    {
        $this->authorize('update', $monster);

        $request->validate([
            'campaigns' => 'required|array',
            'campaigns.*' => 'exists:campaigns,id',
        ]);

        app(EntityLibraryAccessService::class)
            ->assertMayBindToPlayTable($monster, Campaign::class, (array) $request->campaigns, $request->user());

        $monster->campaigns()->sync($request->campaigns);

        return redirect()->back()
            ->with('success', 'Campagnes du monstre mises à jour avec succès.');
    }

    /**
     * Update the spell invocations of a monster.
     */
    public function updateSpellInvocations(Request $request, Monster $monster)
    {
        $this->authorize('update', $monster);

        $request->validate([
            'spellInvocations' => 'required|array',
            'spellInvocations.*' => 'exists:spells,id',
        ]);

        $monster->spellInvocations()->sync($request->spellInvocations);

        return redirect()->back()
            ->with('success', 'Sorts d\'invocation du monstre mis à jour avec succès.');
    }

    /**
     * Télécharge un PDF pour un ou plusieurs monsters.
     *
     * @param  Monster|null  $monster  Le monster unique (si un seul)
     * @return \Illuminate\Http\Response
     */
    public function downloadPdf(?Monster $monster = null)
    {
        $ids = request()->get('ids');

        if (! empty($ids)) {
            if (is_string($ids)) {
                $ids = explode(',', $ids);
            }

            if (is_array($ids) && count($ids) > 0) {
                $this->authorize('viewAny', Monster::class);
                $monsters = Monster::query()
                    ->visibleToUser(request()->user())
                    ->whereIn('id', $ids)
                    ->get();

                $pdf = PdfService::generateForEntities($monsters, 'monster');
                $filename = 'monsters-'.now()->format('Y-m-d-His').'.pdf';

                return $pdf->download($filename);
            }
        }

        if (! $monster) {
            abort(404);
        }

        $this->authorize('view', $monster);

        $pdf = PdfService::generateForEntity($monster, 'monster');
        $filename = 'monster-'.$monster->id.'-'.now()->format('Y-m-d-His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Ajoute ou retire des sorts depuis la fiche Full, sans recharger la page.
     */
    private function mutateMonsterSpellsJson(Request $request, Monster $monster, Creature $creature): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'in:add_spell,remove_spell'],
            'spell_id' => ['nullable', 'integer', 'exists:spells,id'],
            'spell_ids' => ['nullable', 'array', 'max:40'],
            'spell_ids.*' => ['integer', 'exists:spells,id'],
        ]);
        $viewer = $request->user();
        if ($validated['action'] === 'remove_spell') {
            $spellId = (int) ($validated['spell_id'] ?? 0);
            if ($spellId <= 0) {
                return response()->json(['ok' => false, 'message' => 'Sort manquant.'], 422);
            }
            $creature->spells()->detach($spellId);

            return $this->monsterGrimoireJson($request, $monster, 'Sort retiré.');
        }

        $ids = $this->idsFromRequest($validated, 'spell_id', 'spell_ids');
        if ($ids === []) {
            return response()->json(['ok' => false, 'message' => 'Sort manquant.'], 422);
        }
        $visible = Spell::query()->visibleToUser($viewer)->whereIn('id', $ids)->pluck('id')->all();
        if (count($visible) !== count($ids)) {
            abort(403, 'Ce sort n’est pas visible.');
        }
        $current = $creature->spells()->pluck('spells.id')->all();
        $next = array_values(array_unique([...$current, ...$ids]));
        if (count($next) > 50) {
            return response()->json(['ok' => false, 'message' => 'Trop de sorts sur la fiche.'], 422);
        }
        $this->assertPublicMayLinkLibraryChildren($monster, 'spells', $ids);
        $creature->spells()->syncWithoutDetaching($ids);

        return $this->monsterGrimoireJson(
            $request,
            $monster,
            count($ids) > 1 ? 'Sorts ajoutés.' : 'Sort ajouté.',
        );
    }

    /**
     * Ajoute ou retire des capacités depuis la fiche Full, sans recharger la page.
     */
    private function mutateMonsterCapabilitiesJson(Request $request, Monster $monster, Creature $creature): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'in:add_capability,remove_capability'],
            'capability_id' => ['nullable', 'integer', 'exists:capabilities,id'],
            'capability_ids' => ['nullable', 'array', 'max:40'],
            'capability_ids.*' => ['integer', 'exists:capabilities,id'],
        ]);
        $viewer = $request->user();
        if ($validated['action'] === 'remove_capability') {
            $capabilityId = (int) ($validated['capability_id'] ?? 0);
            if ($capabilityId <= 0) {
                return response()->json(['ok' => false, 'message' => 'Capacité manquante.'], 422);
            }
            $creature->capabilities()->detach($capabilityId);

            return $this->monsterGrimoireJson($request, $monster, 'Capacité retirée.');
        }

        $ids = $this->idsFromRequest($validated, 'capability_id', 'capability_ids');
        if ($ids === []) {
            return response()->json(['ok' => false, 'message' => 'Capacité manquante.'], 422);
        }
        $visible = Capability::query()->visibleToUser($viewer)->whereIn('id', $ids)->pluck('id')->all();
        if (count($visible) !== count($ids)) {
            abort(403, 'Cette capacité n’est pas visible.');
        }
        $current = $creature->capabilities()->pluck('capabilities.id')->all();
        $next = array_values(array_unique([...$current, ...$ids]));
        if (count($next) > 50) {
            return response()->json(['ok' => false, 'message' => 'Trop de capacités sur la fiche.'], 422);
        }
        $this->assertPublicMayLinkLibraryChildren($monster, 'capabilities', $ids);
        $creature->capabilities()->syncWithoutDetaching($ids);

        return $this->monsterGrimoireJson(
            $request,
            $monster,
            count($ids) > 1 ? 'Capacités ajoutées.' : 'Capacité ajoutée.',
        );
    }

    /**
     * Ajoute ou retire des aptitudes depuis la fiche Full, sans recharger la page.
     */
    private function mutateMonsterAptitudesJson(Request $request, Monster $monster, Creature $creature): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'in:add_aptitude,remove_aptitude'],
            'aptitude_id' => ['nullable', 'integer', 'exists:aptitudes,id'],
            'aptitude_ids' => ['nullable', 'array', 'max:40'],
            'aptitude_ids.*' => ['integer', 'exists:aptitudes,id'],
        ]);
        $viewer = $request->user();
        if ($validated['action'] === 'remove_aptitude') {
            $aptitudeId = (int) ($validated['aptitude_id'] ?? 0);
            if ($aptitudeId <= 0) {
                return response()->json(['ok' => false, 'message' => 'Aptitude manquante.'], 422);
            }
            $creature->aptitudes()->detach($aptitudeId);

            return $this->monsterGrimoireJson($request, $monster, 'Aptitude retirée.');
        }

        $ids = $this->idsFromRequest($validated, 'aptitude_id', 'aptitude_ids');
        if ($ids === []) {
            return response()->json(['ok' => false, 'message' => 'Aptitude manquante.'], 422);
        }
        $visible = Aptitude::query()->visibleToUser($viewer)->whereIn('id', $ids)->pluck('id')->all();
        if (count($visible) !== count($ids)) {
            abort(403, 'Cette aptitude n’est pas visible.');
        }
        $current = $creature->aptitudes()->pluck('aptitudes.id')->all();
        $next = array_values(array_unique([...$current, ...$ids]));
        if (count($next) > 50) {
            return response()->json(['ok' => false, 'message' => 'Trop d’aptitudes sur la fiche.'], 422);
        }
        $creature->aptitudes()->syncWithoutDetaching($ids);

        return $this->monsterGrimoireJson(
            $request,
            $monster,
            count($ids) > 1 ? 'Aptitudes ajoutées.' : 'Aptitude ajoutée.',
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<int>
     */
    private function idsFromRequest(array $validated, string $singleKey, string $listKey): array
    {
        $ids = [];
        $single = (int) ($validated[$singleKey] ?? 0);
        if ($single > 0) {
            $ids[$single] = true;
        }
        foreach ($validated[$listKey] ?? [] as $id) {
            $value = (int) $id;
            if ($value > 0) {
                $ids[$value] = true;
            }
        }

        return array_map('intval', array_keys($ids));
    }

    private function monsterGrimoireJson(Request $request, Monster $monster, string $message): JsonResponse
    {
        $monster->load([
            'creature' => fn ($q) => $q->with([
                'spells' => fn ($sq) => $sq
                    ->visibleToUser($request->user())
                    ->orderBy('name')
                    ->with([
                        'spellTypes',
                        'degrees:id,spell_id,position,required_level',
                        'effects.degrees.effectSubEffects.subEffect',
                    ]),
                'capabilities' => fn ($cq) => $cq
                    ->visibleToUser($request->user())
                    ->orderBy('level')
                    ->orderBy('name')
                    ->with(['degrees' => fn ($dq) => $dq->orderBy('position')]),
                'aptitudes' => fn ($aq) => $aq
                    ->visibleToUser($request->user())
                    ->orderBy('name'),
            ]),
        ]);
        $creature = $monster->creature;
        if ($creature !== null) {
            $action = (string) $request->input('action', '');
            $kind = str_contains($action, 'aptitude')
                ? CreatureActionLog::KIND_APTITUDE
                : (str_contains($action, 'capability')
                    ? CreatureActionLog::KIND_CAPABILITY
                    : CreatureActionLog::KIND_SPELL);
            app(CreatureActionLogService::class)->record(
                $creature,
                $request->user(),
                $kind,
                $message,
                ['action' => $action],
            );
        }
        $spells = [];
        foreach ($creature?->spells ?? [] as $spell) {
            if ($spell instanceof Spell) {
                app(SpellNestedPreviewSerializer::class)->decorate($spell);
                $spells[] = (new SpellResource($spell))->resolve($request);
            }
        }
        $capabilities = [];
        foreach ($creature?->capabilities ?? [] as $capability) {
            if ($capability instanceof Capability) {
                $capabilities[] = (new CapabilityResource($capability))->resolve($request);
            }
        }
        $aptitudes = [];
        foreach ($creature?->aptitudes ?? [] as $aptitude) {
            if ($aptitude instanceof Aptitude) {
                $aptitudes[] = (new AptitudeResource($aptitude))->resolve($request);
            }
        }

        return response()->json([
            'ok' => true,
            'message' => $message,
            'spells' => $spells,
            'capabilities' => $capabilities,
            'aptitudes' => $aptitudes,
        ]);
    }
}
