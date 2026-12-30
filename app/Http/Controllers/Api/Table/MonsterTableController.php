<?php

namespace App\Http\Controllers\Api\Table;

use App\Enums\EntityState;
use App\Http\Controllers\Controller;
use App\Http\Resources\Entity\LanguageResource;
use App\Models\Entity\Creature;
use App\Models\Entity\Item;
use App\Models\Entity\Monster;
use App\Models\Entity\Spell;
use App\Models\Type\MonsterRace;
use App\Services\Effect\SpellNestedPreviewSerializer;
use App\Support\Creature\CreatureMasteryColumns;
use App\Support\Table\CreatureCatalogSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * MonsterTableController
 *
 * @description
 * Endpoint "Table v2" (TanStack Table) pour les monstres.
 * Retourne un `TableResponse` avec des cellules typées: `Cell{type,value,params}`.
 *
 * Contrat commun (utilisé par le moteur de recherche d'entités) :
 * - Paramètres acceptés :
 *   - `search` : recherche texte (id Dofus, nom de la créature, nom de la race)
 *   - `filters[size]`, `filters[is_boss]`, `filters[id]` (+ équivalents plats `size`, `is_boss`, `id`)
 *   - `limit` : nombre max de résultats (1..20000)
 *   - `sort` : colonne de tri (`id`, `size`, `is_boss`, `dofusdb_id`, `created_at`, `updated_at`, `name`)
 *   - `order` : `asc` ou `desc`
 *   - `format` : `cells` (défaut) ou `entities` (renvoie `entities[]`)
 *   - `whitelist` / `ids[]` : liste d'ids à inclure uniquement
 *   - `blacklist` / `exclude[]` : liste d'ids à exclure
 * - Réponse `format=entities` :
 *   - `entities[]` : monstre + créature (stats) + sorts liés (chips d’effets) + équipements allégés
 *   - `meta.entityType` = `monsters`
 *   - `meta.query` = paramètres réellement appliqués
 *   - `meta.capabilities` = droits de l'utilisateur courant
 *   - `meta.filterOptions` = options pour les filtres (taille, boss)
 */
class MonsterTableController extends Controller
{
    use InterpretsEntityTableFilters;
    use PaginatesEntityTable;

    public function __construct(
        private readonly SpellNestedPreviewSerializer $spellNestedPreviewSerializer,
    ) {}

    /**
     * Filtres monstres (colonnes propres + créature liée).
     *
     * @param  Builder<Monster>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyMonsterTableFilters(Builder $query, array $filters): void
    {
        $own = [
            'size' => ['size', 'int'],
            'is_boss' => ['is_boss', 'int'],
            'id' => ['id', 'int'],
            'monster_race_id' => ['monster_race_id', 'int'],
            'state' => ['state', 'string'],
        ];
        foreach ($own as $key => [$column, $cast]) {
            if ($this->hasFilterValue($filters, $key)) {
                $this->applyEqualityFilter($query, $column, $filters[$key], $cast);
            }
        }

        $creatureRange = [
            'creature_level' => 'level',
            'creature_life' => 'life',
            'creature_pa' => 'pa',
            'creature_pm' => 'pm',
            'creature_po' => 'po',
            'creature_ini' => 'ini',
            'creature_ca' => 'ca',
            'creature_strong' => 'strong',
            'creature_intel' => 'intel',
            'creature_agi' => 'agi',
            'creature_chance' => 'chance',
            'creature_vitality' => 'vitality',
            'creature_critical_hit' => 'critical_hit',
            'creature_failure_hit' => 'failure_hit',
            'creature_heal_bonus' => 'heal_bonus',
        ];
        foreach ($creatureRange as $key => $column) {
            if ($this->hasFilterValue($filters, $key)) {
                $this->applyRelationIntegerRangeFilter($query, 'creature', $column, $filters[$key]);
            }
        }

        if ($this->hasFilterValue($filters, 'creature_hostility')) {
            $this->applyRelationEqualityFilter($query, 'creature', 'hostility', $filters['creature_hostility'], 'int');
        }
    }

    /**
     * Tri monstres : {@see CreatureCatalogSort} (état → niveau → nom par défaut).
     *
     * @param  Builder<Monster>  $query
     */
    private function applyMonsterTableSort(Builder $query, Request $request): void
    {
        CreatureCatalogSort::apply(
            $query,
            $request,
            ['id', 'size', 'is_boss', 'boss_pa', 'dofusdb_id', 'monster_race_id', 'created_at', 'updated_at'],
            ['monster_race' => 'monster_race_id'],
        );
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Monster::class);

        // Mode de réponse:
        // - (default) "cells" : `rows[]` contient `cells` déjà prêtes à rendre.
        // - "entities" : renvoie `entities[]` (données brutes + meta) pour laisser le frontend générer les `cells`.
        //   Objectif : supporter une architecture "field descriptors" (Option B).
        $format = $request->filled('format') ? (string) $request->get('format') : 'cells';

        $filters = (array) ($request->input('filters', $request->input('filter', [])) ?? []);
        foreach (['size', 'is_boss', 'monster_race_id', 'creature_level', 'creature_hostility', 'state'] as $k) {
            if (! array_key_exists($k, $filters) && $request->has($k)) {
                $filters[$k] = $request->get($k);
            }
        }

        $search = $request->filled('search') ? (string) $request->get('search') : '';

        $sortsPayload = $request->input('sorts');
        $sort = (string) $request->get('sort', 'id');
        $order = (string) $request->get('order', 'desc');
        if (is_array($sortsPayload) && isset($sortsPayload[0]) && is_array($sortsPayload[0])) {
            $sort = (string) ($sortsPayload[0]['field'] ?? $sortsPayload[0]['column'] ?? $sort);
            $order = strtolower((string) ($sortsPayload[0]['dir'] ?? $sortsPayload[0]['order'] ?? $order));
        }
        if (! in_array($order, ['asc', 'desc'], true)) {
            $order = 'desc';
        }

        $query = Monster::query()
            ->visibleToUser($request->user());
        $this->applyLibraryTableScope($query, $request);
        $query

            ->with([
                'languages',
                'creature' => fn ($q) => $q
                    ->with([
                        'creatureTraits' => fn ($tq) => $tq
                            ->visibleToUser($request->user())
                            ->orderBy('name'),
                        // Sorts liés visibles du viewer : méta + chips d’effets (vue minimale), sans dump de l’arbre.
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
                            ->with(['itemType:id,name,dofusdb_type_id']),
                        'capabilities' => fn ($cq) => $cq
                            ->visibleToUser($request->user())
                            ->orderBy('level')
                            ->orderBy('name')
                            ->with(['degrees' => fn ($dq) => $dq->select(['id', 'capability_id', 'position', 'required_level'])->orderBy('position')]),
                        'aptitudes' => fn ($aq) => $aq
                            ->visibleToUser($request->user())
                            ->orderBy('name'),
                        'consumables' => fn ($cq) => $cq->visibleToUser($request->user())->orderBy('name'),
                        'resources' => fn ($rq) => $rq->visibleToUser($request->user())->orderBy('name'),
                    ])
                    ->withCount(['resources', 'items', 'consumables']),
                'monsterRace',
            ])
            ->withCount(['spellInvocations', 'campaigns', 'scenarios']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('dofusdb_id', 'like', "%{$search}%")
                    ->orWhere('official_id', 'like', "%{$search}%")
                    ->orWhereHas('creature', fn ($qq) => $qq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('monsterRace', fn ($qq) => $qq->where('name', 'like', "%{$search}%"));
            });
        }

        $this->applyMonsterTableFilters($query, $filters);
        $this->applyMonsterTableSort($query, $request);
        $this->applyEntityTableIdList($query, $request);

        $pageResult = $this->paginateEntityTable($query, $request);
        $rows = $pageResult['rows'];
        $limit = $pageResult['limit'];
        $page = $pageResult['page'];
        $pagination = $pageResult['pagination'];

        $capabilities = [
            'viewAny' => Gate::allows('viewAny', Monster::class),
            'createAny' => Gate::allows('createAny', Monster::class),
            'updateAny' => Gate::allows('updateAny', Monster::class),
            'deleteAny' => Gate::allows('deleteAny', Monster::class),
            'manageAny' => Gate::allows('manageAny', Monster::class),
        ];

        $monsterRaceOptions = MonsterRace::query()
            ->select(['id', 'name', 'show_in_catalog'])
            ->orderBy('name')
            ->get()
            ->map(fn (MonsterRace $race) => [
                'value' => (string) $race->id,
                'label' => (string) $race->name,
                'show_in_catalog' => (bool) $race->show_in_catalog,
            ])
            ->values()
            ->all();

        $creatureHostilityOptions = [
            ['value' => '0', 'label' => 'Amical'],
            ['value' => '1', 'label' => 'Curieux'],
            ['value' => '2', 'label' => 'Neutre'],
            ['value' => '3', 'label' => 'Hostile'],
            ['value' => '4', 'label' => 'Agressif'],
        ];
        $creatureStateOptions = EntityState::options();
        $visibleMonsters = Monster::query()->visibleToUser($request->user());
        $this->applyLibraryTableScope($visibleMonsters, $request);
        $filterOptions = [
            'size' => collect(Monster::SIZE)->map(fn ($label, $value) => ['value' => (string) $value, 'label' => (string) $label])->values()->all(),
            'is_boss' => [
                ['value' => '1', 'label' => 'Oui'],
                ['value' => '0', 'label' => 'Non'],
            ],
            'monster_race_id' => $monsterRaceOptions,
            'creature_level' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'level', 1, 200),
            'creature_life' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'life', 0, 500),
            'creature_pa' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'pa', 0, 20),
            'creature_pm' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'pm', 0, 20),
            'creature_po' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'po', 0, 20),
            'creature_ini' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'ini', 0, 200),
            'creature_ca' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'ca', 0, 50),
            'creature_strong' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'strong', 0, 400),
            'creature_intel' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'intel', 0, 400),
            'creature_agi' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'agi', 0, 400),
            'creature_chance' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'chance', 0, 400),
            'creature_vitality' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'vitality', 0, 400),
            'creature_critical_hit' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'critical_hit', 0, 50),
            'creature_failure_hit' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'failure_hit', 0, 50),
            'creature_heal_bonus' => $this->relatedIntegerColumnBounds($visibleMonsters, 'creature_id', Creature::class, 'heal_bonus', 0, 50),
            'creature_hostility' => $creatureHostilityOptions,
            'state' => $creatureStateOptions,
        ];

        $dofusdbLinksByName = $this->dofusdbLinksByCreatureName($rows);

        // Mode "entities" : retourner les entités brutes (monstre + créature complète pour le tableau)
        if ($format === 'entities') {
            $viewer = $request->user();
            $entities = $rows->map(function (Monster $m) use ($request, $viewer, $dofusdbLinksByName) {
                $creature = null;
                if ($m->creature) {
                    $c = $m->creature;
                    $creature = [
                        'id' => $c->id,
                        'name' => $c->name,
                        'description' => $c->description,
                        'level' => $c->level,
                        'life' => $c->life,
                        'life_dice' => $c->life_dice,
                        'life_dice_total' => $c->life_dice_total,
                        'pa' => $c->pa,
                        'pm' => $c->pm,
                        'po' => $c->po,
                        'ini' => $c->ini,
                        'ca' => $c->ca,
                        'touch' => $c->touch,
                        'invocation' => $c->invocation,
                        'dodge_pa' => $c->dodge_pa,
                        'dodge_pm' => $c->dodge_pm,
                        'fuite' => $c->fuite,
                        'tacle' => $c->tacle,
                        'vitality' => $c->vitality,
                        'sagesse' => $c->sagesse,
                        'strong' => $c->strong,
                        'intel' => $c->intel,
                        'agi' => $c->agi,
                        'chance' => $c->chance,
                        'hostility' => $c->hostility,
                        'location' => $c->location,
                        'image' => $c->image,
                        'created_by' => $c->created_by,
                        'state' => $c->state,
                        'other_info' => $c->other_info,
                        'kamas' => $c->kamas,
                        'drop_' => $c->drop_,
                        'other_item' => $c->other_item,
                        'other_consumable' => $c->other_consumable,
                        'other_resource' => $c->other_resource,
                        'other_spell' => $c->other_spell,
                        'do_fixe_neutre' => $c->do_fixe_neutre,
                        'do_fixe_terre' => $c->do_fixe_terre,
                        'do_fixe_feu' => $c->do_fixe_feu,
                        'do_fixe_air' => $c->do_fixe_air,
                        'do_fixe_eau' => $c->do_fixe_eau,
                        'do_fixe_multiple' => $c->do_fixe_multiple,
                        'res_fixe_neutre' => $c->res_fixe_neutre,
                        'res_fixe_terre' => $c->res_fixe_terre,
                        'res_fixe_feu' => $c->res_fixe_feu,
                        'res_fixe_air' => $c->res_fixe_air,
                        'res_fixe_eau' => $c->res_fixe_eau,
                        'res_neutre' => $c->res_neutre,
                        'res_terre' => $c->res_terre,
                        'res_feu' => $c->res_feu,
                        'res_air' => $c->res_air,
                        'res_eau' => $c->res_eau,
                        'critical_hit' => $c->critical_hit ?? 0,
                        'failure_hit' => $c->failure_hit ?? 0,
                        'heal_bonus' => $c->heal_bonus ?? 0,
                        'save_vitality_bonus' => $c->save_vitality_bonus ?? 0,
                        'save_wisdom_bonus' => $c->save_wisdom_bonus ?? 0,
                        'save_strength_bonus' => $c->save_strength_bonus ?? 0,
                        'save_intelligence_bonus' => $c->save_intelligence_bonus ?? 0,
                        'save_chance_bonus' => $c->save_chance_bonus ?? 0,
                        'save_agility_bonus' => $c->save_agility_bonus ?? 0,
                        'save_vitality_mastery' => $c->save_vitality_mastery ?? 0,
                        'save_wisdom_mastery' => $c->save_wisdom_mastery ?? 0,
                        'save_strength_mastery' => $c->save_strength_mastery ?? 0,
                        'save_intelligence_mastery' => $c->save_intelligence_mastery ?? 0,
                        'save_chance_mastery' => $c->save_chance_mastery ?? 0,
                        'save_agility_mastery' => $c->save_agility_mastery ?? 0,
                        ...CreatureMasteryColumns::extractFrom($c),
                        'spells' => $c->relationLoaded('spells')
                            ? $c->spells
                                ->map(fn (Spell $s) => $this->spellNestedPreviewSerializer->serialize($s))
                                ->values()
                                ->all()
                            : [],
                        'items' => $c->relationLoaded('items')
                            ? $c->items->map(fn (Item $item) => [
                                'id' => $item->id,
                                'name' => $item->name,
                                'description' => $item->description,
                                'level' => $item->level,
                                'image' => $item->image,
                                'rarity' => $item->rarity,
                                'bonus' => $item->bonus,
                                'item_type_id' => $item->item_type_id,
                                'itemType' => $item->relationLoaded('itemType') && $item->itemType
                                    ? [
                                        'id' => $item->itemType->id,
                                        'name' => $item->itemType->name,
                                        'dofusdb_type_id' => $item->itemType->dofusdb_type_id,
                                    ]
                                    : null,
                                'pivot' => [
                                    'quantity' => $item->pivot->quantity ?? 1,
                                    'equipped' => (bool) ($item->pivot->equipped ?? true),
                                    'slot' => $item->pivot->slot ?? null,
                                    'slot_index' => (int) ($item->pivot->slot_index ?? 0),
                                ],
                            ])->values()->all()
                            : [],
                        'capabilities' => $c->relationLoaded('capabilities')
                            ? $c->capabilities->map(fn ($cap) => [
                                'id' => $cap->id,
                                'name' => $cap->name,
                                'level' => $cap->level,
                                'image' => $cap->image,
                                'is_passive' => (bool) $cap->is_passive,
                                'element' => $cap->element,
                                'degrees' => $cap->relationLoaded('degrees')
                                    ? $cap->degrees->map(fn ($d) => [
                                        'id' => $d->id,
                                        'position' => $d->position,
                                        'required_level' => $d->required_level,
                                    ])->values()->all()
                                    : [],
                            ])->values()->all()
                            : [],
                        'aptitudes' => $c->relationLoaded('aptitudes')
                            ? $c->aptitudes->map(fn ($apt) => [
                                'id' => $apt->id,
                                'name' => $apt->name,
                                'image' => $apt->image,
                            ])->values()->all()
                            : [],
                        'consumables' => $c->relationLoaded('consumables')
                            ? $c->consumables->map(fn ($cons) => [
                                'id' => $cons->id,
                                'name' => $cons->name,
                                'level' => $cons->level,
                                'image' => $cons->image,
                                'rarity' => $cons->rarity,
                                'pivot' => ['quantity' => $cons->pivot->quantity ?? 1],
                            ])->values()->all()
                            : [],
                        'resources' => $c->relationLoaded('resources')
                            ? $c->resources->map(fn ($res) => [
                                'id' => $res->id,
                                'name' => $res->name,
                                'level' => $res->level,
                                'image' => $res->image,
                                'rarity' => $res->rarity,
                                'pivot' => [
                                    'quantity' => $res->pivot->quantity ?? '1',
                                    'drop_rate' => $res->pivot->drop_rate ?? null,
                                ],
                            ])->values()->all()
                            : [],
                        'creatureTraits' => $c->relationLoaded('creatureTraits')
                            ? $c->creatureTraits->map(fn ($t) => [
                                'id' => $t->id,
                                'name' => $t->name,
                                'description' => $t->description,
                                'image' => $t->image ?? null,
                            ])->values()->all()
                            : [],
                    ];
                }

                return [
                    'id' => $m->id,
                    'creature_id' => $m->creature_id,
                    'official_id' => $m->official_id,
                    'dofusdb_id' => $m->dofusdb_id,
                    'dofusdb_link_id' => $this->dofusdbLinkIdFor($m, $dofusdbLinksByName),
                    'dofus_version' => $m->dofus_version,
                    'auto_update' => (bool) $m->auto_update,
                    'size' => $m->size,
                    'is_boss' => (int) ($m->is_boss ?? 0),
                    'boss_pa' => $m->boss_pa,
                    'monster_race_id' => $m->monster_race_id,
                    'life_formula' => $m->life_formula,
                    'state' => $m->state,
                    'read_level' => $m->read_level,
                    'write_level' => $m->write_level,
                    'can' => [
                        'update' => $viewer ? $viewer->can('update', $m) : false,
                        'publish' => $viewer ? $viewer->can('publish', $m) : false,
                        'delete' => $viewer ? $viewer->can('delete', $m) : false,
                        'view' => $viewer ? $viewer->can('view', $m) : true,
                    ],
                    'creature' => $creature,
                    'monsterRace' => $m->monsterRace ? [
                        'id' => $m->monsterRace->id,
                        'name' => $m->monsterRace->name,
                    ] : null,
                    'spell_invocations_count' => (int) ($m->spell_invocations_count ?? 0),
                    'resources_count' => (int) ($m->creature?->resources_count ?? 0),
                    'items_count' => (int) ($m->creature?->items_count ?? 0),
                    'consumables_count' => (int) ($m->creature?->consumables_count ?? 0),
                    'campaigns_count' => (int) ($m->campaigns_count ?? 0),
                    'scenarios_count' => (int) ($m->scenarios_count ?? 0),
                    'languages' => LanguageResource::collection($m->languages)->resolve($request),
                    'created_at' => $m->created_at?->toISOString(),
                    'updated_at' => $m->updated_at?->toISOString(),
                ];
            })->values()->all();

            return response()->json([
                'meta' => [
                    'entityType' => 'monsters',
                    'query' => [
                        'search' => $search,
                        'filters' => $filters,
                        'sort' => $sort,
                        'order' => $order,
                        'limit' => $limit,
                        'page' => $page,
                    ],
                    'capabilities' => $capabilities,
                    'filterOptions' => $filterOptions,
                    'pagination' => $pagination,
                    'format' => 'entities',
                ],
                'entities' => $entities,
            ]);
        }

        $tableRows = $rows->map(function (Monster $m) use ($request, $dofusdbLinksByName) {
            $showHref = route('entities.monsters.show', $m->id);
            $creatureName = $m->creature?->name ?? '-';
            $raceName = $m->monsterRace?->name ?? '-';

            $createdAtLabel = $m->created_at ? $m->created_at->format('d/m/Y H:i') : '-';
            $createdAtSort = $m->created_at ? $m->created_at->getTimestamp() : 0;
            $updatedAtLabel = $m->updated_at ? $m->updated_at->format('d/m/Y H:i') : '-';
            $updatedAtSort = $m->updated_at ? $m->updated_at->getTimestamp() : 0;

            $sizeLabel = Monster::SIZE[$m->size] ?? (string) $m->size;
            $isBoss = ((int) ($m->is_boss ?? 0)) === 1;
            $paNumber = is_numeric($m->boss_pa) ? (int) $m->boss_pa : 0;
            $bossLabel = 'Non';
            if ($isBoss) {
                $bossLabel = $paNumber > 0 ? 'Boss +'.$paNumber : 'Boss';
            }
            $bossTooltip = $isBoss
                ? 'Boss : PA légendaires utilisables entre deux tours d\'autres créatures, autant que le pool restant, en plus du tour. Le pool se recharge à la fin du tour du boss.'
                : '';

            return [
                'id' => $m->id,
                'cells' => [
                    'creature_name' => [
                        'type' => 'route',
                        'value' => $creatureName,
                        'params' => [
                            'href' => $showHref,
                            'searchValue' => $creatureName,
                            'sortValue' => $creatureName,
                        ],
                    ],
                    'monster_race' => [
                        'type' => 'text',
                        'value' => $raceName,
                        'params' => [
                            'searchValue' => $raceName,
                            'sortValue' => $raceName,
                        ],
                    ],
                    'size' => [
                        'type' => 'text',
                        'value' => $sizeLabel,
                        'params' => [
                            'filterValue' => (string) ($m->size ?? ''),
                            'sortValue' => (int) ($m->size ?? 0),
                        ],
                    ],
                    'is_boss' => [
                        'type' => 'badge',
                        'value' => $bossLabel,
                        'params' => [
                            'color' => $isBoss ? 'error' : 'base',
                            'filterValue' => (string) ((int) ($m->is_boss ?? 0)),
                            'sortValue' => $isBoss ? $paNumber + 1 : 0,
                            'tooltip' => $bossTooltip,
                        ],
                    ],
                    'dofusdb_id' => [
                        'type' => 'text',
                        'value' => $m->dofusdb_id ?: '-',
                        'params' => [
                            'sortValue' => $m->dofusdb_id ?? 0,
                            'searchValue' => (string) ($m->dofusdb_id ?? ''),
                        ],
                    ],
                    'creature_image' => [
                        'type' => 'image',
                        'value' => $m->creature?->image ?: '',
                        'params' => [
                            'sortValue' => $m->creature?->image ? 1 : 0,
                            'searchValue' => '',
                            'alt' => $creatureName,
                        ],
                    ],
                    'created_at' => [
                        'type' => 'text',
                        'value' => $createdAtLabel,
                        'params' => [
                            'sortValue' => $createdAtSort,
                            'searchValue' => $createdAtLabel,
                        ],
                    ],
                    'updated_at' => [
                        'type' => 'text',
                        'value' => $updatedAtLabel,
                        'params' => [
                            'sortValue' => $updatedAtSort,
                            'searchValue' => $updatedAtLabel,
                        ],
                    ],
                ],
                'rowParams' => [
                    'entity' => [
                        'id' => $m->id,
                        'creature_id' => $m->creature_id,
                        'official_id' => $m->official_id,
                        'dofusdb_id' => $m->dofusdb_id,
                        'dofusdb_link_id' => $this->dofusdbLinkIdFor($m, $dofusdbLinksByName),
                        'dofus_version' => $m->dofus_version,
                        'auto_update' => (bool) $m->auto_update,
                        'size' => $m->size,
                        'is_boss' => (int) ($m->is_boss ?? 0),
                        'boss_pa' => $m->boss_pa,
                        'monster_race_id' => $m->monster_race_id,
                        'creature' => $m->creature ? [
                            'id' => $m->creature->id,
                            'name' => $m->creature->name,
                            'level' => $m->creature->level,
                            'image' => $m->creature->image,
                            'creatureTraits' => $m->creature->relationLoaded('creatureTraits')
                                ? $m->creature->creatureTraits->map(fn ($t) => [
                                    'id' => $t->id,
                                    'name' => $t->name,
                                    'description' => $t->description,
                                ])->values()->all()
                                : [],
                            'spells' => $m->creature->relationLoaded('spells')
                                ? $m->creature->spells
                                    ->map(fn (Spell $s) => $this->spellNestedPreviewSerializer->serialize($s))
                                    ->values()
                                    ->all()
                                : [],
                            'capabilities' => $m->creature->relationLoaded('capabilities')
                                ? $m->creature->capabilities->map(fn ($cap) => [
                                    'id' => $cap->id,
                                    'name' => $cap->name,
                                    'level' => $cap->level,
                                    'image' => $cap->image,
                                    'is_passive' => (bool) $cap->is_passive,
                                    'element' => $cap->element,
                                    'degrees' => $cap->relationLoaded('degrees')
                                        ? $cap->degrees->map(fn ($d) => [
                                            'id' => $d->id,
                                            'position' => $d->position,
                                            'required_level' => $d->required_level,
                                        ])->values()->all()
                                        : [],
                                ])->values()->all()
                                : [],
                            'aptitudes' => $m->creature->relationLoaded('aptitudes')
                                ? $m->creature->aptitudes->map(fn ($apt) => [
                                    'id' => $apt->id,
                                    'name' => $apt->name,
                                    'image' => $apt->image,
                                ])->values()->all()
                                : [],
                        ] : null,
                        'monsterRace' => $m->monsterRace ? [
                            'id' => $m->monsterRace->id,
                            'name' => $m->monsterRace->name,
                        ] : null,
                        'spell_invocations_count' => (int) ($m->spell_invocations_count ?? 0),
                        'resources_count' => (int) ($m->creature?->resources_count ?? 0),
                        'items_count' => (int) ($m->creature?->items_count ?? 0),
                        'consumables_count' => (int) ($m->creature?->consumables_count ?? 0),
                        'campaigns_count' => (int) ($m->campaigns_count ?? 0),
                        'scenarios_count' => (int) ($m->scenarios_count ?? 0),
                        'languages' => LanguageResource::collection($m->languages)->resolve($request),
                    ],
                ],
            ];
        })->values()->all();

        return response()->json([
            'meta' => [
                'entityType' => 'monsters',
                'query' => [
                    'search' => $search,
                    'filters' => $filters,
                    'sort' => $sort,
                    'order' => $order,
                    'limit' => $limit,
                    'page' => $page,
                ],
                'capabilities' => $capabilities,
                'filterOptions' => $filterOptions,
                'pagination' => $pagination,
            ],
            'rows' => $tableRows,
        ]);
    }

    /**
     * Id DofusDB d’une fiche du même nom, pour les fiches JDR qui n’en ont pas.
     *
     * Le plus petit id gagne s’il y a plusieurs homonymes scrapés.
     * La colonne `dofusdb_id` de la fiche JDR n’est pas modifiée.
     *
     * @param  iterable<Monster>  $monsters
     * @return array<string, string>
     */
    private function dofusdbLinksByCreatureName(iterable $monsters): array
    {
        $names = [];
        foreach ($monsters as $monster) {
            if (trim((string) ($monster->dofusdb_id ?? '')) !== '') {
                continue;
            }
            $name = trim((string) ($monster->creature?->name ?? ''));
            if ($name !== '') {
                $names[$name] = true;
            }
        }
        if ($names === []) {
            return [];
        }

        $map = [];
        $matches = Monster::query()
            ->whereNotNull('dofusdb_id')
            ->where('dofusdb_id', '!=', '')
            ->whereHas('creature', fn (Builder $query) => $query->whereIn('name', array_keys($names)))
            ->with('creature:id,name')
            ->orderBy('id')
            ->get(['id', 'dofusdb_id', 'creature_id']);

        foreach ($matches as $match) {
            $name = trim((string) ($match->creature?->name ?? ''));
            if ($name === '' || isset($map[$name])) {
                continue;
            }
            $map[$name] = (string) $match->dofusdb_id;
        }

        return $map;
    }

    /**
     * @param  array<string, string>  $byName
     */
    private function dofusdbLinkIdFor(Monster $monster, array $byName): ?string
    {
        $own = trim((string) ($monster->dofusdb_id ?? ''));
        if ($own !== '') {
            return $own;
        }
        $name = trim((string) ($monster->creature?->name ?? ''));

        return $name !== '' ? ($byName[$name] ?? null) : null;
    }
}
