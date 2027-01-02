<?php

namespace App\Http\Controllers\Entity;

use App\Http\Controllers\Concerns\GuardsPublicLibraryLinks;
use App\Http\Controllers\Concerns\MutatesCreatureEquipmentKit;
use App\Http\Controllers\Concerns\MutatesCreatureTemporaryEffects;
use App\Http\Controllers\Concerns\RedirectsAfterEntityCreate;
use App\Http\Controllers\Concerns\ResolvesLibraryVisibilityOnCreate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Entity\RecalculateCreatureLifeRequest;
use App\Http\Requests\Entity\RestNpcRequest;
use App\Http\Requests\Entity\ShowCreatureSheetCharacteristicRequest;
use App\Http\Requests\Entity\StoreNpcRequest;
use App\Http\Requests\Entity\UpdateCreatureLifeDiceRequest;
use App\Http\Requests\Entity\UpdateCreatureSheetCharacteristicRequest;
use App\Http\Requests\Entity\UpdateNpcCareerAbilitiesRequest;
use App\Http\Requests\Entity\UpdateNpcCreatureTraitsRequest;
use App\Http\Requests\Entity\UpdateNpcLanguagesRequest;
use App\Http\Requests\Entity\UpdateNpcRequest;
use App\Http\Resources\Entity\CreatureTraitResource;
use App\Http\Resources\Entity\LanguageResource;
use App\Http\Resources\Entity\NpcResource;
use App\Http\Resources\Entity\SpellResource;
use App\Models\CreatureActionLog;
use App\Models\CreatureTemporaryEffect;
use App\Models\Entity\Aptitude;
use App\Models\Entity\Breed;
use App\Models\Entity\Campaign;
use App\Models\Entity\Capability;
use App\Models\Entity\Consumable;
use App\Models\Entity\Creature;
use App\Models\Entity\CreatureTrait;
use App\Models\Entity\Item;
use App\Models\Entity\Language;
use App\Models\Entity\Npc;
use App\Models\Entity\Panoply;
use App\Models\Entity\Resource;
use App\Models\Entity\Scenario;
use App\Models\Entity\Specialization;
use App\Models\Entity\Spell;
use App\Models\User;
use App\Services\Creature\CreatureActionLogService;
use App\Services\Creature\CreatureComposableCharacteristicsPersister;
use App\Services\Creature\CreatureEquipmentKit;
use App\Services\Creature\CreatureKitSnapshot;
use App\Services\Creature\CreatureLifeDiceSheetService;
use App\Services\Creature\CreatureRestService;
use App\Services\Creature\CreatureSheetCharacteristicMutator;
use App\Services\Creature\CreatureTemporaryEffectService;
use App\Services\Entity\EntityDeletionService;
use App\Services\Entity\EntityLibraryAccessService;
use App\Services\Npc\NpcPanoplyEquipper;
use App\Services\PdfService;
use App\Support\Entity\EntityUpdateRedirect;
use App\Support\Entity\ItemPanoplyPayload;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerAbilityMutator;
use App\Support\Npc\Career\NpcCareerApplier;
use App\Support\Npc\Career\NpcCareerPreparer;
use App\Support\Npc\Career\NpcCareerSheet;
use App\Support\Npc\Career\NpcCareerValidator;
use App\Support\Npc\Career\NpcProgressionPresenter;
use App\Support\Npc\Career\SpecializationProgressionCatalog;
use App\Support\Npc\NpcClassGrimoire;
use App\Support\Npc\NpcGrimoireMutator;
use App\Support\Npc\NpcGrimoirePresenter;
use App\Support\Npc\NpcMasteryMutator;
use App\Support\Npc\NpcStatOverrides;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class NpcController extends Controller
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
        $this->authorize('viewAny', Npc::class);

        // Liste chargée par EntityTanStackTable (api.tables.npcs) — pas de collection Inertia.
        return Inertia::render('Pages/entity/npc/Index', [
            'filters' => request()->only(['search', 'breed_id', 'specialization_id', 'size', 'state']),
            'breeds' => Breed::query()->visibleToUser(request()->user())->orderBy('name')->get(['id', 'name']),
            'specializations' => Specialization::query()->visibleToUser(request()->user())->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create()
    {
        $this->authorize('create', Npc::class);

        return redirect()->route('entities.npcs.index');
    }

    /**
     * Classes et spécialisations du modal de création.
     *
     * La bibliothèque CMS n’a pas ces listes dans la page : le modal les charge ici.
     */
    public function createOptions(Request $request): JsonResponse
    {
        $this->authorize('create', Npc::class);
        $viewer = $request->user();

        return response()->json([
            'breeds' => Breed::query()
                ->visibleToUser($viewer)
                ->orderBy('name')
                ->get(['id', 'name']),
            'specializations' => Specialization::query()
                ->visibleToUser($viewer)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(StoreNpcRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Npc::class);

        $data = $request->validated();
        $creatureId = $data['creature_id'] ?? null;
        $state = $data['state'] ?? 'draft';

        if ($creatureId === null) {
            // Fiche vide (totaux null = composition). Pas Creature::factory() : Faker écrirait des stats aléatoires.
            $creature = Creature::query()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? '',
                'level' => (string) ($data['level'] ?? '1'),
                'location' => $data['location'] ?? null,
                'state' => $state,
                'created_by' => $request->user()?->id,
            ]);
            $creatureId = $creature->id;
        }

        $npc = Npc::create([
            'creature_id' => $creatureId,
            'story' => $data['story'] ?? null,
            'temperament' => $data['temperament'] ?? null,
            'age' => $data['age'] ?? null,
            'size' => array_key_exists('size', $data) && is_string($data['size']) && trim($data['size']) !== ''
                ? trim($data['size']) : null,
            'weight' => $data['weight'] ?? null,
            'npc_role' => $data['npc_role'] ?? null,
            'breed_id' => $data['breed_id'] ?? null,
            'specialization_id' => $data['specialization_id'] ?? null,
            'state' => $state,
            'read_level' => array_key_exists('read_level', $data) && $data['read_level'] !== null
                ? (int) $data['read_level'] : User::ROLE_GUEST,
            'write_level' => array_key_exists('write_level', $data) && $data['write_level'] !== null
                ? (int) $data['write_level'] : User::ROLE_GAME_MASTER,
            'is_public' => $this->resolveIsPublicOnCreate($request),
        ]);

        return $this->redirectAfterEntityStore(
            $request,
            $npc,
            'entities.npcs.edit',
            'entities.npcs.index',
            'PNJ créé avec succès.',
            'edit',
        );
    }

    public function show(Request $request, Npc $npc): InertiaResponse
    {
        $this->authorize('view', $npc);

        $npc->load($this->npcShowRelations($request));

        return Inertia::render('Pages/entity/npc/Show', [
            'npc' => new NpcResource($npc),
        ]);
    }

    public function edit(Request $request, Npc $npc): InertiaResponse
    {
        $this->authorize('update', $npc);

        $npc->load([
            'creature.creatureTraits',
            'breed.spells' => function ($q): void {
                $q->orderByPivot('character_level')
                    ->orderByPivot('slot_index')
                    ->orderByPivot('choice_order')
                    ->orderBy('name');
            },
            'breed.capabilities',
            'specialization.capabilities',
            'specialization.aptitudes',
            'panoplies.items.itemType',
            'scenarios',
            'campaigns',
            'languages',
            'shop',
            'creature.items.itemType',
            'creature.items.panoplies',
            'creature.items.panoplies.items',
            'creature.consumables',
            'creature.resources',
        ]);

        $viewer = $request->user();

        $availablePanoplies = Panoply::query()
            ->visibleToUser($viewer)
            ->select('id', 'name', 'description')
            ->orderBy('name')
            ->limit(200)
            ->get();

        $availableScenarios = Scenario::query()
            ->visibleToUser($viewer)
            ->select('id', 'name', 'description')
            ->orderBy('name')
            ->limit(200)
            ->get();

        $availableCampaigns = Campaign::query()
            ->visibleToUser($viewer)
            ->select('id', 'name', 'description')
            ->orderBy('name')
            ->limit(200)
            ->get();

        $availableSpells = Spell::query()
            ->visibleToUser($viewer)
            ->select('id', 'name')
            ->orderBy('name')
            ->limit(400)
            ->get();

        $availableCapabilities = Capability::query()
            ->visibleToUser($viewer)
            ->select('id', 'name', 'level')
            ->orderBy('name')
            ->limit(400)
            ->get();

        $availableAptitudes = Aptitude::query()
            ->visibleToUser($viewer)
            ->select('id', 'name')
            ->orderBy('name')
            ->limit(400)
            ->get();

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

        $availableLanguages = LanguageResource::collection(
            Language::query()->orderBy('name')->limit(500)->get()
        )->toArray($request);

        $availableCreatureTraits = CreatureTraitResource::collection(
            CreatureTrait::query()
                ->visibleToUser($viewer)
                ->orderBy('name')
                ->limit(500)
                ->get()
        )->toArray($request);

        $availableBreeds = Breed::query()
            ->visibleToUser($viewer)
            ->select('id', 'name')
            ->orderBy('name')
            ->limit(200)
            ->get();

        $availableSpecializations = Specialization::query()
            ->visibleToUser($viewer)
            ->select('id', 'name')
            ->orderBy('name')
            ->limit(200)
            ->get();

        return Inertia::render('Pages/entity/npc/Edit', [
            'npc' => new NpcResource($npc),
            'careerProgression' => app(NpcProgressionPresenter::class)->forNpc($npc),
            'availablePanoplies' => $availablePanoplies,
            'availableScenarios' => $availableScenarios,
            'availableCampaigns' => $availableCampaigns,
            'availableSpells' => $availableSpells,
            'availableCapabilities' => $availableCapabilities,
            'availableAptitudes' => $availableAptitudes,
            'availableItems' => $availableItems,
            'availableConsumables' => $availableConsumables,
            'availableLanguages' => $availableLanguages,
            'availableCreatureTraits' => $availableCreatureTraits,
            'availableBreeds' => $availableBreeds,
            'availableSpecializations' => $availableSpecializations,
        ]);
    }

    public function update(
        UpdateNpcRequest $request,
        Npc $npc,
        CreatureComposableCharacteristicsPersister $composablePersister,
    ): RedirectResponse|JsonResponse {
        $this->authorize('update', $npc);

        $data = $request->validated();
        $npcPayload = [];
        foreach ([
            'creature_id', 'story', 'temperament', 'age', 'size', 'weight', 'npc_role',
            'breed_id', 'specialization_id',
            'state', 'read_level', 'write_level',
        ] as $key) {
            if (array_key_exists($key, $data)) {
                $npcPayload[$key] = $data[$key];
            }
        }

        $career = app(NpcCareerPreparer::class)->prepare($npc, $data);
        if ($career !== null) {
            $npcPayload['career'] = $career->toArray();
        }

        if ($npcPayload !== []) {
            $npc->update($npcPayload);
        }

        $creature = $npc->creature;
        if ($creature) {
            $creaturePayload = [];
            foreach (['name', 'description', 'level', 'life_dice_total', 'life_dice', 'location', 'image'] as $key) {
                if (! array_key_exists($key, $data)) {
                    continue;
                }
                // `creatures.level` NOT NULL : ignorer null/vide (ConvertEmptyStringsToNull).
                if ($key === 'level' && ($data[$key] === null || $data[$key] === '')) {
                    continue;
                }
                $creaturePayload[$key] = $data[$key];
            }
            if (array_key_exists('state', $data) && $data['state'] !== null) {
                $creaturePayload['state'] = $data['state'];
            }
            $submittedStats = $composablePersister->extractPayload($data);
            $composablePersister->apply($creature, $submittedStats);
            if ($creaturePayload !== []) {
                $creature->update($creaturePayload);
            }
        } else {
            $submittedStats = $composablePersister->extractPayload($data);
        }

        if (array_key_exists('created_by', $data) && $request->user()?->isAdmin() === true && $data['created_by'] !== null) {
            $ownerId = (int) $data['created_by'];
            $npc->creature?->forceFill(['created_by' => $ownerId])->save();
        }

        $npc->refresh();
        $npc->load('creature');
        NpcStatOverrides::refresh($npc, $submittedStats ?? []);
        $npc->refresh();
        app(NpcCareerApplier::class)->apply($npc);

        return EntityUpdateRedirect::respond(
            $request,
            'PNJ mis à jour avec succès.',
            fn () => redirect()->route('entities.npcs.edit', $npc),
            editRedirect: fn () => redirect()->route('entities.npcs.edit', $npc),
            indexRedirect: fn () => redirect()->route('entities.npcs.index'),
            showRedirect: fn () => redirect()->route('entities.npcs.show', $npc),
        );
    }

    public function updateLanguages(UpdateNpcLanguagesRequest $request, Npc $npc): RedirectResponse
    {
        $sync = [];
        foreach ($request->validatedLanguageIdsOrdered() as $index => $id) {
            $sync[$id] = ['sort_order' => $index];
        }
        $npc->languages()->sync($sync);
        if (is_array($npc->career)) {
            app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed', 'specialization']));
        }

        return redirect()->back()
            ->with('success', 'Langues du PNJ mises à jour.');
    }

    public function updateCreatureTraits(UpdateNpcCreatureTraitsRequest $request, Npc $npc): RedirectResponse
    {
        $this->authorize('update', $npc);
        $creature = $npc->creature;
        if (! $creature) {
            return redirect()->back()
                ->withErrors(['creature_traits' => 'Ce PNJ n’a pas de créature associée.']);
        }

        $creature->creatureTraits()->sync($request->validatedCreatureTraitIds());
        if (is_array($npc->career)) {
            app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed', 'specialization']));
        }

        return redirect()->back()
            ->with('success', 'Traits du PNJ mis à jour.');
    }

    /**
     * Menus de carrière pour la classe / spécialisation en cours d’édition.
     */
    public function careerProgression(Request $request, Npc $npc): JsonResponse
    {
        $this->authorize('update', $npc);

        $breedId = $request->exists('breed_id') ? $request->integer('breed_id') : (int) $npc->breed_id;
        $specializationId = $request->exists('specialization_id') ? $request->integer('specialization_id') : (int) $npc->specialization_id;
        $npc->breed_id = $breedId > 0 ? $breedId : null;
        $npc->specialization_id = $specializationId > 0 ? $specializationId : null;
        $npc->unsetRelation('breed');
        $npc->unsetRelation('specialization');
        $npc->load([
            'breed.spells' => function ($q): void {
                $q->orderByPivot('character_level')
                    ->orderByPivot('slot_index')
                    ->orderByPivot('choice_order')
                    ->orderBy('name');
            },
            'breed.capabilities',
            'specialization.capabilities',
            'specialization.aptitudes',
        ]);

        return response()->json(app(NpcProgressionPresenter::class)->forNpc($npc));
    }

    /**
     * Variantes de classe : elles entrent dans la carrière, puis la projection réécrit npc_spell.
     */
    public function updateSpells(Request $request, Npc $npc): RedirectResponse
    {
        $this->authorize('update', $npc);

        $validated = $request->validate([
            'spells' => 'array',
            'spells.*' => 'integer|exists:spells,id',
            'slots' => 'array',
            'slots.*.spell_id' => 'required_with:slots|integer|exists:spells,id',
            'slots.*.character_level' => 'required_with:slots|integer|min:1',
            'slots.*.slot_index' => 'required_with:slots|integer|min:1',
        ]);

        if (isset($validated['slots']) && is_array($validated['slots'])) {
            /** @var list<array{spell_id: int, character_level: int, slot_index: int}> $attachments */
            $attachments = array_map(
                static fn (array $row): array => [
                    'spell_id' => (int) $row['spell_id'],
                    'character_level' => (int) $row['character_level'],
                    'slot_index' => (int) $row['slot_index'],
                ],
                $validated['slots'],
            );
        } else {
            $ids = array_map('intval', $validated['spells'] ?? []);
            $this->assertPublicMayLinkLibraryChildren($npc, 'spells', $ids);
            $attachments = NpcClassGrimoire::resolveFromSpellIds($npc, $ids);
        }

        if (isset($validated['slots']) && is_array($validated['slots'])) {
            $this->assertPublicMayLinkLibraryChildren(
                $npc,
                'spells',
                array_map(static fn (array $row): int => (int) $row['spell_id'], $attachments),
            );
        }

        $career = NpcCareer::fromArray(is_array($npc->career) ? $npc->career : null)
            ->withClassSpellSlots($attachments);
        $progression = app(SpecializationProgressionCatalog::class)->forSpecialization($npc->specialization);
        NpcCareerValidator::validate($career, $npc->breed_id !== null ? (int) $npc->breed_id : null, $progression);
        $npc->career = $career->toArray();
        $npc->save();
        app(NpcCareerApplier::class)->apply($npc);

        return redirect()->back()
            ->with('success', 'Grimoire du PNJ mis à jour.');
    }

    /**
     * Choix de scores, points ou trait, pour l’édition Full.
     */
    public function careerAbilities(Request $request, Npc $npc, NpcCareerAbilityMutator $mutator): JsonResponse
    {
        $this->authorize('update', $npc);

        return response()->json($mutator->show($npc));
    }

    /**
     * Enregistre les choix de caractéristiques de carrière. Réponse JSON.
     */
    public function updateCareerAbilities(
        UpdateNpcCareerAbilitiesRequest $request,
        Npc $npc,
        NpcCareerAbilityMutator $mutator,
    ): JsonResponse {
        $this->authorize('update', $npc);
        $npc->loadMissing('creature');
        $lifeDice = app(CreatureLifeDiceSheetService::class);
        $beforeLife = $npc->creature !== null ? $lifeDice->snapshot($npc->creature, 'npc') : null;
        $mutator->apply($npc, $request->validated());
        $npc->refresh();
        $npc->load($this->npcShowRelations($request));
        $viewer = $request->user();
        $afterLife = $npc->creature !== null ? $lifeDice->snapshot($npc->creature, 'npc') : null;

        return response()->json([
            'ok' => true,
            'message' => 'Choix de carrière enregistrés.',
            'career_sheet' => app(NpcCareerSheet::class)->forNpc(
                $npc,
                $viewer,
                $viewer?->can('update', $npc) === true,
            ),
            'creature_traits' => CreatureTraitResource::collection($npc->creature?->creatureTraits ?? [])->resolve($request),
            'choices' => $mutator->show($npc),
            'vita_catchup' => ($beforeLife !== null && $afterLife !== null)
                ? $lifeDice->catchUp($beforeLife, $afterLife)
                : null,
        ]);
    }

    /**
     * État d’une caractéristique pour le modal Full.
     */
    public function characteristic(
        ShowCreatureSheetCharacteristicRequest $request,
        Npc $npc,
        CreatureSheetCharacteristicMutator $mutator,
    ): JsonResponse {
        $this->authorize('update', $npc);
        $npc->loadMissing(['creature', 'breed']);
        if ($npc->creature === null) {
            abort(404);
        }

        return response()->json($mutator->show(
            $npc->creature,
            (string) $request->validated('column'),
            'npc',
            null,
            $npc,
        ));
    }

    /**
     * Bonus, formule ou total forcé depuis la fiche Full. Réponse JSON.
     */
    public function updateCharacteristic(
        UpdateCreatureSheetCharacteristicRequest $request,
        Npc $npc,
        CreatureSheetCharacteristicMutator $mutator,
    ): JsonResponse {
        $this->authorize('update', $npc);
        $npc->loadMissing(['creature', 'breed']);
        if ($npc->creature === null) {
            abort(404);
        }
        $data = $request->validated();
        $lifeDice = app(CreatureLifeDiceSheetService::class);
        $beforeLife = $lifeDice->snapshot($npc->creature, 'npc');
        $mutator->apply(
            $npc->creature,
            (string) $data['column'],
            (string) $data['mode'],
            $data['value'] ?? null,
            'npc',
            $npc,
            null,
            $data['mastery'] ?? null,
            $data['save_mastery'] ?? null,
            $data['resistance_percent'] ?? null,
            (bool) ($data['reset_career'] ?? false),
        );
        $npc->refresh();
        $npc->load($this->npcShowRelations($request));
        $viewer = $request->user();
        $kind = ($data['mastery'] ?? null) !== null || ($data['save_mastery'] ?? null) !== null
            ? CreatureActionLog::KIND_SKILL
            : CreatureActionLog::KIND_SHEET;
        app(CreatureActionLogService::class)->record(
            $npc->creature,
            $viewer,
            $kind,
            'Caractéristique '.$data['column'].' mise à jour.',
            [
                'column' => $data['column'],
                'mode' => $data['mode'],
                'value' => $data['value'] ?? null,
                'mastery' => $data['mastery'] ?? null,
                'save_mastery' => $data['save_mastery'] ?? null,
                'reset_career' => (bool) ($data['reset_career'] ?? false),
            ],
        );

        $afterLife = $lifeDice->snapshot($npc->creature->fresh(), 'npc');

        return response()->json([
            'ok' => true,
            'message' => ! empty($data['reset_career'])
                ? 'Choix de carrière réinitialisé.'
                : 'Caractéristique mise à jour.',
            'characteristic' => $mutator->show($npc->creature->fresh(), (string) $data['column'], 'npc', null, $npc),
            'career_sheet' => app(NpcCareerSheet::class)->forNpc(
                $npc,
                $viewer,
                $viewer?->can('update', $npc) === true,
            ),
            'vita_catchup' => $lifeDice->catchUp($beforeLife, $afterLife),
        ]);
    }

    /**
     * Applique le calculateur de PV (part des dés + dé) depuis la fiche Full.
     */
    public function updateLifeDice(
        UpdateCreatureLifeDiceRequest $request,
        Npc $npc,
        CreatureLifeDiceSheetService $lifeDice,
        CreatureSheetCharacteristicMutator $mutator,
    ): JsonResponse {
        $this->authorize('update', $npc);
        $npc->loadMissing(['creature', 'breed']);
        if ($npc->creature === null) {
            abort(404);
        }
        $lifeDice->apply($npc->creature, $request->validated(), $npc, null);
        $npc->refresh();
        $npc->load($this->npcShowRelations($request));
        app(CreatureActionLogService::class)->record(
            $npc->creature,
            $request->user(),
            CreatureActionLog::KIND_SHEET,
            'Dés de vie mis à jour.',
            $request->validated(),
        );

        return response()->json([
            'ok' => true,
            'message' => 'Points de vie mis à jour.',
            'characteristic' => $mutator->show($npc->creature->fresh(), 'life', 'npc', null, $npc),
            'life_dice' => $npc->creature?->life_dice,
            'life_dice_total' => $npc->creature?->life_dice_total,
        ]);
    }

    /**
     * Recalcule les PV après un gain rétroactif de Vitalité.
     */
    public function recalculateLife(
        RecalculateCreatureLifeRequest $request,
        Npc $npc,
        CreatureLifeDiceSheetService $lifeDice,
        CreatureSheetCharacteristicMutator $mutator,
    ): JsonResponse {
        $this->authorize('update', $npc);
        $npc->loadMissing('creature');
        if ($npc->creature === null) {
            abort(404);
        }
        $hpDelta = (int) $request->validated('hp_delta');
        $lifeDice->recalculate($npc->creature, $hpDelta);
        $npc->refresh();
        app(CreatureActionLogService::class)->record(
            $npc->creature,
            $request->user(),
            CreatureActionLog::KIND_SHEET,
            'PV recalculés après Vitalité (+'.$hpDelta.').',
            ['hp_delta' => $hpDelta],
        );

        return response()->json([
            'ok' => true,
            'message' => 'Points de vie recalculés.',
            'hp_delta' => $hpDelta,
            'characteristic' => $mutator->show($npc->creature->fresh(), 'life', 'npc', null, $npc->fresh(['creature', 'breed'])),
        ]);
    }

    /**
     * Variante, ajout ou retrait depuis la fiche Full. Réponse JSON, sans rechargement.
     */
    public function updateGrimoire(Request $request, Npc $npc, NpcGrimoireMutator $mutator, NpcGrimoirePresenter $presenter): JsonResponse
    {
        $this->authorize('update', $npc);
        $message = $mutator->apply($npc, $request);
        $npc->refresh();
        $npc->load($this->npcShowRelations($request));
        $viewer = $request->user();
        if ($npc->creature !== null) {
            app(CreatureActionLogService::class)->record(
                $npc->creature,
                $viewer,
                $this->grimoireLogKind((string) $request->input('action', '')),
                $message,
                ['action' => $request->input('action')],
            );
        }

        return response()->json([
            'ok' => true,
            'message' => $message,
            'grimoire' => $presenter->forNpc($npc, $request),
            'career_sheet' => app(NpcCareerSheet::class)->forNpc(
                $npc,
                $viewer,
                $viewer?->can('update', $npc) === true,
            ),
            'spells' => SpellResource::collection($npc->spells)->resolve($request),
        ]);
    }

    /**
     * Slots, ajouts et retraits de maîtrises depuis la fiche Full. Réponse JSON.
     */
    public function updateMasteries(Request $request, Npc $npc, NpcMasteryMutator $mutator): JsonResponse
    {
        $this->authorize('update', $npc);
        $message = $mutator->apply($npc, $request);
        $npc->refresh();
        $npc->load($this->npcShowRelations($request));
        $viewer = $request->user();
        if ($npc->creature !== null) {
            app(CreatureActionLogService::class)->record(
                $npc->creature,
                $viewer,
                CreatureActionLog::KIND_SKILL,
                $message,
                ['action' => $request->input('action')],
            );
        }

        return response()->json([
            'ok' => true,
            'message' => $message,
            'career_sheet' => app(NpcCareerSheet::class)->forNpc(
                $npc,
                $viewer,
                $viewer?->can('update', $npc) === true,
            ),
            'languages' => LanguageResource::collection($npc->languages)->resolve($request),
            'creature_traits' => CreatureTraitResource::collection($npc->creature?->creatureTraits ?? [])->resolve($request),
        ]);
    }

    public function updateItems(Request $request, Npc $npc, CreatureEquipmentKit $kit): RedirectResponse
    {
        $this->authorize('update', $npc);
        $creature = $npc->creature;
        if (! $creature) {
            return redirect()->back()
                ->withErrors(['items' => 'Ce PNJ n’a pas de créature associée.']);
        }

        $request->validate([
            'items' => 'array',
            'items.*' => 'integer|exists:items,id',
        ]);

        $ids = array_values(array_unique(array_map('intval', $request->input('items', []))));
        $this->assertPublicMayLinkLibraryChildren($npc, 'items', $ids);
        $kit->replaceWornKit($creature, $ids, true);
        $kit->syncNpcPanoplies($npc);

        return redirect()->back()
            ->with('success', 'Équipement du PNJ mis à jour.');
    }

    /**
     * Ajoute une pièce à l’inventaire du PNJ.
     */
    public function possessItem(Request $request, Npc $npc, CreatureEquipmentKit $kit): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $npc);

        return $this->possessCreatureItem($request, $npc->creature, $kit, $npc);
    }

    /**
     * Équipe une pièce de l’inventaire.
     */
    public function equipItem(Request $request, Npc $npc, Item $item, CreatureEquipmentKit $kit): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $npc);

        return $this->equipCreatureItem($request, $npc->creature, $item, $kit, $npc);
    }

    /**
     * Déséquipe une pièce sans la retirer de l’inventaire.
     */
    public function unequipItem(Request $request, Npc $npc, Item $item, CreatureEquipmentKit $kit): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $npc);

        return $this->unequipCreatureItem($request, $npc->creature, $item, $kit, $npc);
    }

    /**
     * Ajuste la quantité d’une pièce de l’inventaire.
     */
    public function updateItemQuantity(Request $request, Npc $npc, Item $item, CreatureEquipmentKit $kit): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $npc);

        return $this->updateCreatureItemQuantity($request, $npc->creature, $item, $kit, $npc);
    }

    /**
     * Supprime une pièce de l’inventaire.
     */
    public function removeItem(Request $request, Npc $npc, Item $item, CreatureEquipmentKit $kit): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $npc);

        return $this->removeCreatureItem($request, $npc->creature, $item, $kit, $npc);
    }

    /**
     * Synchronise les consommables de la créature du PNJ (quantité pivot).
     */
    public function updateConsumables(Request $request, Npc $npc): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $npc);
        $creature = $npc->creature;
        if (! $creature) {
            return $this->kitMissingCreature($request, 'consumables', 'Ce PNJ n’a pas de créature associée.');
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

        $this->assertPublicMayLinkLibraryChildren($npc, 'consumables', array_keys($sync));
        $creature->consumables()->sync($sync);

        return $this->kitMutationResponse($request, $creature, $npc, 'Consommables du PNJ mis à jour.');
    }

    /**
     * Consomme une unité et pose les effets temporaires.
     */
    public function consumeConsumable(
        Request $request,
        Npc $npc,
        Consumable $consumable,
        CreatureTemporaryEffectService $effects,
    ): RedirectResponse|JsonResponse {
        $this->authorize('update', $npc);

        return $this->consumeCreatureConsumable($request, $npc->creature, $consumable, $effects, $npc);
    }

    /**
     * Liste les consommables de soin disponibles pour un repos court.
     */
    public function restOptions(Npc $npc, CreatureRestService $rest): JsonResponse
    {
        $this->authorize('update', $npc);
        $creature = $npc->creature;
        if ($creature === null) {
            abort(404);
        }

        return response()->json([
            'ok' => true,
            'hit_dice' => $rest->hitDiceCount($creature),
            'consumables' => $rest->healingConsumables($creature, request()->user()),
        ]);
    }

    /**
     * Applique un repos court ou long : soins consommés, jets, effets terminés.
     */
    public function rest(
        RestNpcRequest $request,
        Npc $npc,
        CreatureRestService $rest,
        CreatureActionLogService $logs,
    ): JsonResponse {
        $creature = $npc->creature;
        if ($creature === null) {
            abort(404);
        }

        $kind = (string) $request->validated('kind');
        $consumables = $request->validated('consumables') ?? [];
        $result = $rest->apply($creature, $kind, is_array($consumables) ? $consumables : [], $request->user());
        $label = $kind === CreatureRestService::KIND_LONG ? 'repos long' : 'repos court';
        $summary = 'A pris un '.$label.'.';
        if ($result['immediate_heal'] > 0) {
            $summary = 'A pris un '.$label.' : soin '.$result['immediate_heal'].'.';
        }
        $logs->record(
            $creature,
            $request->user(),
            CreatureActionLog::KIND_VITALS,
            $summary,
            [
                'kind' => $kind,
                'immediate_heal' => $result['immediate_heal'],
                'immediate_temp' => $result['immediate_temp'],
                'immediate_shield' => $result['immediate_shield'],
                'rolls' => $result['rolls'],
                'expired' => $result['expired'],
            ],
        );

        return response()->json([
            'ok' => true,
            'message' => $kind === CreatureRestService::KIND_LONG ? 'Repos long appliqué.' : 'Repos court appliqué.',
            ...app(CreatureKitSnapshot::class)->payload($creature, $npc, $request->user()),
            'temporary_effects' => $result['effects'],
            'immediate_heal' => $result['immediate_heal'],
            'immediate_temp' => $result['immediate_temp'],
            'immediate_shield' => $result['immediate_shield'],
            'rolls' => $result['rolls'],
            'expired' => $result['expired'],
            'kind' => $kind,
        ]);
    }

    /**
     * Pose un sort ou une capacité sur ce PNJ.
     */
    public function applyTemporaryEffect(
        Request $request,
        Npc $npc,
        CreatureTemporaryEffectService $effects,
    ): RedirectResponse|JsonResponse {
        $this->authorize('update', $npc);

        return $this->applyCreatureTemporaryEffect($request, $npc->creature, $effects, $npc);
    }

    /**
     * Retire un effet temporaire de ce PNJ.
     */
    public function removeTemporaryEffect(
        Request $request,
        Npc $npc,
        CreatureTemporaryEffect $temporaryEffect,
        CreatureTemporaryEffectService $effects,
    ): RedirectResponse|JsonResponse {
        $this->authorize('update', $npc);

        return $this->removeCreatureTemporaryEffect($request, $npc->creature, $temporaryEffect, $effects, $npc);
    }

    /**
     * Synchronise les ressources de l’inventaire du PNJ (quantité pivot).
     *
     * @param  Request  $request  Payload `{ resources: { [id]: { quantity: int } } }`
     * @param  Npc  $npc  PNJ dont la créature porte l’inventaire
     *
     * @example
     * PATCH /entities/npcs/38/resources  `{ "resources": { "12": { "quantity": 2 } } }`
     */
    public function updateResources(Request $request, Npc $npc): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $npc);
        $creature = $npc->creature;
        if (! $creature) {
            return $this->kitMissingCreature($request, 'resources', 'Ce PNJ n’a pas de créature associée.');
        }

        $request->validate([
            'resources' => ['nullable', 'array', 'max:100'],
            'resources.*' => ['array'],
            'resources.*.quantity' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ]);

        $sync = [];
        foreach ($request->input('resources', []) as $resourceId => $pivotData) {
            $resourceId = (int) $resourceId;
            if ($resourceId < 1 || ! is_array($pivotData)) {
                continue;
            }
            $quantity = (int) ($pivotData['quantity'] ?? 1);
            if ($quantity < 1) {
                continue;
            }
            $sync[$resourceId] = ['quantity' => $quantity];
        }

        if ($sync !== []) {
            $existing = Resource::query()->whereIn('id', array_keys($sync))->pluck('id')->all();
            $invalid = array_diff(array_keys($sync), $existing);
            if ($invalid !== []) {
                return $this->kitMissingCreature($request, 'resources', 'Certaines ressources n’existent pas.');
            }
        }

        $creature->resources()->sync($sync);

        return $this->kitMutationResponse($request, $creature, $npc, 'Ressources du PNJ mises à jour.');
    }

    public function delete(Request $request, Npc $npc, EntityDeletionService $deletionService): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);

        $deletionService->softDelete($npc, $actor);

        return redirect()
            ->route('entities.npcs.index')
            ->with('success', 'PNJ placé en corbeille.');
    }

    public function updatePanoplies(Request $request, Npc $npc): RedirectResponse
    {
        $this->authorize('update', $npc);

        $request->validate([
            'panoplies' => 'required|array',
            'panoplies.*' => 'exists:panoplies,id',
        ]);

        $previous = $npc->panoplies()->pluck('panoplies.id')->map(fn ($id): int => (int) $id)->all();
        $next = array_values(array_unique(array_map('intval', $request->panoplies)));
        $this->assertPublicMayLinkLibraryChildren($npc, 'panoplies', $next);
        $npc->panoplies()->sync($next);

        $kit = app(CreatureEquipmentKit::class);
        $equipper = app(NpcPanoplyEquipper::class);
        foreach (array_diff($next, $previous) as $panoplyId) {
            $panoply = Panoply::query()->find($panoplyId);
            if ($panoply !== null) {
                $equipper->equip($npc, $panoply);
            }
        }
        $creature = $npc->creature;
        if ($creature !== null) {
            foreach (array_diff($previous, $next) as $panoplyId) {
                $panoply = Panoply::query()->with('items')->find($panoplyId);
                if ($panoply === null) {
                    continue;
                }
                foreach ($panoply->items as $piece) {
                    $kit->unequip($creature, $piece);
                }
            }
            $kit->syncNpcPanoplies($npc->fresh() ?? $npc);
        }

        return redirect()->back()
            ->with('success', 'Panoplies du PNJ mises à jour avec succès.');
    }

    /**
     * Remplit le kit porté avec les pièces de la panoplie (emplacements couverts remplacés).
     */
    public function equipPanoply(
        Request $request,
        Npc $npc,
        Panoply $panoply,
        NpcPanoplyEquipper $equipper,
    ): RedirectResponse|JsonResponse {
        $this->authorize('update', $npc);
        $this->authorize('view', $panoply);
        $this->assertPublicMayLinkLibraryChildren($npc, 'panoplies', [(int) $panoply->id]);

        $result = $equipper->equip($npc, $panoply);

        $message = sprintf(
            'Panoplie « %s » équipée (%d pièce%s).',
            $panoply->name ?: '#'.$panoply->id,
            $result['equipped_count'],
            $result['equipped_count'] === 1 ? '' : 's'
        );
        if ($result['kept_count'] > 0) {
            $message .= sprintf(
                ' %d objet%s hors set conservé%s.',
                $result['kept_count'],
                $result['kept_count'] === 1 ? '' : 's',
                $result['kept_count'] === 1 ? '' : 's'
            );
        }

        return $this->kitMutationResponse($request, $npc->creature, $npc, $message);
    }

    public function updateScenarios(Request $request, Npc $npc): RedirectResponse
    {
        $this->authorize('update', $npc);

        $request->validate([
            'scenarios' => 'required|array',
            'scenarios.*' => 'exists:scenarios,id',
        ]);

        app(EntityLibraryAccessService::class)
            ->assertMayBindToPlayTable($npc, Scenario::class, (array) $request->scenarios, $request->user());

        $npc->scenarios()->sync($request->scenarios);

        return redirect()->back()
            ->with('success', 'Scénarios du PNJ mis à jour avec succès.');
    }

    public function updateCampaigns(Request $request, Npc $npc): RedirectResponse
    {
        $this->authorize('update', $npc);

        $request->validate([
            'campaigns' => 'required|array',
            'campaigns.*' => 'exists:campaigns,id',
        ]);

        app(EntityLibraryAccessService::class)
            ->assertMayBindToPlayTable($npc, Campaign::class, (array) $request->campaigns, $request->user());

        $npc->campaigns()->sync($request->campaigns);

        return redirect()->back()
            ->with('success', 'Campagnes du PNJ mises à jour avec succès.');
    }

    public function downloadPdf(?Npc $npc = null): Response
    {
        $ids = request()->get('ids');

        if (! empty($ids)) {
            if (is_string($ids)) {
                $ids = explode(',', $ids);
            }

            if (is_array($ids) && count($ids) > 0) {
                $this->authorize('viewAny', Npc::class);
                $npcs = Npc::query()
                    ->visibleToUser(request()->user())
                    ->whereIn('id', $ids)
                    ->get();

                $pdf = PdfService::generateForEntities($npcs, 'npc');
                $filename = 'npcs-'.now()->format('Y-m-d-His').'.pdf';

                return $pdf->download($filename);
            }
        }

        if (! $npc) {
            abort(404);
        }

        $this->authorize('view', $npc);

        $pdf = PdfService::generateForEntity($npc, 'npc');
        $filename = 'npc-'.$npc->id.'-'.now()->format('Y-m-d-His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Kind d’historique selon l’action du grimoire.
     *
     * @example
     * $this->grimoireLogKind('add_aptitude') // 'aptitude'
     */
    private function grimoireLogKind(string $action): string
    {
        if (str_contains($action, 'aptitude')) {
            return CreatureActionLog::KIND_APTITUDE;
        }
        if (str_contains($action, 'capability') || str_contains($action, 'capacity')) {
            return CreatureActionLog::KIND_CAPABILITY;
        }

        return CreatureActionLog::KIND_SPELL;
    }

    /**
     * Relations de la fiche lecture : classe / spé / sorts / stuff / traits filtrés `visibleToUser`.
     *
     * @return array<string, mixed>
     */
    private function npcShowRelations(Request $request): array
    {
        return [
            'creature' => fn ($q) => $q->with([
                'spells' => fn ($sq) => $sq
                    ->visibleToUser($request->user())
                    ->orderBy('name'),
                'creatureTraits' => fn ($tq) => $tq
                    ->visibleToUser($request->user())
                    ->orderBy('name'),
                'items' => fn ($iq) => $iq
                    ->visibleToUser($request->user())
                    ->orderBy('name')
                    ->with([
                        'itemType:id,name,dofusdb_type_id',
                        ...ItemPanoplyPayload::eagerLoad($request->user()),
                    ]),
                'consumables' => fn ($cq) => $cq
                    ->visibleToUser($request->user())
                    ->orderBy('name'),
                'resources' => fn ($rq) => $rq
                    ->visibleToUser($request->user())
                    ->orderBy('name'),
                'temporaryEffects.caster',
            ]),
            'spells' => fn ($sq) => $sq
                ->visibleToUser($request->user())
                ->orderBy('name')
                ->with([
                    'spellTypes',
                    'effects.degrees.effectSubEffects.subEffect',
                ]),
            'breed' => fn ($q) => $q->visibleToUser($request->user())->with('languages'),
            'specialization' => fn ($q) => $q->visibleToUser($request->user()),
            'languages',
            'panoplies' => fn ($q) => $q
                ->visibleToUser($request->user())
                ->with([
                    'items' => fn ($iq) => $iq
                        ->visibleToUser($request->user())
                        ->with(['itemType:id,name,dofusdb_type_id']),
                ]),
            'shop' => fn ($q) => $q->visibleToUser($request->user()),
            'scenarios' => fn ($q) => $q->visibleToUser($request->user()),
            'campaigns' => fn ($q) => $q->visibleToUser($request->user()),
        ];
    }
}
