# Entity views

Les vues d'entités standardisent l'affichage des fiches JDR.

| Vue | Usage | Composant |
| --- | --- | --- |
| `minimal` | carte / grille | `*ViewMinimal.vue` |
| `line` | ligne dense de table | `*LineRow.vue` |
| `text` | inline + overlay | `*ViewText.vue` |
| `square` | tuile inventaire (icône, nom optionnel) | `*ViewSquare.vue` / `EntityViewSquare` |
| `full` | détail page ou modal | `*ViewFull.vue` |
| `edit` | édition | `EntityEditHeader` + `EntityEditForm` (`sheet`) |

Ne pas créer `ViewLarge` ni `ViewCompact`. Utiliser `resolveEntityViewComponent(type, 'full')`.

## Édition (pattern sheet)

Pages `entity/*/Edit.vue` : header sticky (`EntityEditHeader`) + formulaire
`layout-profile="sheet"` (2 colonnes ; `spell` = alias). Toolbar et dock masqués ;
état dans le header. Sous-éditeurs (relations, effets, traits) dans
`#after-sections` via `EntityEditContainer :span="2"`. Capacité : même header,
grille `capability`. Créature : hors `EntityEditForm`.

## Sorts (usage unifié)

`SpellUsageBlock` factorise méta PA/PO + résolution + chips d’effets pour Minimal,
Line et le bandeau Full. Props `parts` : `meta` | `effects` | `all` (méta sous le
titre, effets en pleine largeur). Full : section Utilisation via la même méta ;
bandeau chips au-dessus du journal ; empty states structurés vs texte libre.
Notes de règles (oubliables à table) sous la méta et, en Full, aussi sous les
effets : `spellTypeRuleNotes.js`. Consommables et équipements : `EntityRuleNotes`
+ `consumableRuleNotes.js` / `itemRuleNotes.js` (cumul de buff, parchemin de
sortilège, respec de caractéristique, monture, soin hors combat, durée jusqu’au repos long).

**Édition sort** (`SpellEditFormContent` / `SpellDegreesEditor`) : identité ;
propriétés mécaniques redondantes dans un panneau replié ; degrés en pleine
largeur avec portée `x-y`, effets adaptatifs (`SpellEffectEditorRow`) ; puces
porteurs et menu Options/DofusDB. Les métadonnées restent tout en bas, pleine
largeur, repliées par défaut.

## Parcours d’ouverture

```
minimal compact → survol : overlay déployé → double-clic / quick-view : modal full → agrandir : page full
```

- L’overlay (`EntityMinimalCard`) ne décale pas la grille. En popover (`displayMode="extended"`), une seule carte (slot expanded, hauteur du contenu) : pas de coquille compacte ni de chrome tooltip autour (`OverlayTrigger` `chromeless`). Même overlay pour un kref d’entité dans un texte de section (`ReferenceInlineNodeView` → `loadKrefEntityMinimalOverlay`). En mode `hover`, la carte reste déployée tant qu’un tooltip **ou un menu Dropdown** issu d’elle est ouvert (panneaux téléportés hors de la carte : changement d’état, actions « ⋮ »). Les tooltips et popovers d’entités n’ont **qu’une** boîte : `OverlayTrigger` n’ajoute `tooltip-floating-surface` que si le panneau n’a pas déjà de chrome (`chromeless`, contenu sort / chips, ou `panelClass` Popover). Le panneau attend le premier placement Floating UI avant d’apparaître.
- Les bibliothèques (TanStack) s’ouvrent en **vue minimale**. Le mode ligne reste disponible ; le mode colonnes déjà choisi est conservé.
- **Créer** (Index et pages CMS `entity_table`) : bouton si droit `create` → modal courte (`CreateEntityModal`) avec nom / description / quelques clés ; onglets Conversion IA et JSON pour les admins (types convertibles). Ensuite le modal **Modifier** s’ouvre, sans quitter la bibliothèque.
- En carte minimale **déployée**, la description des consommables, ressources et équipements n’est plus coupée.
- Le menu d’options de la carte minimale n’a plus de fond : les icônes restent nues à droite du titre.
- **Tous** les `*ViewMinimal` (hors `language`) passent par `EntityMinimalCard` : double-clic → modal, whitelist d’actions commune, pin flottant.
- Sorts et capacités (Minimal / Line) : le glass reste celui du thème ; l’élément se lit en halo (`getElementGlassSurfaceStyle`, lueur in/out + filet 20 % via `entity-element-ring`, `--element-border-color` / dégradé si plusieurs primaires). Sans élément, bordure thème.
- Shell commun : `useEntityMinimalShell` + `EntityMinimalTitle`.
- PNJ : mêmes densités de caractéristiques que les monstres (créature liée). Le style de spécialisation s’affiche à côté de la spécialisation (Full, Minimal, Line). Carte minimale déployée : description, langues, traits, compétences, sorts et équipements portés. Fiche complète : bloc Maîtrises (slots de langues et de métiers, choix restreints, ajouts, métiers au-delà de 6 en rouge), puis grilles de sorts, de capacités et d’aptitudes (tuiles carrées assez grandes, nom sous l’icône, origine Classe / Spécialisation / Équipement / Manuel ; classe / spécialisation d’abord, ajouts ensuite ; aptitudes de spécialisation sous les capacités, plus ajouts manuels ; survol = vue minimale ; clic = variantes ; dernier slot Ajouter, sélection multiple ; toggles pour voir les sorts de classe, les capacités et les aptitudes de progression pas encore atteints, grisés), puis inventaire (paperdoll, grille à onglets compacte jusqu’au bas du paperdoll, qui défile s’il y a trop d’objets ; un double-clic équipe une pièce ou consomme un consommable ; sous `md`, paperdoll et grille s’empilent et se centrent, et se réduisent un peu si l’écran est trop étroit ; panoplies en tuiles — grisées seulement tant qu’aucun palier n’est atteint —, totaux de bonus en caractéristiques nommées plus traits et effets texte, 6 emplacements Dofus, familier en chantier, glisser-déposer avec slots compatibles mis en avant, équipements trop haut niveau en fond rouge). Les modifications d’inventaire et de grimoire s’appliquent tout de suite, sans recharger la page ; les toasts restent en haut à droite. Le dernier slot de chaque grille d’inventaire ouvre la bibliothèque avec le type de l’onglet déjà coché, et les états brouillon, auto et jouable déjà cochés (en-tête sur deux lignes : titre, Filtre et Trier, puis recherche ; types, états et filtres dans un tiroir venu du haut ; grille minimale dépliable au survol, scroll infini, sélection en pied) ; un consommable ou une ressource demande ensuite la quantité, avec le nom de chaque objet. Clic droit : voir la panoplie d’une pièce, modifier la quantité. Catalogue Index en pagination serveur.
- **Vue carré** : icône large, nom sous la tuile à partir de `md`, nom masqué en `xs`/`sm`, quantité en pastille ou à côté (ressources). Pas de bordure ni de fond par défaut. Survol → vue minimale. Panoplie : `PanoplyViewSquare` (vignette des pièces, sinon initiales ; grisée seulement si aucun palier n’est atteint). Sorts, capacités et aptitudes : `SpellViewSquare`, `CapabilityViewSquare`, `AptitudeViewSquare`. Un sort sans icône propre reprend celle d’un sort du même nom. La vue minimale compacte d’une capacité n’affiche pas le bloc d’effets ; il apparaît dans la forme étendue.
- La **page** n’est pas l’entrée principale : **Agrandir** depuis la modal, ou Ctrl+clic.
- En `line` : même logique → modal full (`EntityLineRowActions`).
- Badges type / rareté / niveau (ressources, équipements, consommables) : infobulle via `EntityFieldTooltip`. Hors tableau `characteristics` (type, rareté) : description courte (`FIELD_HELPERS`). Caractéristiques BDD (poids, prix, stats) : helper + limites min/max figées.
- **Prix (kamas)** : l’infobulle de la fiche Full (et le helper descripteur) explique la formule. Ressource = prix Dofus. Consommable = somme de la recette. Équipement = bonus × prix unitaire + 150 × niveau + 200 × rareté, ajustable via `price_formula` / total forcé. Un bouton « actualiser » (droits `update`) réécrit le calculé et vide l’ajustement manuel. L’édition item/consommable utilise `ItemPriceEditSection`.
- **Bonus équipements** : `ItemBonusEntriesDisplay` (Minimal / Line / Full) lit `bonus_entries` ; sinon chips `bonus`/`effect`. L’ajout d’une caractéristique propose d’abord le groupe Équipement. À l’enregistrement, les clés `*_creature` / `*_object` sont ramenées à la forme courte. Une clé déjà stockée reste lisible et compte dans les stats. Fermer le modal d’équipement depuis une fiche PNJ / monstre recharge le kit et les totaux.
- Actions du titre : autant de raccourcis que la largeur restante (titre → bord) ; le reste dans le dropdown `EntityActions`. Mesure : `useHorizontalOverflowCount` + `measureFlexRowLeftoverPx`. Sorts : même ligne que le titre.
- **Monstres — équipements** : s’il y en a (`creature.items`), liste identique aux sorts (`EntityViewTextLink` + aperçu `ItemViewMinimal`) en Minimal / Line / Full. Section Full masquée si la liste est vide.
- **Panoplies** : pas d’illustration DofusDB. La vignette reprend les images des pièces (jusqu’à 4), sinon les initiales du nom. Les équipements s’affichent en vue texte (icône + nom, clic → `ItemViewMinimal`) en Line / Minimal / Full. Les bonus de set (`{ "2": { force: 1 }, "3": {…} }`) s’affichent **palier par palier** (`PanoplyBonusTiers`) : une ligne (badge du nombre de pièces + chips) en Minimal et Line ; en Full, une colonne par palier (chiffre en haut, caractéristiques icon + nom en dessous). En **Minimal déployé**, une ligne **Total** sous les paliers additionne pièces + tous les paliers du set (chips à la suite, sans badge de pièces). Les paliers vides ou à 0 sont omis. Un équipement du set affiche la panoplie via `ItemPanoplyMark` : icône seule en vue minimal compacte (tooltip = nom + pièces en vue texte + bonus) ; icône + nom en minimal déployé et Line (même tooltip) ; en Full, nom, liste des pièces et bonus en colonnes. Page Modifier : équipements et bonus de set en premier (cartes du formulaire) ; nom, description et droits en bas. Recherche d’équipements via le catalogue (`EntityPickerCore`) ; chaque pièce a un bouton retirer ; les bonus se saisissent comme les effets d’équipement (caractéristique + valeur, par nombre de pièces).
- **Carte minimale** : le survol déploie **cette** carte seulement (`group/entity-minimal` sur `EntityMinimalCard`, plus de `group` anonyme sur la cellule du tableau).
- **Afficher** (toutes les entités à vues) : en Minimal, Line et listes Index / CMS, le bouton ouvre la **modal full** (`quick-view`). La **page** Show s’ouvre depuis la modal (**Agrandir**) ou par Ctrl+clic. `useEntityMinimalShell` et les Index traitent `view` comme `quick-view`. Preset `minimalLine` : pas d’action `view`.
- **Éditer** : le raccourci des options (Minimal / Line / tableau) ouvre la **page Modifier** (`edit`). Pour un **PNJ** ou un **monstre**, Modifier reste sur la fiche Full : les champs d’identité deviennent des saisies (texte, listes, TipTap). On y change aussi les droits, le propriétaire (admin) et on peut supprimer. La carrière, les scénarios et la boutique restent sur la page Modifier classique. La sélection de lignes du tableau (cases toujours visibles en colonnes et Line ; en vue minimale seulement sur la carte **déployée**, ou si déjà cochée) sert à l’export CSV et au PDF. Les raccourcis du tableau ignorent la saisie (recherche, filtres).
- **Favoris** : persistés en BDD (`user_favorites`) pour les comptes connectés. Accès header
  (cœur) → modal sans changer de page ; page `/favoris`. Invité·e : message pour se connecter.
  Icône cœur plein/vide dans les menus d’options. Liste en vue Minimal ; recherche via
  `EntitySearchHitCard` (aperçu Minimal au survol, clic → modal full). Favoris en tête des résultats.

Presets (`ENTITY_ACTION_CONTEXT_PRESETS` dans `entity-actions-config.js`) :

| Preset | Ordre (extrait) |
| --- | --- |
| `minimalLine` | state → pin → quick-view → view-dofusdb → refresh → favorite → copy-link → edit |
| `modalDetail` | state → favorite → copy-to-library → copy-link → view (agrandir) → view-dofusdb → edit → refresh → delete |
| `pageDetail` | state → favorite → copy-to-library → copy-link → view-dofusdb → edit → refresh → delete |
| `editPage` | view (afficher) → view-dofusdb → refresh → state → favorite → copy-to-library → copy-link → delete |

## Référence DofusDB

L’action `view-dofusdb` (libellé **Ouvrir sur DofusDB**, icône `/images/logos/dofus.png`) apparaît dans les options de **toutes** les vues (minimal, ligne, colonnes, modal, page) dès que l’entité a un `dofusdb_id`. Sur la page Modifier, le menu **Options** est dans la barre du haut (ancre `EntityEditOptionsAnchor`, téléporté par `EntityEditForm`) : Afficher, DofusDB, Sources, état, favoris, lien, suppression. Le clic ouvre le store Pinia
`dofusDbReference` ; le panneau `DofusDbReferencePanel` (monté dans `Main`) affiche le deep-link
et un bouton `window.open` (pas d’iframe).

L’action `refresh` (**Sources**, une icône) ouvre `EntitySourceModal` à **deux onglets** dès que les deux sont possibles :

- **Conversion DofusDB** : pipeline algo (`POST /api/entities/{type}/{id}/dofusdb-refresh`). Cases **contenu** et **Récupérer l’image** (indépendantes). Scrapable + droit `update`.
- **Conversion IA** : `POST /api/entities/{type}/{id}/ia-convert`, admin + `password.confirm`.

Après écriture, le tableau avant/après (`EntityUpdateDiffView`) laisse **choisir cellule par cellule** (ou toute la colonne via l’en-tête Avant / Après). **Enregistrer** envoie les champs à rétablir (`POST …/update-diff/apply`) ; **Rétablir** ou fermer le modal annule toute la conversion (`restore`). Surfaces : page, modal, carte minimale, menu tableau.

## Caractéristiques

Densités `icon` / `labeled` / `spacious` sur `CharacteristicsCard` — voir
[COMPUTED_VALUES.md](../../features/characteristics/COMPUTED_VALUES.md).
Applicable aux **monstres** et **PNJ** (créature liée) ; sorts/objets gardent leurs effets dédiés.

Sur la fiche Full d’un PNJ ou d’un monstre, `CreatureSheetHeader` condense l’en-tête : l’image reste à gauche. Dès la largeur tablette, elle prend les trois premières lignes. La première ligne met le niveau, plus grand, juste avant le nom. Le niveau est un carré aux angles du thème, avec bordure et couleur de niveau. Juste à côté, sur la même ligne : pour un PNJ, la classe, la spécialisation et le style ; pour un monstre, la race. Sur un écran étroit, le niveau reste à côté du nom ; la classe et la spécialisation sont côte à côte, et le style passe sous la spécialisation. La deuxième ligne garde la taille, le poids, l’âge, le lieu et le dé de vie (monstre : taille, lieu, hostilité, dé). La taille d’un monstre reste un mot-clé (Minuscule, Moyen, Gigantesque). La taille d’un PNJ est un texte libre, par exemple `1m80`. Une valeur indéterminée s’affiche `-`. La description reste à droite de l’image. Dès la largeur tablette, l’histoire se place à droite des infos généralistes et prend la place restante ; sur mobile, elle passe dessous. Elle se replie si elle dépasse l’aperçu. Sur la page Show et dans le modal Full, l’état se place à côté de Modifier : un point coloré suivi du nom, et un clic ouvre la liste des états avec leurs couleurs (`EntityStateAction`). Le changement est enregistré tout de suite. En édition d’un PNJ, dès qu’une spécialisation est choisie, les styles disponibles s’affichent sous la classe, même si le niveau n’atteint pas encore le palier de style. Sur une fiche Full de PNJ ou de monstre, **Historique** est entre l’état et Modifier : il ouvre les actions notables de la créature (effets, séance, fiche), même sans droit d’édition. Sur toutes les fiches Full, le bloc Métadonnées (`EntityFullMetadataBlock`) prend toute la largeur, reste replié par défaut, et se place tout en bas. Le partage Public / Grimoire y est inclus. Sur un PNJ ou un monstre, les relations occupent d’abord toute la largeur, puis les métadonnées. Sur les autres fiches, les relations restent juste au-dessus des métadonnées. Sur une classe ou une spécialisation, les métadonnées suivent le corps de la page, et le contenu complémentaire sur la page bibliothèque.

Sur la fiche Full, dès un écran assez large, la zone des caractéristiques tient sur trois lignes. À gauche, la **Généralité** occupe la première ligne et prend la largeur restante. Les **effets temporaires** occupent la deuxième, sur la même largeur. Les **Maîtrises** occupent la troisième en prenant les deux premières colonnes. Les autres caractéristiques (**Contrôle**, scores, **Résistances**, **Dommages**) prennent la largeur de leur contenu, sur les deux premières lignes au milieu, et les titres restent à gauche. Un effet temporaire montre une icône carrée, la durée dessous, et le texte à droite ; le texte long passe sous l’icône. La durée reprend celle de la source (consommable, palier de sort ou de capacité). **En cours** ne s’affiche que si aucune durée n’est connue. Les effets se placent côte à côte, puis à la ligne. S’il y en a trop, le bloc défile. Le survol indique l’origine, la durée et, s’il y en a un, le lanceur. L’épuisement de séance apparaît dès le niveau 1. Les effets d’un consommable, d’un sort ou d’une capacité restent en base sur la créature cible. Si la fiche est éditable, on peut en retirer un. Un bonus de caractéristique entre dans les totaux. Un soin, des PV temporaires ou un bouclier s’appliquent tout de suite à la séance. Une durée Instantané ne reste pas dans le bloc des effets temporaires. Les libellés **Généralité** et **Caractéristiques** ne s’affichent plus. **Compétences** reste. La Généralité est centrée dans son bloc. L’inventaire est centré dans son bloc ; les totaux d’équipement se placent à droite s’il y a la place, sinon en dessous. Les **Compétences** sont tout à droite, en une colonne, sur les trois lignes. Sur un écran plus étroit, les groupes de compétences peuvent être côte à côte. En dessous, les **Sorts** sont à gauche et les **Capacités** en dessous ; les **Aptitudes** prennent le quart droit sur ces deux lignes. S’il manque de la place, on voit les sorts, puis les capacités, puis les aptitudes. L’**Inventaire** vient ensuite. En bas, les relations prennent toute la largeur, puis le bloc Métadonnées, replié par défaut. `CreatureSheetStats` assemble des blocs condensés et réutilisables : **Généralité** (`CreatureGeneralityBoard` : gros PV actuel / max, PV temporaires et bouclier ; PA au-dessus de PM ; à côté, réserve de Wakfu un peu plus haute que le bonus de touche, avec le compteur de PA d’une unité. Wakfu + touche ont la même hauteur que PA + PM. La touche est plus petite que PA et PM. Ini, PO, Invoc et maîtrise en dessous. Chaque case montre l’icône et la valeur côte à côte, le nom en dessous), six cases de scores (`CreatureAbilityCubes` : icône et modificateur en grand, nom en dessous avec le score entre parenthèses, puis sauvegarde et DD dans leurs propres cases ; une demi-lune en haut à droite de la sauvegarde indique la maîtrise ; icône, valeur et nom sont centrés ; les cases passent à la ligne sur un écran étroit), puis le **Contrôle**, les six scores, et les groupes **Résistances** et **Dommages** (`CharacteristicGroup`, icône, valeur et nom centrés, fixe + palier `(R|F|V|I)` seulement si ≠ 0 %). Le bonus de critique affiche le seuil du dé (`19+`) ; le bonus d’échec affiche `2-`. Les compétences (`CreatureSkillBoard`) sont une liste condensée par caractéristique : à la place de l’icône, un cercle noir sans maîtrise, une demi-lune blanche pour la maîtrise ou un disque blanc pour l’expertise, puis le bonus et la valeur passive entre parenthèses. La légende est à l’opposé du titre. Elles peuvent passer à la ligne. Le survol reprend le calcul. PV, PA, PM et réserve affichent actuel / max. PV temporaires et bouclier partent de 0. Les PA de Wakfu partent du maximum de PA. Clic pour retirer 1, clic droit pour en ajouter 1. Double-clic sur les PV, les PV temporaires ou le bouclier ouvre un panneau de santé : un champ déjà précédé d’un moins, un − à gauche et un + à droite, deux icônes dégâts / soin, une formule de dés, un interrupteur « le bouclier n’encaisse pas », et des modes pour ajouter du bouclier ou poser des PV temporaires. Les raccourcis −20/−10/−5/−1/+1/+5/+10/+20 s’additionnent. Les dégâts passent d’abord par le bouclier, puis les PV temporaires, puis les PV. Un soin ne rend que des PV. En bas, « Fixer les valeurs » remplace l’actuel des PV, des PV temporaires ou du bouclier. Cliquer une unité de Wakfu retire 1 à la réserve et remet ces PA au maximum. Sur un PNJ éditable, **Repos court** et **Repos long** sont à gauche des résistances, l’un sous l’autre. Le repos court ouvre un panneau : on dépense des dés de vie, on choisit autant de consommables de soin que de dés de vie, et les dés sont lancés. Le repos long rend les PV, les PA, les PM et le Wakfu, récupère la moitié des dés de vie, baisse l’épuisement d’un niveau, et termine le bouclier, les PV temporaires et les effets jusqu’au repos long. Sous l’initiative, la portée, les invocations et la maîtrise, la fiche montre les dés de vie restants, l’épuisement et, hors monstre, les jets contre la mort. Un double-clic sur les dés de vie ouvre un panneau : on indique combien de dés on dépense, on écrit la formule de récupération (plusieurs dés et une valeur fixe possibles), on lance, puis on ajoute le résultat aux PV sans dépasser le maximum. L’épuisement va de 0 à 6 : clic gauche pour descendre, clic droit pour monter. Au survol, les six malus s’affichent centrés sous la case, ou au-dessus s’il manque de place, sans recouvrir le bloc. Ceux qui ne s’appliquent pas restent visibles, en grisé. Les jets contre la mort ont trois succès et trois têtes d’échec : un clic change l’état, sans lancer le dé. Ces actuels restent dans la session du navigateur. Un petit crayon, discret hors survol et pleinement visible au tactile, ou un clic droit, ouvre le modal d’édition : valeur calculée, formule et valeurs réelles, bonus ou formule, ou total forcé, avec l’aide de la caractéristique. Sur un PNJ, le score de carrière entre dans le calcul automatique ; le champ bonus reste un bonus de fiche. Un choix de carrière pas encore atteint est grisé. On y coche aussi une maîtrise ou une expertise, une sauvegarde, ou un palier de résistance. Si un choix de carrière a fixé la valeur, le modal l’indique et permet de l’enlever. Sur un PNJ, « Scores de carrière » à côté des caractéristiques répartit les scores. « Compétences de carrière » à côté des compétences ouvre les sélecteurs de maîtrise et d’expertise de chaque palier. L’expertise n’offre que les compétences déjà maîtrisées à ce palier ou avant, classe comprise. Retirer une maîtrise plus tôt retire aussi l’expertise qui s’y appuyait. Un niveau pas encore atteint reste grisé mais modifiable. La réserve de Wakfu a son crayon, comme PV, PA et PM. Les choix de scores s’appliquent même si les caractéristiques étaient forcées. Monter la Vitalité recalcule les points de vie. Si le modificateur augmente, un bandeau propose **Recalculer les PV**. Le crayon des PV max ouvre le calculateur (dé, Vitalité, équipement, niveau ou montée). Le modal Full d’un PNJ ou d’un monstre prend presque toute la largeur.

## Tableau objets

La vue **Line** (`ItemLineRow`) reste courte : description sur 2 lignes, **bonus** via `ItemBonusEntriesDisplay` (`bonus_entries` ou chips `bonus`/`effect`), recette sur la fiche Full.

La vue **Colonnes** (`item-descriptors.js`) :

| Par défaut | Masqué (sélecteur de colonnes) |
| --- | --- |
| Image, nom, niveau (sm+), type (sm+), rareté (sm+), bonus (md+) | Description, résumé, prix, version Dofus |
| État (sm+) **si** `updateAny` | Métadonnées (id, dates, DofusDB…) |

Les en-têtes affichent `helper` / `general.tooltip` au survol (`TanStackTableHeader.vue`).

## Tableaux d’entités (filtres, tri, recherche)

Index server-side (`items`, `monsters`, `spells`, `resources`, `consumables`, `conditions`) : changer un filtre relance la requête (debounce) ; Réinitialiser vide `filters` (puis réapplique les défauts déclarés, s’il y en a) et revient à la page 1. Les multi-sélections partent en `filters[key][]` ; les plages (niveau, PA, stats créature) en `filters[key][min]` / `[max]`. Le **niveau** est un slider dual (`RangeDualCore`) dont les bornes viennent de tout le catalogue, pas de la page courante. L’**état** se coche en pastilles à point à droite de la recherche (défaut Jouable ; catalogue des états : hors Brut). Sur une page large, Filtre déplie les autres filtres sous cette ligne, puis les filtres actifs. Sur portable et dans les modals d’ajout, Filtre ouvre le tiroir du haut, un peu décollé du bord, avec un fond en verre léger. Les types et les autres listes se choisissent dans un menu select. PA, PO, PM et les booléens liés (ligne de vue, portée modifiable) sont dans les **filtres avancés**, avec l’icône et la couleur de la caractéristique (`icons/caracteristics/`, `filterCharacteristicMeta`). Il n’y a plus d’input texte sur les propriétés : la barre de recherche suffit. Les pastilles de liste (`filter.ui.layout: "chips"`) restent possibles si un filtre les demande. Le tri envoie `sorts[i][field]` avec l’alias SQL (`item_type` → `item_type_id`, `creature_level` via sous-requête). Les champs de saisie des filtres (recherche dans un multi) ne sont pas réinitialisés à chaque refetch : les défauts ne s’appliquent que si le filtre n’a pas encore de valeur, et les `initialFilterValues` ne remplacent une clé que si son contenu a vraiment changé.

Le catalogue **objets** coche par défaut les types utiles en jeu (amulette, armes, cape, dofus, trophée, etc.). Apparats, costumes et autres cosmétiques restent dans le filtre Type, décochés tant qu’on ne les demande pas.

Le catalogue **ressources** coche par défaut les types métier (bois, minerai, plante, cuir, runes de forgemagie, etc.). Quêtes, souvenirs, zones et essences de donjon restent dans le filtre, décochés.

Le catalogue **consommables** coche par défaut potions, nourritures, boissons, parchemins, pierres d’âme, objets utilisables, etc. Certificats, coffres, fées d’artifice et types d’événement restent dans le filtre, décochés.

Le catalogue **états** coche par défaut Brouillon, Auto, Jouable et Archivé. Brut (import Dofus) reste dans le filtre, décoché. Les effets mécaniques (ne pas être déplacé, invulnérable, etc.) apparaissent en chips sur les fiches et en colonne Effets.

Index client (`npcs`, etc.) : le filtre/tri/recherche portent sur le dataset déjà chargé ; la recherche cible le nom (et les colonnes `searchable`) même si le payload n’a pas de `cells` pré-générées.

### Sort depuis un monstre

Le payload tableau / fiche d’un monstre embarque les sorts liés **visibles du viewer**
(`visibleToUser`) avec `effect_usages_chips` (pas l’arbre `effects`). La fiche Full
montre ces sorts, les capacités et les aptitudes en tuiles carrées (`CreatureGrimoireRead`), sans
variantes ni toggle. Ailleurs, un clic ouvre `SpellViewMinimal` en `extended` :
effets + menu d’options à droite du titre (raccourcis selon la largeur, overflow
dans le dropdown). Si les chips manquent, un fetch `api.tables.spells?whitelist[]=`
complète la fiche.
