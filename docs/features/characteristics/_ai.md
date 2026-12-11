# Caractéristiques — IA

> Valeurs, formules, limites, normes et composition base / objets / contexte.

## Quand lire ce nœud

- Modifier une formule, une limite ou une norme de caractéristique.
- Comprendre comment une fiche monstre / PNJ calcule ses stats selon le niveau.
- Brancher l’UI (sélecteur de niveau, popover de décomposition, édition de formules).

## Concepts clés

- **Définitions** : la **base** est la source de vérité ; les JSON sous `database/seeders/data/characteristic-definitions/` sont une copie versionnée. Au seed (ex. `project:dev`), création seule des lignes absentes ; réécriture volontaire via `project:seed --overwrite`. Export base → JSON : `scrapping:seeders:export --characteristics` (aussi branché sur `project:backup` hors prod). Objets ciblés : `item_type_dofus_ids` (IDs DofusDB). Reprise : `php artisan characteristics:definitions-apply --item-types`.
- **Nature** : colonne `characteristics.nature` (`descriptif` | `intrinsic` | `bonus_malus` | `buff_debuff` | `action_value`) + lien `intrinsic_characteristic_id` (bonus/malus et buff/débuff → intrinsèque créature). Indépendant du groupe.
- **Groupes** : `creature`, `object` (item+panoply), `spell`, **`consumable`**, **`profile`** (classe/spé/monstre, maîtrises). Ressources hors système. Seed JSON : `characteristic-definitions/{group}/`.
- **Libellés** : `name` (complet), `short_name` (compact), `medium_name` nullable (« abrégé long », vues Full). Fallback affichage : `medium_name → short_name → name`. Densités carte → propriété : `icon` → `icon-only`, `labeled` → `short`, `spacious` → `medium`. Inline : icône + libellé + valeur sur une ligne (`truncate` / `min-w-0`). Admin : champ « Abrégé long ». Seeds prioritaires : mods / saves / DD créature.
- **Share Inertia** : `CharacteristicMetaByDbColumnService` expose `helper` / `descriptions`, `nature`, `limit_min` / `limit_max`, `medium_name`. Cache `characteristics:frontend:v12` (+ `limit_absolute`, `advised_weak_by_level` / `advised_max_by_level` = paliers très faible et très fort, une valeur par niveau). Alias colonnes stockage `save_*_bonus` / compétences `*_bonus` → meta `*_creature` (`CreatureComposableBonusMetaAliases`, aussi côté store JS). Sort : `byCharacteristicKey` = pivots sans `db_column` (caractéristique `actions_spell` et ses surcharges par slug, montants d’effet).
- **Limites** : `min`/`max` (fixes ou dépendant du niveau). **Absolues** (`characteristic_creature.limit_absolute`) : bornent la partie permanente au runtime — mods `-2`/`min(floor([level_creature]/4)+2,7)` (monstre `-2`/`10`), compétences + sauvegardes ±15 (monstre ±20), bonus maîtrise 0–6. **Souples** : le reste (validation, clamp conversion/scrapping, UI). Sans niveau, `getLimits` renvoie l'intervalle le plus large sur 1–20. Scores principaux PJ `max=24`. Convention signée `min = −|max|` (sauf level/hostility/dés/non numériques). `MonsterCharacteristicLimitExpander` : outil ±50 % non appliqué aux limites absolues.
- **Composition** : formule créature **complète** (intrinsèques + `*_object` + `*_consumable` + `*_spell`). `[base]` = colonne, sinon `default_value` (0 si total explicite). PA, PM, PO, invocations : pas de formule de progression ; un bonus remplace le défaut (total = bonus + équipement), un total forcé est la saisie seule. Équipement compté seulement si niveau créature ≥ niveau objet (`required_level` sur `items.lines`). Termes `buff_debuff` = **éphémères** (0 hors combat, injectables via `resolve(..., $ephemeralValues)`) : `permanent = borne_absolue(formule(éph=0)+contexte)`, `total = permanent + éphémère`. Lignes : `ephemeral`, `permanent`, `capped`. Repli : formule sans `*_object` → couche objets (qualité `creatureFormulaMissingObjectTerm` si un JSON object existe). Admin : liste des termes éphémères détectés dans la formule. Wakfu 0–9 via `min`/`max` ; invoc. + plafond maîtrise. Maîtrises via `ProfileMasteryResolver` (`*_mastery_profile`). Toute formule a un `formula_display` ; créature = texte joueur abrégé (`mod. Int + équip.`), sans conso/sort ni clé brute, objet = table réelle. Contrôles `formulaDisplayCoverageIssue` / `formulaDisplayIssue`. Détail : [COMPUTED_VALUES.md](./COMPUTED_VALUES.md).
- **DO mult.** : colonne composable `do_fixe_multiple` (`fixed_damage_multiple_creature`), visible dans Dommages.
- **Grammaire** : `{ expression }` + suffixe d’arrondi ; domaines `[x-y]` / `[ndX]` **à l’intérieur** d’une formule, uniquement sur le niveau. Hors formule, `LevelSyntax` : liste `2;4;5;7`, fourchette `3|5` ou `{formule}|{formule}` (première borne ≤ seconde), dé `2d6` ou `{formule}d{formule}`. Le tiret n’est pas une fourchette (un `1-5` entier déjà saisi reste lisible). Jamais un dé et une fourchette ensemble. `LevelDomainResolver` / `useCharacteristicLevel` (1–30, max 20). Select fiche : personnalisé 1–30 + option **Brut** (`CreatureLevelSelect`) dès qu’un `total_raw` existe. Hors Brut, les tables/formules de colonne sont évaluées au niveau choisi. Bonus de fiche (`*_context`) : formule **ou** table JSON via `FormulaResolutionService` (arrondi inférieur). Un total forcé numérique `0` ou vide laisse la formule.
- **Affichage tableau** : JSON `{"characteristic","1":…}` décodé par `buildFormulaTableView` (`formulaConfig.js`) en tranches (`1–2`, dernière `16+`). Rendu : `CharacteristicFormulaRichText` (charte, infobulle kref, fiche).
- **DD de sauvegarde** : six intrinsèques `save_dc_{strength,intelligence,agility,chance,vitality,wisdom}_creature` = `10 + mod. + *_object + *_consumable + *_spell` (pas de maîtrise). Bonus arme ±5, sans forgemagie ; buffs conso/sort ±5. Limites souples −22/+22 (monstre −30/+30). Pas de conversion Dofus. Affichage : 4ᵉ ligne du stack `AbilityScoreStack` (`saveDcKey` dans `CREATURE_ABILITY_STAT_DEFS`).
- **Runtime créature** : `CreatureRuntimeStatsService` → source unique des totaux, compétences, sauvegardes et limites pour Vue (`—` avant chargement, aucun calcul métier local), avec `levels[]` pour le sélecteur de niveau. Les bonus d’équipement sont injectés sous la clé formule groupe objet (`strength` → `[strength_object]`, pas `[strength_creature_object]`). Endpoint `resolved-stats` : `CreaturePolicy::viewResolvedStats` (visibilité monstre/PNJ) + objets `visibleToUser` avant agrégation. Les métadonnées calculées sont découvertes depuis les définitions créature sans whitelist PHP.
- **Conversion Dofus** : `conversion_formula` puis clamp `min`/`max` du pivot (pas de bornes dans la formule). Signé buff/débuff : `sign(d)*f(|d|)`. Dégâts sort ±80 ; éléments sort (`fixed_damage_*`, `fixed_resistance_*`, `res_*`) tous formulés.
- **Bonus équipement (MJ)** : `EquipmentBonusTableService` projette `formula` JSON par bandes 1–2…19–20 + types d’item ; API `GET /api/characteristics/equipment-bonus-table` (rôle ≥ MJ).
- **Admin (fiche)** : barre collée en haut du panneau (`Index.vue`) — nom, état, Lier, Enregistrer, Supprimer sur une ligne (retour à la ligne si ça ne tient pas). Enregistrer reste visible au scroll et n’est actif qu’après une modification. Clé formule et badge de groupe masqués sous `lg` / `sm`.
- **Runes de forgemagie (public)** : `ForgemagieRuneTableService` filtre `characteristic_object` sur `forgemagie_max > 0` + `rune_price_per_unit` non nul, joint `characteristic_object_item_type` (vide = tous les équipements) ; API `GET /api/characteristics/forgemagie-rune-table`. Source de vérité des prix : la base, pas les règles.
- **Prix équipements / consommables** : `EquipmentPriceCalculator` (bonus × `base_price_per_unit` + 150×niveau + 200×rareté), `ConsumablePriceCalculator` (somme recette), `EntityPriceRecalculator`. Plus de multiplicateur puissance.
- **Normes générées** : `norms_formula` → `NormsGridGenerator` → `norms_grid` (`[level]`, `[power]`, `[clé]`). Option `norms_power_coefficients` : formule au palier neutre puis × coefs (incompatible avec `[power]`). Grille bornée au `min`/`max` de la ligne. Conditions : `value` nombre ou texte (`auto_success`). Inclut consumable/profile. Cmd `characteristics:regenerate-norms`. Budget ± (`buff_debuff` / `bonus_malus`) : UI `±N` si min < 0 < max ; fit `characteristics:fit-norms-budget-formulas`. Hub admin `/admin/content/balance`.
- **Fiche joueur (card)** : `GET /api/characteristics/{key}/card?group=&entity=` (`CharacteristicCardService`) — descriptions, défaut, `formula_display`, limites (+ `limits_by_level` si dépendantes). Front : `useCharacteristicCard` + `CharacteristicInfoPanel` (tooltips / kref / effets / booléens). Pas de décomposition des couches côté joueur.
- **Panneau MJ** : `CharacteristicGmPanel` + `CharacteristicGmButton` (`group` ≠ `entity`) — onglets Barème (`NormsViewer`), Calcul (couches runtime, fiche créature seulement), Conversion, Propriétés. Le bouton ouvre la molécule `Modal` (Teleport `body` + `showModal`), pas un `<dialog class="modal">` inline (sinon fond assombri sans boîte sous `overflow-x-clip` / entête fixed).
- **Barèmes** : `CharacteristicScalesTool` (5 groupes + `group=all`) — onglets Barème / Conversion / Propriétés, **sans** Calcul ni extras sort (dés au survol des cellules). Menu Outils → **Barèmes**. Template CMS `spell_reference_scales` = présélection. `dommages_spell` = `round(4*pow([level],0.56))` × coefs paliers (4 / 15 / 21 aux niv. 1 / 10 / 20) ; soin/bouclier/PV temp dérivés ; `vol_vie_spell` = 0,3×dégâts. Cumul des décalages de niveau borné à ±4 (`NormsResolver`, `useNormsReader`). Dés : `diceEquivalents.js`.
- **Bonus équipements** : `items.effect` = objet plat Krosmoz jouable `clé → int` (source runtime, validation API, filtres). `items.bonus` = JSON brut Dofus (traçabilité / reconversion). Agrégation : `KrosmozItemBonusDecoder` (`effect` puis `bonus`). Audit/repair : `items:audit-bonus-compatibility`, `items:repair-bonus-compatibility` (jamais `playable`). Grille IA : `ia:equipment-grid --refresh-drafts` (bonus par slot 2.6.1).
- **Consommables** : groupe dédié (`*_consumable`) ; buff/débuff + valeurs d'action (`soin_consumable`, `bouclier_consumable`, `pv_temporaires_consumable`) + `duration_consumable`. `ObjectEffect` remappé depuis les anciennes clés objet.
- **Wakfu** : formule créature `[mastery_bonus_creature]+min([wakfu_recharge_object],3)`. Lien `intrinsic_characteristic_id` remplace les alias en dur objet→créature.
- **Invocations** : base 1, total plafonné par `mastery_bonus_creature`.
- **Groupes d’affichage** : manifeste `creatureCharacteristicGroups.manifest.js` — Combat (sans CA), Contrôle (CA + esquives / tacle / critique), Dommages (`touch`, `heal_bonus`, DO fixes / mult.), compétences (bonus `*_bonus` hors `heal_bonus` / `save_*`). Même découpage pour minimal / line / full / aperçu / onglets d’édition.
- **Édition** : case « Modifier la valeur », bonus (`*_context`) puis « Forcer le total », via `CreatureComposableCharacteristicsPersister` / `CharacteristicFormulaField` (monstre/PNJ). Formule générale affichée ; un tableau par niveau suit l’aperçu. Aide syntaxe commune, infobulle propre à chaque saisie. Une catégorie à la fois (onglets collés). Ligne : min, défaut, max, et fourchette conseillée du barème au niveau regardé (très faible à très fort). Monstre : part des dés et calculateur de PV à côté de la formule de PV. Les cartes prennent toute la largeur du bloc, comme le niveau. Vue minimale (icônes, couleurs, compétences à 0 + noms abrégés) au niveau choisi, recalculée via `POST entities.creatures.resolvedStatsPreview` (brouillon non persisté). Bouton œil : surimpression, sans colonne à droite. Maîtrises profil persistées sur `monsters` / `breeds` / `specializations` (`ProfileMasteryColumns`) ; plus d’écriture `*_mastery` sur `creatures`.

## Fichiers pivots

- `app/Services/Characteristic/Formula/FormulaExpressionParser.php`
- `app/Services/Characteristic/Domain/LevelDomainResolver.php`
- `app/Services/Creature/Runtime/CreatureRuntimeStatsService.php`
- `app/Support/Creature/CreatureComposableColumns.php`
- `app/Support/Profile/ProfileMasteryColumns.php`
- `app/Services/Creature/Runtime/ProfileMasteryResolver.php`
- `app/Enums/CharacteristicNature.php`
- `resources/js/Utils/Entity/creatureCharacteristicGroups.manifest.js`
- `resources/js/Utils/Entity/buildCreatureCharacteristicGroups.js`
- `resources/js/Utils/Entity/buildCreatureCompetenceGroups.js`
- `resources/js/Utils/characteristic/formulaGrammar.js`
- `resources/js/Pages/Molecules/data-input/CharacteristicFormulaField.vue`
- `resources/js/Pages/Molecules/data-display/AbilityScoreStack.vue`
- `resources/js/Pages/Organismes/data-display/CharacteristicsCard.vue`
- `database/seeders/*CharacteristicSeeder.php`
- `app/Services/Characteristic/Reference/EquipmentBonusTableService.php`
- `app/Services/Characteristic/Pricing/EquipmentPriceCalculator.php`
- `app/Services/Characteristic/Pricing/ConsumablePriceCalculator.php`
- `app/Services/Characteristic/Pricing/EntityPriceRecalculator.php`

## Liens

- Doc humaine : [README.md](./README.md), [COMPUTED_VALUES.md](./COMPUTED_VALUES.md)
- Scrapping : [../scrapping/_ai.md](../scrapping/_ai.md)
- Effets : [../effects/_ai.md](../effects/_ai.md)
- Vues entités : [../../frontend/entity-views/_ai.md](../../frontend/entity-views/_ai.md)
