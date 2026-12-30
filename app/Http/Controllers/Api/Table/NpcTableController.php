<?php

namespace App\Http\Controllers\Api\Table;

use App\Enums\EntityState;
use App\Http\Controllers\Controller;
use App\Http\Resources\Entity\LanguageResource;
use App\Models\Entity\Breed;
use App\Models\Entity\Creature;
use App\Models\Entity\Item;
use App\Models\Entity\Language;
use App\Models\Entity\Npc;
use App\Models\Entity\Panoply;
use App\Models\Entity\Specialization;
use App\Models\Entity\Spell;
use App\Services\Effect\SpellNestedPreviewSerializer;
use App\Support\Creature\CreatureComposableColumns;
use App\Support\Creature\CreatureMasteryColumns;
use App\Support\Npc\Career\NpcCareerSheet;
use App\Support\Npc\NpcCatalogSkillFilters;
use App\Support\Table\CreatureCatalogSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * NpcTableController
 *
 * @description
 * Endpoint "Table v2" (TanStack Table) pour les PNJ.
 * Retourne un `TableResponse` avec des cellules typées: `Cell{type,value,params}`.
 */
class NpcTableController extends Controller
{
    use InterpretsEntityTableFilters;
    use PaginatesEntityTable;

    public function __construct(
        private readonly SpellNestedPreviewSerializer $spellNestedPreviewSerializer,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Npc::class);

        // Mode de réponse:
        // - (default) "cells" : `rows[]` contient `cells` déjà prêtes à rendre.
        // - "entities" : renvoie `entities[]` (données brutes + meta) pour laisser le frontend générer les `cells`.
        //   Objectif : supporter une architecture "field descriptors" (Option B).
        $format = $request->filled('format') ? (string) $request->get('format') : 'cells';

        $filters = (array) ($request->input('filters', $request->input('filter', [])) ?? []);
        foreach (['breed_id', 'specialization_id', 'creature_level', 'state', 'size'] as $k) {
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

        $query = Npc::query()
            ->visibleToUser($request->user());
        $this->applyLibraryTableScope($query, $request);
        $query

            ->with([
                'languages',
                'breed' => fn ($q) => $q->visibleToUser($request->user())->with('capabilities'),
                'specialization' => fn ($q) => $q->visibleToUser($request->user())->with(['capabilities', 'aptitudes']),
                'panoplies' => fn ($q) => $q
                    ->visibleToUser($request->user())
                    ->orderBy('name')
                    ->select('panoplies.id', 'panoplies.name'),
                'spells' => fn ($sq) => $sq
                    ->visibleToUser($request->user())
                    ->orderBy('name')
                    ->with([
                        'spellTypes',
                        'effects.degrees.effectSubEffects.subEffect',
                    ]),
                'creature' => fn ($q) => $q->with([
                    'creatureTraits' => fn ($tq) => $tq
                        ->visibleToUser($request->user())
                        ->orderBy('name'),
                    'items' => fn ($iq) => $iq
                        ->visibleToUser($request->user())
                        ->orderBy('name')
                        ->with(['itemType:id,name,dofusdb_type_id']),
                    'consumables' => fn ($cq) => $cq
                        ->visibleToUser($request->user())
                        ->orderBy('name'),
                    'resources' => fn ($rq) => $rq
                        ->visibleToUser($request->user())
                        ->orderBy('name'),
                ]),
            ])
            ->withCount([
                'panoplies' => fn ($q) => $q->visibleToUser($request->user()),
                'campaigns' => fn ($q) => $q->visibleToUser($request->user()),
                'scenarios' => fn ($q) => $q->visibleToUser($request->user()),
            ])
            ->withExists(['shop' => fn ($q) => $q->visibleToUser($request->user())]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('official_id', 'like', "%{$search}%")
                    ->orWhereHas('creature', fn ($qq) => $qq
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%"))
                    ->orWhereHas('breed', fn ($qq) => $qq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('specialization', fn ($qq) => $qq->where('name', 'like', "%{$search}%"));
            });
        }

        $this->applyNpcTableFilters($query, $filters);

        $this->applyEntityTableIdList($query, $request);

        $this->applyNpcTableSort($query, $request);

        $pageResult = $this->paginateEntityTable($query, $request);
        $rows = $pageResult['rows'];
        $limit = $pageResult['limit'];
        $page = $pageResult['page'];
        $pagination = $pageResult['pagination'];

        $capabilities = [
            'viewAny' => Gate::allows('viewAny', Npc::class),
            'createAny' => Gate::allows('createAny', Npc::class),
            'updateAny' => Gate::allows('updateAny', Npc::class),
            'deleteAny' => Gate::allows('deleteAny', Npc::class),
            'manageAny' => Gate::allows('manageAny', Npc::class),
        ];

        $breedOptions = Breed::query()
            ->visibleToUser($request->user())
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get()
            ->map(fn ($b) => ['value' => (string) $b->id, 'label' => (string) $b->name])
            ->values()
            ->all();
        $specializationOptions = Specialization::query()
            ->visibleToUser($request->user())
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get()
            ->map(fn ($s) => ['value' => (string) $s->id, 'label' => (string) $s->name])
            ->values()
            ->all();
        $visibleNpcs = Npc::query()->visibleToUser($request->user());
        $this->applyLibraryTableScope($visibleNpcs, $request);
        $filterOptions = [
            'breed_id' => $breedOptions,
            'specialization_id' => $specializationOptions,
            'creature_level' => $this->relatedIntegerColumnBounds(
                $visibleNpcs,
                'creature_id',
                Creature::class,
                'level',
                1,
                200
            ),
            'creature_life' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'life', 0, 500),
            'creature_pa' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'pa', 0, 20),
            'creature_pm' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'pm', 0, 20),
            'creature_po' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'po', 0, 20),
            'creature_ini' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'ini', 0, 200),
            'creature_ca' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'ca', 0, 50),
            'creature_strong' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'strong', 0, 400),
            'creature_intel' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'intel', 0, 400),
            'creature_agi' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'agi', 0, 400),
            'creature_chance' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'chance', 0, 400),
            'creature_vitality' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'vitality', 0, 400),
            'creature_critical_hit' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'critical_hit', 0, 50),
            'creature_failure_hit' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'failure_hit', 0, 50),
            'creature_heal_bonus' => $this->relatedIntegerColumnBounds($visibleNpcs, 'creature_id', Creature::class, 'heal_bonus', 0, 50),
            'state' => EntityState::options(),
            'size' => Npc::query()
                ->visibleToUser($request->user())
                ->whereNotNull('size')
                ->where('size', '!=', '')
                ->distinct()
                ->orderBy('size')
                ->pluck('size')
                ->map(fn ($size) => [
                    'value' => (string) $size,
                    'label' => (string) $size,
                ])->values()->all(),
            'languages' => Language::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn ($language) => [
                    'value' => (string) $language->id,
                    'label' => (string) $language->name,
                ])->values()->all(),
        ];

        // Mode "entities" : retourner les entités brutes (créature complète pour colonnes résumé comme Monster)
        if ($format === 'entities') {
            $viewer = $request->user();
            $revealHidden = $viewer?->can('updateAny', Npc::class) === true;
            $careerSheets = app(NpcCareerSheet::class)->forMany($rows, $viewer, $revealHidden);
            $entities = $rows->map(function (Npc $n) use ($request, $careerSheets, $viewer) {
                $creature = null;
                if ($n->creature) {
                    $c = $n->creature;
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
                        'image' => $c->image ?: ($n->breed?->logo_male ?: $n->breed?->symbol_full ?: $n->breed?->icon),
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
                        ...CreatureMasteryColumns::extractFrom($c),
                        'spells' => $n->relationLoaded('spells')
                            ? $n->spells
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
                        'consumables' => $c->relationLoaded('consumables')
                            ? $c->consumables->map(fn ($consumable) => [
                                'id' => $consumable->id,
                                'name' => $consumable->name,
                                'description' => $consumable->description,
                                'level' => $consumable->level,
                                'image' => $consumable->image ?? null,
                                'pivot' => [
                                    'quantity' => $consumable->pivot->quantity ?? 1,
                                ],
                            ])->values()->all()
                            : [],
                        'resources' => $c->relationLoaded('resources')
                            ? $c->resources->map(fn ($resource) => [
                                'id' => $resource->id,
                                'name' => $resource->name,
                                'description' => $resource->description,
                                'level' => $resource->level,
                                'image' => $resource->image ?? null,
                                'pivot' => [
                                    'quantity' => $resource->pivot->quantity ?? 1,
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
                    'id' => $n->id,
                    'official_id' => $n->official_id,
                    'creature_id' => $n->creature_id,
                    'story' => $n->story,
                    'temperament' => $n->temperament,
                    'age' => $n->age,
                    'size' => $n->size,
                    'weight' => $n->weight,
                    'npc_role' => $n->npc_role,
                    'breed_id' => $n->breed_id,
                    'specialization_id' => $n->specialization_id,
                    'specialization_style' => $n->careerStyle(),
                    'career_sheet' => $careerSheets[(int) $n->id] ?? null,
                    'state' => $n->state,
                    'read_level' => $n->read_level,
                    'write_level' => $n->write_level,
                    'creature_level' => $n->creature?->level,
                    'creature_state' => $n->creature?->state,
                    'creature' => $creature,
                    'breed' => $n->breed ? [
                        'id' => $n->breed->id,
                        'name' => $n->breed->name,
                        'image' => $n->breed->image,
                        'icon' => $n->breed->icon,
                        'logo_male' => $n->breed->logo_male,
                        'logo_female' => $n->breed->logo_female,
                        'image_full_male' => $n->breed->image_full_male,
                        'image_full_female' => $n->breed->image_full_female,
                        'symbol_full' => $n->breed->symbol_full,
                        'life_dice' => $n->breed->life_dice,
                    ] : null,
                    'specialization' => $n->specialization ? [
                        'id' => $n->specialization->id,
                        'name' => $n->specialization->name,
                        'image' => $n->specialization->image,
                    ] : null,
                    'languages' => LanguageResource::collection($n->languages)->resolve($request),
                    'panoplies' => $n->relationLoaded('panoplies')
                        ? $n->panoplies->map(fn (Panoply $p) => [
                            'id' => $p->id,
                            'name' => $p->name,
                        ])->values()->all()
                        : [],
                    'panoplies_count' => (int) ($n->panoplies_count ?? 0),
                    'campaigns_count' => (int) ($n->campaigns_count ?? 0),
                    'scenarios_count' => (int) ($n->scenarios_count ?? 0),
                    'has_shop' => (bool) ($n->shop_exists ?? false),
                    'can' => [
                        'update' => $viewer ? $viewer->can('update', $n) : false,
                        'publish' => $viewer ? $viewer->can('publish', $n) : false,
                        'delete' => $viewer ? $viewer->can('delete', $n) : false,
                        'view' => $viewer ? $viewer->can('view', $n) : true,
                    ],
                    'created_at' => $n->created_at?->toISOString(),
                    'updated_at' => $n->updated_at?->toISOString(),
                ];
            })->values()->all();

            return response()->json([
                'meta' => [
                    'entityType' => 'npcs',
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

        $tableRows = $rows->map(function (Npc $n) {
            $showHref = route('entities.npcs.show', $n->id);
            $creatureName = $n->creature?->name ?? '-';
            $breedName = $n->breed?->name ?? '-';
            $specName = $n->specialization?->name ?? '-';

            $createdAtLabel = $n->created_at ? $n->created_at->format('d/m/Y H:i') : '-';
            $createdAtSort = $n->created_at ? $n->created_at->getTimestamp() : 0;
            $updatedAtLabel = $n->updated_at ? $n->updated_at->format('d/m/Y H:i') : '-';
            $updatedAtSort = $n->updated_at ? $n->updated_at->getTimestamp() : 0;

            return [
                'id' => $n->id,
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
                    'breed' => [
                        'type' => 'text',
                        'value' => $breedName,
                        'params' => [
                            'searchValue' => $breedName,
                            'sortValue' => $breedName,
                            'thumb' => $n->breed?->logo_male
                                ?: $n->breed?->symbol_full
                                ?: $n->breed?->image
                                ?: $n->breed?->icon,
                            'thumbAlt' => $breedName,
                        ],
                    ],
                    'specialization' => [
                        'type' => 'text',
                        'value' => $specName,
                        'params' => [
                            'searchValue' => $specName,
                            'sortValue' => $specName,
                            'thumb' => $n->specialization?->image,
                            'thumbAlt' => $specName,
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
                        'id' => $n->id,
                        'creature_id' => $n->creature_id,
                        'story' => $n->story,
                        'temperament' => $n->temperament,
                        'age' => $n->age,
                        'size' => $n->size,
                        'weight' => $n->weight,
                        'breed_id' => $n->breed_id,
                        'specialization_id' => $n->specialization_id,
                        'specialization_style' => $n->careerStyle(),
                        'creature' => $n->creature ? [
                            'id' => $n->creature->id,
                            'name' => $n->creature->name,
                        ] : null,
                        'breed' => $n->breed ? [
                            'id' => $n->breed->id,
                            'name' => $n->breed->name,
                            'image' => $n->breed->image,
                            'icon' => $n->breed->icon,
                            'logo_male' => $n->breed->logo_male,
                            'symbol_full' => $n->breed->symbol_full,
                        ] : null,
                        'specialization' => $n->specialization ? [
                            'id' => $n->specialization->id,
                            'name' => $n->specialization->name,
                            'image' => $n->specialization->image,
                        ] : null,
                        'panoplies_count' => (int) ($n->panoplies_count ?? 0),
                        'campaigns_count' => (int) ($n->campaigns_count ?? 0),
                        'scenarios_count' => (int) ($n->scenarios_count ?? 0),
                        'has_shop' => (bool) ($n->shop_exists ?? false),
                    ],
                ],
            ];
        })->values()->all();

        return response()->json([
            'meta' => [
                'entityType' => 'npcs',
                'query' => [
                    'search' => $search,
                    'filters' => $filters,
                    'sort' => $sort,
                    'order' => $order,
                    'limit' => $limit,
                ],
                'capabilities' => $capabilities,
                'filterOptions' => $filterOptions,
                'pagination' => $pagination,
            ],
            'rows' => $tableRows,
        ]);
    }

    /**
     * Filtres PNJ (colonnes propres + créature liée).
     *
     * @param  Builder<Npc>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyNpcTableFilters(Builder $query, array $filters): void
    {
        $own = [
            'size' => ['size', 'string'],
            'id' => ['id', 'int'],
            'breed_id' => ['breed_id', 'int'],
            'specialization_id' => ['specialization_id', 'int'],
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
        foreach (CreatureComposableColumns::COLUMNS as $column) {
            $key = 'creature_'.$column;
            if (! array_key_exists($key, $creatureRange)) {
                $creatureRange[$key] = $column;
            }
        }
        foreach ($creatureRange as $key => $column) {
            if ($this->hasFilterValue($filters, $key)) {
                $this->applyRelationIntegerRangeFilter($query, 'creature', $column, $filters[$key]);
            }
        }

        if ($this->hasFilterValue($filters, 'languages')) {
            $ids = array_values(array_filter(array_map('intval', $this->normalizeFilterList($filters['languages']))));
            if ($ids !== []) {
                $query->whereHas('languages', fn (Builder $languages) => $languages->whereIn('languages.id', $ids));
            }
        }

        foreach (NpcCatalogSkillFilters::all() as $id => $definition) {
            if (! array_key_exists($id, $filters) || ! is_array($filters[$id])) {
                continue;
            }
            $this->applyNpcSkillProfileFilter($query, $definition, $filters[$id]);
        }
    }

    /**
     * Bonus sur la colonne créature, maîtrise et expertise dans la carrière.
     *
     * @param  Builder<Npc>  $query
     * @param  array{bonus: string, mastery: string, expertise: bool}  $definition
     * @param  array<string, mixed>  $raw
     */
    private function applyNpcSkillProfileFilter(Builder $query, array $definition, array $raw): void
    {
        $bonus = $raw['bonus'] ?? null;
        if ($bonus !== null && $bonus !== '') {
            $query->whereHas('creature', function (Builder $creature) use ($definition, $bonus): void {
                $creature->where($definition['bonus'], '>=', (int) $bonus);
            });
        }

        if (! empty($raw['mastery'])) {
            $this->whereCareerListsColumn($query, 'skills', $definition['mastery']);
        }

        if (! empty($raw['expertise']) && $definition['expertise']) {
            $this->whereCareerListsColumn($query, 'expertises', $definition['mastery']);
        }
    }

    /**
     * @param  Builder<Npc>  $query
     */
    private function whereCareerListsColumn(Builder $query, string $bucket, string $column): void
    {
        $needle = json_encode($column, JSON_THROW_ON_ERROR);
        $query->where(function (Builder $group) use ($bucket, $needle): void {
            foreach ([1, 3, 6, 9, 12, 15, 20] as $level) {
                $group->orWhereRaw(
                    'JSON_CONTAINS(JSON_EXTRACT(career, ?), ?)',
                    ['$.levels."'.$level.'".'.$bucket, $needle],
                );
            }
        });
    }

    /**
     * Tri PNJ : {@see CreatureCatalogSort} (état → niveau → nom par défaut).
     *
     * @param  Builder<Npc>  $query
     */
    private function applyNpcTableSort(Builder $query, Request $request): void
    {
        CreatureCatalogSort::apply(
            $query,
            $request,
            ['id', 'size', 'npc_role', 'breed_id', 'specialization_id', 'created_at', 'updated_at'],
            [
                'breed' => 'breed_id',
                'specialization' => 'specialization_id',
            ],
        );
    }
}
