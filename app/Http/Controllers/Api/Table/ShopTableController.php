<?php

namespace App\Http\Controllers\Api\Table;

use App\Enums\EntityState;
use App\Http\Controllers\Controller;
use App\Models\Entity\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * ShopTableController
 *
 * @description
 * Endpoint "Table v2" (TanStack Table) pour les hotels de vente.
 * Retourne un `TableResponse` avec des cellules typées: `Cell{type,value,params}`.
 */
class ShopTableController extends Controller
{
    use InterpretsEntityTableFilters;
    use InterpretsEntityTableSort;
    use PaginatesEntityTable;

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Shop::class);

        // Mode de réponse:
        // - (default) "cells" : `rows[]` contient `cells` déjà prêtes à rendre.
        // - "entities" : renvoie `entities[]` (données brutes + meta) pour laisser le frontend générer les `cells`.
        //   Objectif : supporter une architecture "field descriptors" (Option B).
        $format = $request->filled('format') ? (string) $request->get('format') : 'cells';

        $filters = (array) ($request->input('filters', $request->input('filter', [])) ?? []);
        if (! array_key_exists('state', $filters) && $request->has('state')) {
            $filters['state'] = $request->get('state');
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

        $query = Shop::query()
            ->visibleToUser($request->user())
            ->with([
                'createdBy',
                'npc' => fn ($q) => $q
                    ->visibleToUser($request->user())
                    ->with(['creature']),
            ])
            ->withCount('items');

        if ($search !== '') {
            $query->where(function ($q) use ($search, $request) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhereHas('npc', function ($nq) use ($search, $request) {
                        $nq->visibleToUser($request->user())
                            ->whereHas('creature', fn ($qq) => $qq->where('name', 'like', "%{$search}%"));
                    });
            });
        }

        if ($this->hasFilterValue($filters, 'state')) {
            $this->applyEqualityFilter($query, 'state', $filters['state']);
        }

        $allowedSort = ['id', 'name', 'items_count', 'state', 'created_at', 'updated_at'];
        $this->applyEntityTableSort($query, $request, $allowedSort, 'id', 'desc');

        $pageResult = $this->paginateEntityTable($query, $request);
        $rows = $pageResult['rows'];
        $limit = $pageResult['limit'];
        $page = $pageResult['page'];
        $pagination = $pageResult['pagination'];

        $capabilities = [
            'viewAny' => Gate::allows('viewAny', Shop::class),
            'createAny' => Gate::allows('createAny', Shop::class),
            'updateAny' => Gate::allows('updateAny', Shop::class),
            'deleteAny' => Gate::allows('deleteAny', Shop::class),
            'manageAny' => Gate::allows('manageAny', Shop::class),
        ];

        $filterOptions = [
            'state' => EntityState::options(),
        ];

        // Mode "entities" : retourner les entités brutes
        if ($format === 'entities') {
            $entities = $rows->map(function (Shop $s) {
                $createdBy = $s->createdBy;

                return $s->toArray() + [
                    'items_count' => $s->items_count ?? 0,
                    'npc' => $s->npc ? ($s->npc->toArray() + [
                        'creature' => $s->npc->creature ? [
                            'id' => $s->npc->creature->id,
                            'name' => $s->npc->creature->name,
                        ] : null,
                    ]) : null,
                    'createdBy' => $createdBy ? [
                        'id' => $createdBy->id,
                        'name' => $createdBy->name,
                        'email' => $createdBy->email,
                    ] : null,
                    'created_at' => $s->created_at?->toISOString(),
                    'updated_at' => $s->updated_at?->toISOString(),
                ];
            })->values()->all();

            return response()->json([
                'meta' => [
                    'entityType' => 'shops',
                    'query' => [
                        'search' => $search,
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

        $tableRows = $rows->map(function (Shop $s) {
            $showHref = route('entities.shops.show', $s->id);
            $createdBy = $s->createdBy;
            $createdByLabel = $createdBy?->name ?: ($createdBy?->email ?: '-');

            $createdAtLabel = $s->created_at ? $s->created_at->format('d/m/Y H:i') : '-';
            $createdAtSort = $s->created_at ? $s->created_at->getTimestamp() : 0;
            $updatedAtLabel = $s->updated_at ? $s->updated_at->format('d/m/Y H:i') : '-';
            $updatedAtSort = $s->updated_at ? $s->updated_at->getTimestamp() : 0;

            $npcName = $s->npc?->creature?->name ?? '-';

            return [
                'id' => $s->id,
                'cells' => [
                    'name' => [
                        'type' => 'route',
                        'value' => (string) $s->name,
                        'params' => [
                            'href' => $showHref,
                            'searchValue' => (string) $s->name,
                            'sortValue' => (string) $s->name,
                        ],
                    ],
                    'location' => [
                        'type' => 'text',
                        'value' => (string) ($s->location ?? '-'),
                        'params' => [
                            'searchValue' => (string) ($s->location ?? ''),
                        ],
                    ],
                    'npc_name' => [
                        'type' => 'text',
                        'value' => $npcName,
                        'params' => [
                            'searchValue' => $npcName,
                            'sortValue' => $npcName,
                        ],
                    ],
                    'items_count' => [
                        'type' => 'text',
                        'value' => (string) ((int) ($s->items_count ?? 0)),
                        'params' => [
                            'sortValue' => (int) ($s->items_count ?? 0),
                        ],
                    ],
                    'created_by' => [
                        'type' => 'text',
                        'value' => $createdByLabel,
                        'params' => [
                            'searchValue' => $createdByLabel,
                            'sortValue' => $createdByLabel,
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
                    'entity' => $s->toArray() + [
                        'npc' => $s->npc ? ($s->npc->toArray() + [
                            'creature' => $s->npc->creature ? [
                                'id' => $s->npc->creature->id,
                                'name' => $s->npc->creature->name,
                            ] : null,
                        ]) : null,
                        'createdBy' => $createdBy ? [
                            'id' => $createdBy->id,
                            'name' => $createdBy->name,
                            'email' => $createdBy->email,
                        ] : null,
                    ],
                ],
            ];
        })->values()->all();

        return response()->json([
            'meta' => [
                'entityType' => 'shops',
                'query' => [
                    'search' => $search,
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
}
