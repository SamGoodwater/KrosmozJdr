<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePageRequest;
use App\Http\Requests\UpdatePageRequest;
use App\Http\Resources\Entity\BreedResource;
use App\Http\Resources\Entity\SpecializationResource;
use App\Http\Resources\PageResource;
use App\Models\Entity\Breed;
use App\Models\Entity\Specialization;
use App\Models\Page;
use App\Models\User;
use App\Services\BibliothequeEntityPageService;
use App\Services\EntityDisplay\EntityDisplayVisibilityService;
use App\Services\NotificationService;
use App\Services\PageService;
use App\Services\SectionService;
use App\Support\Cms\CreationPageLegacyRedirects;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Contrôleur de gestion des pages dynamiques (CRUD, associations, notifications).
 *
 * Gère la création, l'affichage, la modification, la suppression, la restauration et la gestion des utilisateurs associés aux pages.
 * Toutes les méthodes respectent les policies et envoient des notifications métier.
 */
class PageController extends Controller
{
    /**
     * Affiche la liste paginée des pages.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Page::class);

        // OPTIMISATION : Eager loading avec select pour réduire les données
        $pages = Page::with([
            'sections:id,page_id,title,template,state',
            'users:id,name,email',
            'parent:id,title,slug',
            'children:id,parent_id,title,slug',
            // campaigns/scenarios utilisent `name` (pas `title`)
            'campaigns:id,name,slug',
            'scenarios:id,name,slug',
            'createdBy:id,name,email',
        ])->paginate(20);

        $allPages = PageService::getPagesSelectList();

        return Inertia::render('Pages/page/Index', [
            'pages' => PageResource::collection($pages),
            'allPages' => $allPages,
            'can' => [
                'create' => $request->user()?->can('create', Page::class) ?? false,
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        $this->authorize('create', Page::class);

        // Récupérer toutes les pages pour le select parent_id
        $pages = Page::select('id', 'title', 'slug')
            ->orderBy('title')
            ->get();

        return Inertia::render('Pages/page/Create', [
            'pages' => $pages,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePageRequest $request): RedirectResponse
    {
        $this->authorize('create', Page::class);
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;
        $page = Page::create($data);
        $page->load(['sections', 'users', 'parent', 'children', 'campaigns', 'scenarios', 'createdBy']);
        NotificationService::notifyEntityCreated($page, $request->user());
        PageService::clearMenuCache();

        // Route `pages.show` utilise `{page:slug}` : on redirige explicitement avec le slug.
        return redirect()->route('pages.show', $page->slug)->with('success', 'Page créée avec succès.');
    }

    /**
     * Redirige un ancien slug de charte (`contribution-*`) vers le guide Création.
     */
    public function redirectLegacy(string $legacySlug): RedirectResponse
    {
        $target = CreationPageLegacyRedirects::MAP[$legacySlug] ?? null;
        abort_if(! is_string($target), 404);

        return redirect()->route('pages.show', $target, 301);
    }

    /**
     * Affiche une page avec ses sections.
     *
     * **Logique de chargement des sections :**
     * - Si l'utilisateur peut modifier la page : charge TOUTES les sections (drafts inclus)
     *   → Permet d'éditer toutes les sections, même non publiées
     * - Sinon : charge uniquement les sections affichables (publiées + visibles)
     *   → Respecte la visibilité et l'état pour les utilisateurs sans droits d'édition
     *
     * **Permissions :**
     * - Utilise la policy `PagePolicy::view()` pour vérifier les droits
     * - Autorise les invités si la page est visible pour eux
     *
     * @param  Page  $page  Page à afficher (résolue par route model binding via slug)
     * @return Response Vue Inertia avec la page et ses sections
     */
    public function show(Page $page): Response
    {
        // Autoriser les invités si la page est visible pour eux (policy accepte ?User)
        $this->authorize('view', $page);

        $user = auth()->user();

        $linked = $page->settings['linked_entity'] ?? null;
        if (is_array($linked) && ! empty($linked['type']) && ! empty($linked['id'])) {
            return $this->renderLinkedEntityPage($page, $linked, $user);
        }

        // Page d’accueil communautaire : mise en page dédiée (logos, contact, FAB retours).
        if ($page->slug === 'nous-rejoindre') {
            return Inertia::render('Pages/statics/Contribute', [
                'page' => [
                    'id' => $page->id,
                    'title' => $page->title,
                    'slug' => $page->slug,
                ],
                'canUpdate' => $user?->can('update', $page) ?? false,
            ]);
        }

        // OPTIMISATION : Charger toutes les relations en une seule requête
        $page->load([
            'users',
            'parent',
            'children',
            'campaigns',
            'scenarios',
            'createdBy',
        ]);

        // Charger les sections selon l'utilisateur
        // Si l'utilisateur peut modifier la page, inclure toutes les sections (y compris les drafts)
        // Sinon, inclure uniquement les sections affichables (publiées)
        $sections = SectionService::getSectionsForPage($page, $user);

        // OPTIMISATION : Éviter le N+1 - la page est déjà chargée
        // On utilise setRelation pour associer la page à chaque section sans requête supplémentaire
        $sections->each(function ($section) use ($page) {
            $section->setRelation('page', $page);
        });

        $page->setRelation('sections', $sections);

        // Premières sections (et ancre future côté client) : HTML complet ; le reste différé.
        $eagerSectionIds = $sections->sortBy('order')->values()->take(3)->pluck('id')->map(fn ($id) => (int) $id)->all();
        request()->attributes->set('page_show_eager_section_ids', $eagerSectionIds);

        $pages = collect(PageService::getPagesSelectList());

        // Filtrer la page courante côté PHP (plus rapide que requête SQL)
        $pagesFiltered = $pages->where('id', '!=', $page->id)->values();

        return Inertia::render('Pages/page/Show', [
            'page' => new PageResource($page),
            'pages' => $pagesFiltered,
            'menuChildIndex' => PageService::buildMenuChildIndex($page, $user),
        ]);
    }

    /**
     * Affiche une page CMS liée à une fiche classe ou spécialisation (sous-page bibliothèque).
     *
     * Les liaisons (sorts, capacités, etc.) sont filtrées comme sur la fiche entité :
     * un sort brouillon ne fuit pas via une classe ou spécialisation jouable.
     *
     * @param  array{type?: string, id?: int}  $linked
     */
    private function renderLinkedEntityPage(Page $page, array $linked, ?User $user): Response
    {
        $entity = app(BibliothequeEntityPageService::class)->resolveLinkedEntity($linked);
        if ($entity === null) {
            abort(404);
        }

        $this->authorize('view', $entity);

        $page->load(['users', 'parent', 'children', 'campaigns', 'scenarios', 'createdBy']);
        $sections = SectionService::getSectionsForPage($page, $user);
        $sections->each(fn ($section) => $section->setRelation('page', $page));
        $page->setRelation('sections', $sections);

        $eagerSectionIds = $sections->sortBy('order')->values()->take(3)->pluck('id')->map(fn ($id) => (int) $id)->all();
        request()->attributes->set('page_show_eager_section_ids', $eagerSectionIds);

        $pages = collect(PageService::getPagesSelectList());
        $pagesFiltered = $pages->where('id', '!=', $page->id)->values();

        $linkedType = (string) ($linked['type'] ?? '');
        $payload = [
            'page' => new PageResource($page),
            'pages' => $pagesFiltered,
            'linkedEntityType' => $linkedType,
        ];

        if ($entity instanceof Breed) {
            $entity->load([
                'createdBy',
                'elementOrientations',
                'spells' => function ($q) use ($user) {
                    $this->constrainRelationVisibleToUser($q, $user);
                    $q->orderBy('breed_spell.character_level')
                        ->orderBy('breed_spell.slot_index')
                        ->orderBy('breed_spell.choice_order')
                        ->orderBy('spells.name');
                },
                'npcs' => function ($q) use ($user) {
                    $this->constrainRelationVisibleToUser($q, $user);
                    $q->limit(100);
                },
                'capabilities' => function ($q) use ($user) {
                    $this->constrainRelationVisibleToUser($q, $user);
                    $q->orderBy('name');
                },
                'creatureTraits' => function ($q) use ($user) {
                    $this->constrainRelationVisibleToUser($q, $user);
                    $q->orderBy('name');
                },
                'languages',
                'sections' => Breed::visibleSectionsEagerLoadConstraint($user),
            ]);
            $payload['linkedEntity'] = new BreedResource($entity);
        } else {
            /** @var Specialization $entity */
            $entity->load([
                'createdBy',
                'npcs' => function ($q) use ($user) {
                    $this->constrainRelationVisibleToUser($q, $user);
                    $q->limit(100);
                },
                'capabilities' => function ($q) use ($user) {
                    $this->constrainRelationVisibleToUser($q, $user);
                    $q->orderBy('name');
                },
                'spells' => function ($q) use ($user) {
                    $this->constrainRelationVisibleToUser($q, $user);
                    $q->orderBy('name');
                },
                'creatureTraits' => function ($q) use ($user) {
                    $this->constrainRelationVisibleToUser($q, $user);
                    $q->orderBy('name');
                },
                'consumables' => function ($q) use ($user) {
                    $this->constrainRelationVisibleToUser($q, $user);
                    $q->orderBy('name');
                },
                'resources' => function ($q) use ($user) {
                    $this->constrainRelationVisibleToUser($q, $user);
                    $q->orderBy('name');
                },
                'items' => function ($q) use ($user) {
                    $this->constrainRelationVisibleToUser($q, $user);
                    $q->orderBy('name');
                },
                'sections' => Specialization::visibleSectionsEagerLoadConstraint($user),
            ]);
            $payload['linkedEntity'] = new SpecializationResource($entity);
        }

        return Inertia::render('Pages/page/LinkedEntityShow', $payload);
    }

    /**
     * Restreint une relation eager-load aux lignes visibles pour l'utilisateur.
     *
     * Le scope `visibleToUser` est déclaré sur le modèle. Une relation Eloquent
     * ne l'expose que par délégation (`__call`), donc on contraint le builder sous-jacent.
     *
     * @param  Relation<Model, Model, mixed>  $query
     *
     * @example $this->constrainRelationVisibleToUser($query, $user);
     */
    private function constrainRelationVisibleToUser(Relation $query, ?User $user): void
    {
        $builder = $query->getQuery();
        $service = app(EntityDisplayVisibilityService::class);
        $key = $service->permissionKeyForModel($builder->getModel());
        if ($key === null || $key === '') {
            return;
        }

        $service->constrainQueryToViewer($builder, $user, $key);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Page $page): Response
    {
        $this->authorize('update', $page);
        $page->load(['sections', 'users', 'parent', 'children', 'campaigns', 'scenarios', 'createdBy']);

        // Récupérer toutes les pages pour le select parent_id (exclure la page courante)
        $pages = Page::select('id', 'title', 'slug')
            ->where('id', '!=', $page->id)
            ->orderBy('title')
            ->get();

        return Inertia::render('Pages/page/Edit', [
            'page' => new PageResource($page),
            'pages' => $pages,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePageRequest $request, Page $page): RedirectResponse
    {
        $this->authorize('update', $page);
        // Créer une copie des attributs avant la mise à jour pour les notifications
        $oldAttributes = $page->getAttributes();
        $data = $request->validated();
        $page->update($data);
        $page->load(['sections', 'users', 'parent', 'children', 'campaigns', 'scenarios', 'createdBy']);
        // Créer un modèle temporaire avec les anciens attributs pour les notifications
        $old = new Page;
        $old->setRawAttributes($oldAttributes);
        $old->exists = true;
        $old->id = $page->id;
        try {
            NotificationService::notifyEntityModified($page, $request->user(), $old);
        } catch (\Exception $e) {
            // Si les notifications échouent, on continue quand même
            Log::warning('Erreur lors de l\'envoi des notifications pour la page '.$page->id.': '.$e->getMessage());
        }
        PageService::clearMenuCache();

        // Route `pages.show` utilise `{page:slug}` : on redirige explicitement avec le slug.
        return redirect()->route('pages.show', $page->slug)->with('success', 'Page mise à jour.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function delete(Page $page): RedirectResponse
    {
        $this->authorize('delete', $page);
        $user = $this->authenticatedUser();
        $page->delete();
        NotificationService::notifyEntityDeleted($page, $user);
        PageService::clearMenuCache();

        return redirect()->route('pages.index')->with('success', 'Page supprimée.');
    }

    /**
     * Associe un utilisateur à la page.
     */
    public function attachUser(Request $request, Page $page): JsonResponse
    {
        $this->authorize('update', $page);
        $request->validate(['user_id' => 'required|exists:users,id']);
        $page->users()->attach($request->user_id);

        return response()->json(['success' => true]);
    }

    /**
     * Dissocie un utilisateur de la page.
     */
    public function detachUser(Request $request, Page $page): JsonResponse
    {
        $this->authorize('update', $page);
        $request->validate(['user_id' => 'required|exists:users,id']);
        $page->users()->detach($request->user_id);

        return response()->json(['success' => true]);
    }

    /**
     * Synchronise la liste des utilisateurs associés à la page.
     */
    public function syncUsers(Request $request, Page $page): JsonResponse
    {
        $this->authorize('update', $page);
        $request->validate(['user_ids' => 'array', 'user_ids.*' => 'exists:users,id']);
        $page->users()->sync($request->user_ids);

        return response()->json(['success' => true]);
    }

    /**
     * Liste les utilisateurs associés à la page.
     */
    public function users(Page $page): JsonResponse
    {
        $this->authorize('view', $page);

        return response()->json($page->users);
    }

    public function restore(int $page): RedirectResponse
    {
        $model = Page::withTrashed()->findOrFail($page);
        $this->authorize('restore', $model);
        $model->restore();
        NotificationService::notifyEntityRestored($model, $this->authenticatedUser());
        PageService::clearMenuCache();

        return redirect()->route('pages.index')->with('success', 'Page restaurée.');
    }

    public function forceDelete(Page $page): RedirectResponse
    {
        $this->authorize('forceDelete', $page);
        $page->forceDelete();
        NotificationService::notifyEntityForceDeleted($page, $this->authenticatedUser());
        PageService::clearMenuCache();

        return redirect()->route('pages.index')->with('success', 'Page supprimée définitivement.');
    }

    /**
     * Récupère les pages du menu pour un utilisateur.
     */
    public function menu(): JsonResponse
    {
        $user = auth()->user();
        $pages = PageService::getMenuPages($user);
        $menuTree = PageService::buildMenuTree($pages);

        $tree = collect($menuTree);
        $groupsConfig = config('nav_menu.groups', []);
        if (! is_array($groupsConfig) || $groupsConfig === []) {
            $groupsConfig = [
                ['id' => 'referentiels', 'title' => "L'Essentiel", 'menu_group' => "L'Essentiel", 'order' => 0, 'icon' => 'fa-book-bookmark'],
                ['id' => 'regles', 'title' => 'Règles', 'menu_group' => 'Règles', 'order' => 1, 'icon' => 'fa-book'],
                ['id' => 'bibliotheques', 'title' => 'Bibliothèques', 'menu_group' => 'Bibliothèques', 'order' => 2, 'icon' => 'fa-book-open-reader'],
                ['id' => 'pour-les-mj', 'title' => 'Pour les MJ', 'menu_group' => 'Pour les MJ', 'order' => 3, 'icon' => 'fa-hat-wizard'],
                ['id' => 'informations', 'title' => 'Informations', 'menu_group' => 'Informations', 'order' => 4, 'icon' => 'fa-circle-info'],
            ];
        }

        $menu = collect($groupsConfig)
            ->filter(fn ($group) => is_array($group) && isset($group['menu_group']))
            ->map(function (array $group) use ($tree): array {
                $children = $tree
                    ->filter(fn ($p) => ($p['menu_group'] ?? '') === $group['menu_group'])
                    ->sortBy('order')
                    ->values()
                    ->toArray();

                if (($group['id'] ?? '') === 'bibliotheques' && $children === []) {
                    // Compatibilité ascendante : fallback config si les pages Bibliothèques ne sont pas seedées.
                    $children = collect(self::normalizeNavBibliothequeEntries(config('nav_menu.bibliotheques', [])))
                        ->sortBy('order')
                        ->map(fn (array $item) => [
                            'id' => 'bibliotheque-'.($item['route'] ?? ($item['label'] ?? 'item')),
                            'title' => $item['label'],
                            'url' => self::bibliothequeMenuItemUrl($item),
                            'entity_key' => $item['entity_key'] ?? null,
                            'order' => $item['order'] ?? 0,
                            'menu_item_css_classes' => $item['menu_item_css_classes']
                                ?? (($item['entity_key'] ?? null) ? 'color-'.$item['entity_key'].'-500 box-shadow-glass' : null),
                            'children' => [],
                        ])
                        ->values()
                        ->toArray();
                }

                return [
                    'id' => (string) ($group['id'] ?? $group['menu_group']),
                    'title' => (string) ($group['title'] ?? $group['menu_group']),
                    'menu_group' => (string) $group['menu_group'],
                    'order' => (int) ($group['order'] ?? 0),
                    'icon' => (string) ($group['icon'] ?? 'fa-folder'),
                    'children' => $children,
                ];
            })
            ->filter(fn (array $group) => count($group['children']) > 0)
            ->sortBy('order')
            ->values()
            ->toArray();

        return response()->json([
            'menu' => $menu,
        ]);
    }

    /**
     * Réorganise l'ordre des pages dans le menu (drag & drop).
     *
     * **Fonctionnement :**
     * - Reçoit un tableau de pages avec leur nouvel ordre
     * - Met à jour le champ `menu_order` de chaque page
     * - Vérifie les permissions pour chaque page individuellement
     * - Invalide le cache du menu après modification
     *
     * **Format de la requête :**
     * ```json
     * {
     *   "pages": [
     *     {"id": 1, "menu_order": 1},
     *     {"id": 2, "menu_order": 2},
     *     {"id": 3, "menu_order": 3}
     *   ]
     * }
     * ```
     *
     * @param  Request  $request  Requête contenant le tableau de pages
     * @return JsonResponse Réponse JSON avec success: true
     *
     * @throws AuthorizationException Si l'utilisateur n'a pas les droits
     */
    public function reorder(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Page::class);

        $data = $request->validate([
            'pages' => ['required', 'array'],
            'pages.*.id' => ['required', 'integer', 'exists:pages,id'],
            'pages.*.menu_order' => ['required', 'integer', 'min:0'],
        ]);

        /** @var array<int, array{id:int, menu_order:int}> $items */
        $items = $data['pages'];

        $pageIds = array_map(static fn (array $item): int => (int) $item['id'], $items);

        // Récupérer toutes les pages en une seule requête pour optimiser
        $pages = Page::whereIn('id', $pageIds)->get();

        foreach ($items as $item) {
            $page = $pages->firstWhere('id', $item['id']);
            if (! $page) {
                continue;
            }

            // Vérifier l'autorisation de mise à jour pour chaque page individuellement
            $this->authorize('update', $page);

            $page->update([
                'menu_order' => $item['menu_order'],
            ]);
        }

        // Invalider le cache du menu après modification
        PageService::clearMenuCache();

        return response()->json(['success' => true]);
    }

    /**
     * Utilisateur authentifié (méthodes derrière le middleware `auth`).
     */
    private function authenticatedUser(): User
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }

    /**
     * URL d'une entrée menu « Bibliothèques » (config ou fallback).
     */
    private static function bibliothequeMenuItemUrl(array $item): string
    {
        if (isset($item['url'])) {
            return (string) $item['url'];
        }

        $routeName = $item['route'] ?? null;
        if (! is_string($routeName) || $routeName === '' || ! Route::has($routeName)) {
            return '#';
        }

        return route($routeName, $item['route_params'] ?? [], false);
    }

    /**
     * Filtre la configuration du menu « Bibliothèques » pour un flux Collection analysable statiquement.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function normalizeNavBibliothequeEntries(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $normalized = [];
        foreach ($raw as $item) {
            if (is_array($item)) {
                $normalized[] = $item;
            }
        }

        return $normalized;
    }
}
