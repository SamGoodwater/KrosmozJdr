# Scrapping DofusDB — carte IA (degré 1a)

> Import des données depuis l'API DofusDB vers les entités KrosmozJDR. Pipeline config-driven en 4 étapes (Collecte → Conversion → Validation → Intégration), avec preview, jobs asynchrones et registres de types. Réservé aux admins.

## Quand lire ce nœud

- Importer/mettre à jour des entités depuis DofusDB.
- Modifier une règle de mapping (champ source → champ Krosmoz), un formatter, ou un mapping d'effet/caractéristique.
- Travailler sur l’atelier `/admin/content/dofusdb`, les jobs, ou les registres de types.

## Concepts clés

- **Pipeline** : `Collect` (HTTP + cache) → `Conversion` (mapping + formatters) → `Validation` (limites caractéristiques) → `Intégration` (écriture BDD + relations + images). Détail : [README](./README.md#pipeline).
- **Config-driven** : sources JSON dans `resources/scrapping/` ; règles de mapping runtime en **BDD** (`scrapping_entity_mappings` + targets). Détail : [README](./README.md#ou-modifier-le-mapping).
- **Jobs async** : import long via `app/Jobs/ProcessScrappingJob.php` (table `scrapping_jobs`, file `scrapping`). Sync atelier `RunProjectDataSyncJob` sur la même file.
- **UI atelier** : `/admin/content/dofusdb` (admin, password.confirm). Trois modes : **Récupérer** (`update_mode=draft_raw_auto_update`, nouvelles fiches en `raw`), **Mettre à jour** (case **Respecter auto_update** cochée par défaut → `auto_update`, décochée → `force`), **Compléter** (recherche `only_missing=1` côté serveur + import `update_mode=ignore`). Deep-link `?mode=retrieve|update|complete`. Raccourcis (cartes) sur `/admin/content`. Pas de mode « images seules » ni de preset `project:data sync` sur la page. Anciennes URLs `/scrapping` et `/admin/project-maintenance` redirigent. « Gérer les types » ouvre `/admin/content/types/{kind}` (`show_in_catalog` + `allow_scrap`).
- **Mappings spécialisés** : effets de sorts → `dofusdb_effect_mappings` ; bonus objets → `characteristic_object.dofusdb_characteristic_id`.
- **Conversion paramétrable** : les valeurs numériques passent par `convertCharacteristic` + `characteristic_key` → `conversion_formula` → limites. Les diagnostics conservent les cas à revoir. La réécriture JDR (simplifier un sort, générer un PNJ) n’est **pas** dans ce pipeline : cadrage [IA générative](../../IA/_ai.md). Vocabulaire : `KrosmozGameTerms` réécrit **désenvoûtable** → **dissipable** dans `pickLang` et les descriptions d’effets (`php artisan game-terms:rewrite-dissipable` pour les textes déjà en base).
- **Monstres** : niveau 1–30, caractéristiques principales 6–30, PA 3–14, PM 2–10, PO 0–10 ; résistances relatives par paliers `-100/-50/0/50/100`, sans conversion automatique vers les résistances fixes. Critique 0–3 ; Critique négatif et `criticalMiss` alimentent `failure_hit` 0–6. Image : champ `img` ou `gfxId` (`/img/monsters/{gfxId}.png`) ; URL DofusDB conservée si le téléchargement échoue.
- **Objets** : bonus/malus signés et bornes symétriques (caractéristiques ±4 +2 forgemagie, PA ±5, PM ±2 hors forgemagie) ; résistances relatives converties uniquement sur les panoplies en paliers `-2/-1/0/1/2`. Mapping item : `items.effect` = bonus Krosmoz converti ; `items.bonus` = JSON brut Dofus ; `resources`/`consumables`.`bonus` = bonus Krosmoz converti (`bonus_krosmoz`) — `effect` conso reste le texte de règles JDR.
- **Audit / gates** : `scrapping:audit` valide le socle ; `scrapping:run` active la gate pré-import par défaut (hors simulate / `--no-quality-gate`) ; après import `spell`, `scrapping:effects:quality-gate` (`--allow-empty` si `--id`/`--ids`). Checklist mass scrap : [SERVER_MASS_SCRAP.md](./SERVER_MASS_SCRAP.md).
- **Sécurité** : middleware `role:admin` + `password.confirm` sur `/api/dofusdb/*` (masse ; ancien préfixe `/api/scrapping` redirige en 307). Registres races / types : `/api/types/*` (`role:game_master` + `password.confirm`, policies `TypeRegistryPolicy` MJ+). Maj **unitaire** MJ+ : `POST /api/entities/{type}/{id}/dofusdb-refresh` (id local, policy `update`, throttle, pas de password.confirm). `allow_scrap` filtre l’**import de masse**, pas le bouton Sources d’une fiche déjà identifiée. Mode `images_only` : télécharge l’image, n’écrase pas champs / effets / pièces.
- **CLI** : `php artisan scrapping:setup` (socle) puis `scrapping:run` (exploitation). Masse sans `--id`/`--typeId` : `--type-mode=allowed` et `--race-mode=allowed` (défaut, `allow_scrap`). `--type-mode=all` / `--race-mode=all` pour tout récupérer. Liste vide (`raceIds=[]` / `typeIds=[]`) = pas d’appel DofusDB. En test : une race `allow_scrap` avec `dofusdb_race_id`, ou `race_mode=all`.

## Fichiers pivots

- `app/Services/Scrapping/Core/Orchestrator/Orchestrator.php` + `ScrappingPipelineFactory.php` — assemblage du pipeline.
- `app/Services/Scrapping/Core/Collect/CollectService.php` + `app/Services/Scrapping/Http/DofusDbClient.php` — collecte API.
- `app/Services/Scrapping/Core/Conversion/ConversionService.php` (+ `FormatterApplicator.php`, `ItemEffectsToBonusConverter.php`, `SpellEffects/SpellEffectsConversionService.php`) — conversion.
- `app/Services/Scrapping/Core/Integration/IntegrationService.php` — écriture BDD ; **création** en `state=raw` ; état de sort : jeton `raw` + liaison vers le canon `playable` (`ConditionCanonicalMapper`). **Monstres** : identité = `dofusdb_id` uniquement (pas le nom) — un Bouftou / Tofu JDR sans `dofusdb_id` n’est pas écrasé par le scrap, une fiche Dofus distincte est créée. Maj d’une **panoplie déjà en base** : contenu DofusDB seulement (`name`/`description`/`bonus`/pièces), **sans** réécrire `state`, `read_level`, `write_level`, `created_by`. Items : `price_calculated` via formule (pas de prix Dofus dans `price_custom`) ; consommables recalculés après recette.
- `app/Services/Scrapping/Core/Config/ConfigLoader.php` + `ScrappingMappingService.php` — config + mapping.
- `app/Services/Scrapping/Core/Search/MissingDofusDbSearchService.php` — pagination des IDs DofusDB absents (`only_missing`).
- `app/Jobs/ProcessScrappingJob.php` — exécution asynchrone.
- `routes/api/scrapping.php` — endpoints `/api/dofusdb` (search, preview, jobs, import, registries, catalogues). Noms de routes `scrapping.*`.
- `resources/js/Pages/Admin/Content/DofusdbWorkshop/Index.vue` + `resources/js/utils/scrapping/workshopMode.js` + `resources/js/Composables/scrapping/*` — UI atelier admin.
- `config/scrapping.php`, `resources/scrapping/config/` — configuration.

## Descendre

- [README humain](./README.md) — pipeline détaillé, où modifier le mapping, commandes, UI.
- Doc existante (L2) : `docs/features/scrapping/README.md` (notamment `PIPELINE_ET_MAPPING.md`, `Architecture/`, `EFFECTS_SYSTEM.md`).
