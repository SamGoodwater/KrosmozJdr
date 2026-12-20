# Atomic Design — IA

> Composants UI réutilisables.

## Attention

- `Btn` : `color` = teinte DaisyUI, `variant` = style (`glass`/`ghost`/`outline`/…). Une couleur passée en `variant` (`variant="primary"`) est remappée vers `color` + `glass` (compat) — les usages corrects ne changent pas.
- États de publication : jetons `--color-state-raw|draft|auto|playable|archived` (`_theme-states.scss`, `_app.save.css`). Brouillon = umber, auto = indigo ; brut/jouable = error/success.
- Niveaux (badges, degrés de sort) : tokens custom `--color-level-1` … `--color-level-30` (noir) en `@theme static` dans `_app.save.css` (évite la purge Tailwind) ; `Badge` `auto-scheme="level"` → `level-N` via `getTailwindTokenFromLabel` (pas de remapping `tone`). Utilisables comme `bg-level-12`.
- Thème sombre : fonds sémantiques shade 400 (success, warning, info…) avec `*-content` = encre foncée. Un texte clair sur ces aplats passe sous 2:1. Le composant `Badge` ne recalcule pas ce couple : les classes `badge-*` brutes et le composant lisent les mêmes jetons.
- `InputCore` : v-model via `vnode.props.onUpdate:modelValue` (pas `$attrs` — emits déclarés). `InputField` continue de passer `value` via `inputAttrs`.
- Tooltips hover (`Tooltip` / `OverlayTrigger`) : le panneau reste invisible (`visibility: hidden`, encore mesurable) jusqu’à `isPositioned` de Floating UI, pour ne pas apparaître en `top: 0; left: 0`. L’animation d’apparition ne touche que l’opacité, sinon elle écrase le `transform` Floating UI et le panneau saute depuis le coin. Ensuite, une infobulle de lecture seule laisse passer les clics tant que le pointeur n’y est pas entré (le pont CSS `overlay-hover-bridge` reste captant) ; une fois le pointeur dans le panneau, celui-ci le reprend pour rester ouvert. Un panneau interactif (`interactive`) capte tout de suite. Délai de fermeture `hoverCloseDelayMs`. Le survol du tooltip ne le ferme pas. Sur tactile (`hover: none` / `pointer: coarse`), le mode passe en **clic** + fermeture hors panneau (`canUseHoverOverlay`) — évite les tooltips collants sur fiches d’entité. Une seule surface : pas de `tooltip-floating-surface` empilé si `chromeless` / `glass=false` / `panelClass` déjà chromé. Classes de positionnement du déclencheur (`fixed`, etc.) via `triggerClass` — ou une `class` héritée — sur le nœud Floating UI (pas un enfant ; racine fragment span + Teleport). Mode `opaque` / dialog recherche : fond `base-100` solide. Le panneau recherche (`z-index: 1`) reste sous ce tooltip (`1200`), sinon le champ et la croix masquent le fond. `Tooltip` force `trigger="hover"` (sinon un slot `#content` = kind `component` basculait `auto` en clic).
- `Alert` (glass, défaut) : voile semi-opaque teinté (`.color-*` + `.bg-color-*-400`, mixin `bd-glass(lg)`), texte `base-content`. Même surface sur le HTML DaisyUI `.alert-info/success/warning/error` (`resources/scss/src/_alert.scss`). `glass=false` remet l’aplat DaisyUI.
- `Dropdown` ouvert depuis `EntityMinimalCard` : `useEntityMinimalCardOverlayHold` + `[data-dropdown-open]` (menu téléporté sur `body`, sinon la carte se replie et démonte le raccourci d’état).
- En-tête de page et lexique des actions : [page-header-actions.md](page-header-actions.md). `PageHeader` hors CMS / entités ; un seul « Enregistrer » par page (`usePageForms`) ; libellés via `Utils/atomic-design/actionLabels.js` (« Annuler les modifications », « Retour », « Fermer », jamais « Reset » / « Sauvegarder »).
- `GlassMenuItem` : `iconColorizeOnHover` = niveaux de gris au repos, couleurs au hover / actif (menu classes).

## Fichiers pivots

- `resources/js/Pages/Atoms/atoms.index.json`
- `resources/js/Pages/Molecules/molecules.index.json`
- `resources/js/Pages/Organismes/organisms.index.json`
- `resources/js/Pages/Atoms/`
- `resources/js/Pages/Molecules/`
- `resources/js/Pages/Organismes/`
