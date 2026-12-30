# Effets — IA

> Effets de sorts/objets et mappings DofusDB.

## Fichiers pivots

- **Sorts / équipements / traits / états (canal natif)** : `SpellDegree` / `SpellDegreeEffect` — morph `degreeable` (`Spell` | `Item` | `Consumable` | `CreatureTrait` | `Condition`)
  - `app/Models/SpellDegree.php`, `SpellDegreeEffect.php` (+ `pa_from_wakfu_reserve`, `exclude_allies`, `exclude_enemies`)
  - `app/Services/Spell/SpellDegreeResolver.php`, `SpellDegreeService.php`, `SpellDegreesSerializer.php`
  - Équipements : API `/api/items/{item}/degrees` (`ItemDegreeController`) ; UI profil `item` dans `SpellDegreesEditor`
  - Traits et états : API `/api/creature-traits/{creatureTrait}/degrees` et `/api/conditions/{condition}/degrees` ; édition profil `passive` (effets seuls). `CreatureDegreeBonusAggregator` applique les effets `booster` / `retirer` aux caractéristiques de la créature qui porte le trait ou l’état. Un total forcé ignore ces montants, comme l’équipement. Un dé compte pour sa moyenne.
  - `php artisan spells:migrate-degrees` (+ `--dry-run`, `--spell=`) : legacy `effect_spell` → `spell_degrees`
  - API : `GET/POST /api/spells/{spell}/degrees`, `PUT` bulk (`sync-bulk`), PATCH/DELETE degré,
    `materialize-effects`, sync effets. Mutations : `auth` + `SpellPolicy::update` (auteur|admin),
    pas un rôle MJ global — aligné sur le PATCH Inertia du sort.
  - `properties_source` sur `spell_degrees` : `own` | `previous` | `spell` (résolu par
    `SpellDegreeResolver`). Création de degré = copie matérialisée (props + effets, pas d’héritage
    d’effets par défaut).
  - UI édition : `SpellEditFormContent` — section **Effet** (`SpellDegreesEditor` +
    `SpellDegreeEditTabs` : onglets niveau + **+ Degré**) puis sous-effets
    (`SpellEffectEditorRow`, bouton **+ Sous-effet**). Définitions legacy
    (`SpellEffectsUnifiedSection` : recherche / lier / créer) en collapse fermé
    « Définitions liées (avancé) » après les degrés. Enregistrement unique (bulk degrés natifs,
    puis groupe d’effets legacy en JSON sans visite Inertia, puis sort). `submitGroupAsync`
    n’utilise pas Inertia `back()` : ça réinitialiserait le brouillon des degrés.
    `serializeEffectRowForApi` round-trippe aussi `value_min` / `value_max` / `dice_num` /
    `dice_side` / `logic_group` : `syncEffects` recrée les lignes, omettre ces clés les
    nullifie (dégâts migrés / legacy).
    Conteneurs partagés : `EntityEditGrid` / `EntityEditContainer`. Porteurs enrichis +
    `SpellHoldersPanel`. Affichage lecture : `SpellEffectsJournal.vue` (effets du degré) ;
    zone dans Utilisation (`SpellUsageAreaColumn`) ; formules `spellFormulaDisplay.js` +
    `SpellFormulaPartsInline` (Bonus au survol, critique dés doublés si absent sur Frapper).
    Minimal : pastilles degré en `stack` ; compact = niveau actif seul (`collapseInactive`,
    sans révélation hover) ; étendu = toute la pile.
  - Portée UI compacte `x` / `x-y` (`po_min` + `po_max` en stockage) ; propriétés effectives du
    degré actif dans Full, premier degré dans Minimal/Line/table
  - Globaux sur `Spell` (pas sur les degrés) : `element`, `target_type`, `ritual_available`,
    résolution, `allows_reaction`. `area` existe aussi sur `Spell` comme repli sans degré.
    Zone : sélecteur de formes + notation Krosmoz.
  - UI layout : grille 2 cols (descriptif | hors degrés ; communes repliées) ;
    degrés & effets pleine largeur ; métadonnées tout en bas, pleine largeur, repliées.
    Header compact (retour, porteurs, vue texte, formules,
    état, options, annuler/reset, supprimer, enregistrer).
  - Effets : élément/carac (icônes couleurs), créature (`params.creature_id`), état,
    `value_formula` + `value_formula_crit`, `duration_formula`, `scope` visible (pas dans Avancé);
    `monster_id` legacy OK. Affichage : si `value_formula` est vide, la ligne reprend
    `params.value` (retrait de PA/PM, bonus chiffré, texte d’un effet « autre »).
    `SpellDegreeEffectParamsRules` liste ces clés (et un catch-all `params.*`) : `validated()` les omettrait sinon, et la synchro recrée les lignes sans elles.
  - Bonus auto Frapper/Soigner : `params.auto_bonuses` (bool `all`, `modifiers`, `damages`|
    `heals`, `consumable`) — couche d’ajout à `value_formula` (dédup), pas de réécriture.
    Absent = affichage legacy (DO selon élément). Éditeur `EffectAutoBonusesEditor` sous
    la formule ; composeur `spellAutoBonuses.js` + `abbreviateDamageFormula` /
    `abbreviateHealFormula` (3ᵉ arg). Seed « tout true » à la création / changement d’action.
  - Facteurs multiples (`params`) : `applies_to` (`caster`|`targets`|`caster_and_targets`),
    `value_up_to` (bool, « jusqu’à » la formule), `trigger_turn` (int 0..255, défaut 0 =
    au lancer ; 1 = début du tour n+1 du lanceur ; durée part du déclenchement ; pas de
    nouveau jet ; 0 omis en base), `conditions` (left/op/right + join AND/OR),
    `value_rules` (`replace`|`add`|`subtract`). Placeholders : `[clé]` / `[clé:caster]` =
    lanceur, `[clé:target]` = cible (ancienne forme `[caster:clé]` encore lue). UI
    `EffectConditionList` / `EffectValueRulesEditor` (brouillon local, lignes vides OK) ;
    `FormulaExpressionInput` liste au focus. Champ « Déclenchement » dans
    `SpellEffectEditorRow`. Affichage « Si … : », pastille applies_to, « jusqu’à »,
    règles ; Full (`SpellEffectsJournal`) groupe par tour ; Minimal/Line badge
    `formatTriggerTurnLabel`. Ancien lien ET/OU entre effets retiré de l’éditeur natif.
  - Vocabulaire UI : **effet** (= ancien sous-effet) ; catalogue technique `SubEffect` conservé
- `app/Models/Effect*.php`, `app/Models/ObjectEffect.php` — encore utilisés objets + legacy sorts
- `GET /api/object-effects` — liste par fiche ; `view` sur le parent + `visibleToUser` sur le monstre invoqué (session `web`)
- `app/Services/Effect/` (`SpellNestedPreviewSerializer` : chips d’aperçu sur sorts liés)
- `app/Services/Scrapping/Core/Conversion/SpellEffects/` — après intégration, `rebuildFromLegacy` miroir natif
- `app/Support/DofusHyperlinkText.php` (libellés d’états `{{spell,…::Nom}}`)
- `app/Support/KrosmozGameTerms.php` — désenvoûtable → dissipable
- `app/Services/Condition/ConditionCanonicalMapper.php` — jeton Dofus → état JDR `playable`
- `php artisan conditions:remap-canonical` — recolle `condition_spell` + `params.condition_id`
- `php artisan spells:sync-elements` — aligne `spells.element` sur les éléments des sous-effets
- Affichage sorts : `spell_degrees` prioritaire ; `effects_definitions` legacy en repli
- `Spell::visibleToUser` / `EntityDisplayVisibilityService::constrainQueryToViewer` (listes)
- `GET /api/effects/definitions` — recherche defs legacy / liaison sort (payload edit allégé)
- `POST /api/effects/spell-effects` — crée une définition (degré 1, `initial_sub_effects` optionnels) et la lie au sort depuis la fiche (pas de redirection admin)
- Fiche sort : `spellHolders` (monstres, PNJ, classes) + degrés natifs `spell_degrees`
- Édition zone : `parseAreaNotationParts` / `buildAreaNotation` / `getAreaShapeEditorHelp` (`areaNotation.js`) + UI `AreaNotationEditor`
- Libellés vues : Unique, Ligne de N (aussi `rect` 1×N), Rectangle de X par Y, Croix de N (le centre ne compte pas, minimum 1), Cercle de X à Y seulement pour un anneau (rayon min > 0) ; un cercle plein `circle-0-R` s’affiche en rectangle de côté 2R+1. Icône = forme affichée (`AreaNotation::displayShape`, `getAreaDisplayShape`). Schéma : case d’impact plus foncée. Changement de niveau : halo `DegreeValueFlash` sur coût, portée, zone, lancers, durée, résolution et lignes d’effet.
- Select action sous-effet : `formatSubEffectSelectLabel` (`subEffectLabels.js`) — libellé FR, valeur = id
- `GET /api/effects/effects?q=&per_page=` — index paginé
- `GET /api/effects/for-entity` et `GET /api/effects/usages` : middleware `web` + `view` parent
- `scrapping:effects:reapply-mappings` — reclasse les `autre` déjà mappés
- Canal sorts : `spell_degrees` (natif) + `effects_definitions` (legacy jusqu’à bascule)
- Invisibilité Dofus 150 → `appliquer-etat` (state 250)
- `database/seeders/DofusdbEffectMappingSeeder.php`

## Effets temporaires de fiche

- Table `creature_temporary_effects` : cible, source (`consumable` / `spell` / `capability`), lanceur éventuel, libellé, texte, icône, durée affichée, `payload` (bonus éphémères, états, soin).
- Service `CreatureTemporaryEffectService`. Consommer : `POST …/consumables/{consumable}/consume`. Poser un sort ou une capacité : `POST …/temporary-effects`. Retirer : `DELETE …/temporary-effects/{temporaryEffect}`. Liste : `GET /entities/creatures/{creature}/temporary-effects`.
- Durée posée : palier de la source, puis `consumables.duration` / durée capacité, puis `duration_formula` de l’effet. Une durée **Instantané** s’applique tout de suite (soin, bouclier, PV temporaires) et n’entre pas dans `creature_temporary_effects` ; les lignes déjà posées avec cette durée sont masquées. Un buff (`1 tour`, jusqu’au prochain repos long) reste un effet temporaire. À l’affichage, une durée stockée vide relit la source ; `En cours` seulement s’il n’y a toujours rien. `resolved-stats` injecte les bonus persistés dans `ephemeralValues`. Un repos retire tout seul les effets dont la durée s’arrête à ce repos : une heure ou « repos court » au repos court, « jusqu’au prochain repos long » au repos long. Sinon on retire l’effet à la main si la fiche est éditable. Repos PNJ : `GET/POST /entities/npcs/{npc}/rest`.
- UI : `CreatureTemporaryEffects.vue`. L’épuisement de séance reste affiché en plus.

## Historique de fiche

- Table `creature_action_logs` : `creature_id`, `actor_user_id` nullable, `kind` (`consumable` / `spell` / `capability` / `aptitude` / `skill` / `dice` / `vitals` / `sheet` / `effect`), `summary`, `payload` JSON, `created_at`.
- Service `CreatureActionLogService`. Liste : `GET /entities/creatures/{creature}/action-logs` (même visibilité que la fiche, filtre `all|effects|session|sheet`). Séance : `POST` authentifié, droit `update` de la coquille PNJ ou monstre (`logPlayAction`).
- UI : bouton **Historique** sur les fiches Full PNJ et monstre (`EntityViewFullWrapper` `showHistory`), panneau `CreatureActionHistoryModal`.

## Hors périmètre

- Page contenu : `/admin/content/dofusdb-effect-mappings`
- Triage `autre` / effectId sans clé : [MAPPINGS_HORS_PERIMETRE.md](./MAPPINGS_HORS_PERIMETRE.md)
- Retrait définitif de `effect_spell` pour les sorts : après audit migration complète

## Liens

- Scrapping : [../scrapping/_ai.md](../scrapping/_ai.md)
- Caractéristiques : [../characteristics/_ai.md](../characteristics/_ai.md)
- Scrap serveur : [../scrapping/SERVER_MASS_SCRAP.md](../scrapping/SERVER_MASS_SCRAP.md)
