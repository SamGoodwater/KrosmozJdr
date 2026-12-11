# Inventaire — code inutilisé / obsolète

> Livrable du plan **Analyse du code inutilisé**. Classement seulement : **aucune suppression** dans ce passage.
> JSON machine (graphe complet) : [UNUSED_CODE_INVENTORY.json](./UNUSED_CODE_INVENTORY.json).
> État : après lot A déjà appliqué (orphelins certains hors WIP).

## Méthode

1. Graphe d’imports Vue (`resources/js`) + `Inertia::render` PHP.
2. Usages dynamiques : `resolveEntityViewComponent`, templates CMS, `loadInertiaPageComponent` / `CellRenderer`.
3. Vérification manuelle des candidats (faux positifs de nom, tests seuls, doc seule).
4. Features larges : menu / routes / stubs documentés (`QUICK_CREATE_UNSUPPORTED_TYPES`).

Ne comptent pas comme usage produit : le fichier lui-même, `*.index.json`, `docs/`, les tests seuls.

## Volumes

| Couche | Total | Branché | Primitive | Candidat orphelin |
| --- | ---: | ---: | ---: | ---: |
| Atoms | 70 | 9 | 60 | 1 |
| Molecules | 260 | 250 | 10 | 0 |
| Organisms | 95 | 93 | 2 | 0 |
| Pages Inertia | 77 | 77 | 0 | 0 |
| Admin pages / panneaux | 36 | 36 | 0 | 0 |
| Layouts | 6 | 5 | 1 | 0 |

Les primitives (Btn, InputCore, Modal…) restent hors suppression, même peu utilisées.

---

## Design system

### Candidat à suppression (certain hors WIP)

| Fichier | Parent produit | Classement |
| --- | --- | --- |
| [`Atoms/action/EntityActionButton.vue`](../../resources/js/Pages/Atoms/action/EntityActionButton.vue) | aucun | **Test seul** — cité par `useDofusDbReferenceStore.test.js` + commentaire dans `useEntityActionDispatcher.js`. `EntityActions` ne l’importe pas. |

### Primitives à conserver (exemples clés)

Atoms génériques : `Btn`, `Dropdown`, `Icon`, `Image`, `Modal`, `Tooltip`, `Loading*`, cores input (`*Core` dont `DateCore` / `FilterCore` / `RangeCore` / `RatingCore` sans Field dédié). Voir le JSON pour la liste complète (`status: primitive`).

### Branché (glob / entité / CMS)

- Toutes les vues `*View*` / `*LineRow*` / `*Edit*` sous `Molecules/entity/` présentes dans `ENTITY_COMPONENT_MAP` → **garder, branché** (même sans import statique).
- Templates CMS sous `Organismes/section/templates/{clé}/` → **garder, branché** (clé `template` en base).

### Pliage possible

**114** fichiers avec un seul parent produit (hors vues entité dynamiques et hors CMS). Décomposition Atomic Design en général intentionnelle — ne pas plier en masse.

Exemples notables (hors `/entity/`) :

| Fichier | Parent unique |
| --- | --- |
| `Atoms/data-display/CharacteristicBadges.vue` | `Molecules/data-display/CharacteristicGroup.vue` |
| `Atoms/data-display/CharacteristicBoolean.vue` | `Molecules/data-display/CharacteristicGroup.vue` |
| `Molecules/action/PageSaveActions.vue` | `Molecules/layout/PageHeader.vue` |
| `Molecules/data-display/NormsChart.vue` | `Organismes/data-display/NormsViewer.vue` |
| `Molecules/feedback/NotificationToast.vue` | `Organismes/feedback/NotificationContainer.vue` |
| `Molecules/header/AlmanaxHeaderBadge.vue` | `Layouts/Header.vue` |

Flag machine : `foldPossible: true` dans le JSON.

---

## Pages Inertia et vues d’entité

| Périmètre | Verdict |
| --- | --- |
| 77 pages sous `Pages/Pages/` | Toutes ont un `Inertia::render` → **garder, branché** |
| 36 fichiers Admin (pages + `_components`) | Branchés (Inertia ou parent admin) |
| Vues entité dynamiques | Branchées via `resolveEntityViewComponent` |
| Anciennes pages `resource-type` Show/Edit | Déjà absentes (lot A) ; routes `show`/`edit` redirigent vers le registre admin |

Aucun candidat page orpheline restant.

---

## Features larges (peut-être obsolètes / WIP)

Stack encore câblée (modèles, contrôleurs, routes, pages Index/Show/Edit, tables API, recherche globale, kref, favoris). Quick-create désactivé. **Décision produit : garder — hors nettoyage.**

| Domaine | Symptôme | Verdict |
| --- | --- | --- |
| Campagnes | Pages + routes ; `QUICK_CREATE_UNSUPPORTED` ; doc front : navigation page « plus tard » | Feature large WIP |
| Scénarios | Idem | Feature large WIP |
| Boutiques (shops) | Idem | Feature large WIP |

Pas de feature « morte » (zéro écran **et** zéro route) hors du lot A déjà traité.

---

## Backend (uniquement si écran mort)

Aucun écran **mort confirmé** restant après le lot A (WIP exclus).

| Élément | Note |
| --- | --- |
| `EntityActionButton` | Front seul — pas de contrôleur dédié |
| Routes `entities.resource-types.show\|edit` | Redirects stables vers registre admin — à conserver |
| Redirects [`content-legacy-redirects.php`](../../routes/admin/content-legacy-redirects.php) | Anciennes URL encore valides — à conserver |
| PHPStan unused global | **Hors périmètre** comme liste de suppression |

---

## Déjà traité (lot A, hors ce livrable analyse)

Orphelins certains retirés (wrappers, Fields orphelins, anciens formulaires user, pages `resource-type` Show/Edit jamais rendues, alias dépréciés, etc.). `*Core` input conservés. Test Wakfu migré vers `ActionPointCost.wakfu.test.js`.

---

## Hors périmètre

- Props / features inutilisées **dans** un atom encore branché (pas de gain de fluidité runtime attendu).
- `private/archive/` : déjà hors app.
- Contenu de jeu (`private/game/`).

---

## Prochaine étape (autre plan)

1. Trancher `EntityActionButton` : réintégrer dans `EntityActions`, ou supprimer + adapter le test DofusDB.
2. Ne pas ouvrir de purge backend globale.
3. Optionnel : props jamais passées sur atoms branchés ; pliages un-par-un seulement si un parent reste trivial après revue.
