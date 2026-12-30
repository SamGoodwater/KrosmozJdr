# Frontend — IA

> Vue 3 JavaScript + Inertia + Atomic Design.

## Attention

- Pas de TypeScript généralisé.
- `vue-i18n` est documenté historiquement mais non branché côté `resources/js`.
- State principal : props Inertia (`@inertiajs/vue3` 3), composables, Pinia 4 (peer `@vue/devtools-api`).
- Tableaux : TanStack Table 9 (`useTable` + `tableFeatures` dans `TanStackTable.vue`). Chargement Minimal/Line : `EntityViewSkeleton` (plusieurs cartes image+texte, pas un seul bloc). Vue colonnes : `TanStackTableSkeletonBody`.
- Catalogues des 8 types du grimoire : bascule Public / Mon grimoire (`LibraryScopeToggle`, `useLibraryCatalog`) à gauche de Créer, aussi sur les tables CMS `entity_table`. Public garde le filtre Jouable ; Mon grimoire liste aussi brut / brouillon / auto. Page `/mon-grimoire` (`Pages/user-library/Index`). Menu Compte et dock Aside (connecté). Fiche Full et édition : `EntityLibraryPanel` dans les métadonnées (`variant="metadata"`, partage, publication admin), repliées par défaut et tout en bas. Copie vers le grimoire : action `copy-to-library` (header Full, modal, édition, vue minimale et menu tableau ; toute fiche accessible). Après copie : événement `krosmoz:library-copied` → tableaux et compteurs `/mon-grimoire`. Pickers : `library_scope=public` si le parent édité est public, sinon `accessible`. Pickers : `library_scope=public` si le parent édité est public, sinon `accessible`.
- CMS sections : même largeur sur une page, celle de la section la plus large (`sectionLayout.js`). Titre en lecture : un vrai titre reste ; « Texte », « Section » ou vide ne s’affichent pas (`sectionTitle.js`). Sans titre, le plan et le repli montrent les premiers mots + `...`. Bandeau fil d’Ariane + plan sur les pages de contenu et les fiches classe / spécialisation, sans bouton de modification de page. Repli par section (ouvert par défaut). Un `*_table` ou une fiche pleine colonne (`alignWithColumn`) étire les autres ; sinon `md:w-2/3` centré. Texte élargi : mesure centrée. Overflow-x si dépassement (`SectionRenderer`, `PageRenderer` ; fiches classe/spé : `BreedShowBody` / `SpecializationShowBody`). Lazy / fetch : `SectionContentSkeleton` calqué sur le template. HTML différé (3 premières sections) via `api.cms.sections.content` ; PATCH sans placeholder `content_deferred`. Bibliothèques `entity_table` : bouton Créer (`CreateEntityModal`) si `can.create`. Après enregistrement (formulaire, IA ou JSON), `EntitySurfaceHost` ouvre le modal d’édition sans quitter la page.
- Sélection vue minimale : checkbox haut-gauche visible seulement carte **déployée** (ou déjà cochée).
- `Container fluid` : `w-full min-w-0` (évite le shrink-to-fit dans un parent flex).
- Footer desktop (`Layouts/Footer.vue`) : 2 lignes, logo centré ; padding via le layout, pas la molécule.
- Chrome responsive : mobile `&lt; md` = dock bas, pas de header. Portable large (≥ 384px) : Menu, Recherche, Favoris, Compte ; l’en-tête du menu Compte a l’icône Notifications avec le mot. Portable étroit : Menu, Recherche, Compte ; favoris et notifications sont les icônes de cet en-tête. Tablette et ordinateur : pas ces icônes dans le menu Compte (cloche et cœur restent dans le header). Tablette `md–lg` = header + hamburger ; desktop `≥ lg` = sidebar fixe. Constantes `LAYOUT_*` et `BREAKPOINT_MOBILE_DOCK_COMFORT_PX` dans `viewport-breakpoints.js`. `useGlobalSearchUi` ouvre la recherche depuis le dock.
- Recherche globale : clic sur une entité de catalogue → modal (`EntitySurfaceHost`). Pages et sections restent une navigation de page (`GLOBAL_SEARCH_PAGE_NAV_TYPES`). Campagnes et scénarios ouvriront aussi une page plus tard.
- Raccourcis : menu Compte → « Raccourcis » (`SiteShortcutsModal`, catalogue `siteShortcuts.js`). Alt+lettre = chrome (Alt+K recherche, Alt+N notifications, Alt+G menu, Alt+H barre). Favoris : Alt+Shift+F (`matchesFavoritesShortcut`, Alt+F est le menu du navigateur, Ctrl+Shift+F le focus éditeur). Catalogues : Page haut / Page bas pour la pagination (focus dans le tableau), Alt+N n’y change plus de page. Édition Ctrl+S, normes `/`.
- Icônes de type (menu Bibliothèques, `EntityLabel`, kref) : `storage/app/public/images/icons/entities/{clé}.webp`, fond transparent, régénérées par `php scripts/build-entity-icons.php`. Clés dans `resources/js/config/entities.js` (dont `aptitude`, `language`, `job`). Silhouettes distinctes : sort = étoile, trait = losange, état = hexagone, aptitude = **écu/bouclier**, capacité = éclair. `EntityLabel` applique un `clip-path` par type. Fiches aptitude : `AptitudeIcon` + glyphes FA uniques (`aptitudeGlyphs.js`). Fiches capacité : un hexagone à plat par capacité, fond transparent, couleur et symbole liés au nom, dans `storage/app/public/images/icons/capabilities/{id}.webp` (`php scripts/build-capability-icons.php`, champ `image`). Le menu lit `entity_key`, pas le champ `icon` de la page.
- Menus `Dropdown` : un placement bas ou haut reste sur cet axe. Si la hauteur manque, le panneau défile au lieu de partir sur le côté.
- Tableaux : racine `@container`. Première ligne : Filtre, **Vue** (Ligne / Minimal / Colonne), icône preset, icône raccourcis, Appliquer, Réinitialiser, puis Exporter / Actualiser / Trier. Recherche sur la ligne suivante, pastilles d’état à droite (`EntityStateFilterChips`). Page large hors modal : Filtre ouvre un collapse sous cette ligne (filtres, puis filtres actifs, wrap autorisé). Portable ou tableau dans un modal : Filtre ouvre un Drawer `side="top"` décollé du bord, fond verre léger. Libellés de vue en icônes seules. Le panneau presets s’ouvre par l’icône. Exporter / Actualiser / Trier : sous `lg`, icône seule ; le libellé ne s’ouvre qu’au survol du bouton (`ResponsiveActionButton`), pas de la section parente.
- Tri catalogue par défaut (SQL) : état Jouable, Auto, Archivé, Brouillon, Brut (`CatalogTableOrder`), puis niveau croissant, puis nom A–Z. Sans niveau (ou avec `creature_level` pour monstre / PNJ), ce critère est sauté. Monstre / PNJ : `CreatureCatalogSort` (sous-requête `creatures`, pas de JOIN). Un tri choisi par l’utilisateur reste prioritaire.
- Filtres de bibliothèque : mêmes bases que l’équipement. Visibles d’office : niveau, type, rareté, bonus, et selon l’entité élément, catégorie, classe, race (`PRIMARY_TABLE_FILTER_IDS`). Le reste (PA, portée, taille, caractéristiques) est dans « Ajouter un filtre ».
- Dashboard `/admin/content` : MJ+ (password.confirm) ; cartes Atelier DofusDB / IA / compile / prix seulement si `contentPipeline` (admin+). Camemberts pour tous les MJ+. Modal **Sources** : deux onglets (DofusDB algo + IA). Après écriture, tableau avant/après avec choix par cellule ; Enregistrer / Rétablir.
- Astuces de chargement : `/admin/loading-tips` (nav Admin, pas Contenu).
- Formules de dés : bande min/moy/max + **Valeur** / icône ghost Lancer + historique session ; reconnu si dé, tranche ou opérateur (`50-17`). `diceParser.js`, `DiceFormulaStrip`.
- Journal de table : panneau `PlayLogPanel` dans `Main.vue`, store `usePlayLogStore`. Épingle = `main` décalé selon la largeur du panneau. Fond = même traitement que `Main.vue`, cadré à droite ; couleurs et mode par journal.
- Recherche globale / filtres tableau : pastilles d’état via jetons `--color-state-*` (`getEntityStateChipClass`). Brut = error, jouable = success, brouillon = umber, auto = indigo, archivé = info.
- `vite.config.js` `manualChunks` : uniquement `node_modules` (`vendor` / `cally` / `utils`). Ne pas extraire `Main.vue` ni `Utils/Formatters` : cycle de chunks au boot.
- Écran de chargement (`SiteLoadingOverlay`) : astuces bas centrées (`loadingTips` via `shareOnce`, table `loading_tips`, admin `/admin/loading-tips`). Tirage pondéré `pickLoadingTip` (featured ×3) ; `duration_seconds` (2–30, défaut 8) ; lien optionnel nouvel onglet.

## Édition d’entité (pattern)

- Header compact : `EntityEditHeader` — Teleport `body` + `fixed` sous le
  `padding-top` de `#main-content` (`useFixedToMainContent`, hors overflow-x-clip) ;
  modal = sticky local. Monstre/PNJ : `getExtraSubmitData` fusionne PM/PO…
  Images : `POST /api/entities/{type}/{id}/upload-image` uniquement pour le champ `image` (pas `image_full_*` / `image_filter`).
- Grille : `layout-profile="sheet"` (2 cols sections, champs 2 cols dès `md`) ;
  `spell` / `capability` = champs 1 col (labels longs). Section `span: 2` +
  `columns: 1` = pleine largeur pour **liens d’entités** (type, race, classe…).
  `collapsedByDefault` sur blocs avancés / métadonnées. Les sections `admin` /
  `metadata` sont forcées en `lateSlot` (tout en bas), `span: 2` (pleine largeur)
  et repliées par défaut. `afterSlot: true` place une section **après**
  `#after-sections` dans la même grille. Conteneurs relations : `EntityEditContainer`
  `span` + `collapsible` + `default-open="false"` (enfants de la grille sheet).
- Pages `entity/*/Edit.vue` : header + sheet + dock masqué ; managers en
  `#after-sections`. Sous-éditeurs gardent leur propre enregistrement.
- Modal globale : `EntitySurfaceHost` + `useEntitySurfaceStore` (affichage / édition,
  pile, remplacement affichage→édition). Embed : `EntityEditEmbedBridge` (provide
  dans le Teleport) + `useEntityEditEmbed` → `redirect_after_update=stay` ; PATCH
  axios via `patchEntityStay` + `EntityUpdateRedirect` (`stay` sans `X-Inertia` →
  JSON `{ok:true}`, pas de `back()` vers la page CMS). Props Edit embarquées :
  `pagePropsForEntityEmbed` retire auth/flash/ziggy… (évite warn fragment Vue).
- État : le select (header page/modal, barre du formulaire) enregistre tout de suite
  (`PATCH /api/entities/{type}/{id}/state` via `persistState`). La fiche ne passe
  pas en « modifié » pour ce seul changement ; Annuler ne le revient pas.
  Création (pas d’id) : l’état reste dans le formulaire. Vues minimal / line /
  full : déjà immédiat via `EntityStateAction`.
- Aide à la création (édition monstre) : le lien du sous-titre ouvre
  `creation-monstres` dans `CmsPageModal` (sections + plan). Les liens CMS
  restent dans le modal ; la fiche d’édition ne change pas de page.

## Descendre

- [inertia/_ai.md](inertia/_ai.md)
- [atomic-design/_ai.md](atomic-design/_ai.md)
- [entity-views/_ai.md](entity-views/_ai.md)
