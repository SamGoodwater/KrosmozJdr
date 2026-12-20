# Scrapping DofusDB

Le scrapping importe des données du jeu Dofus depuis l'API **DofusDB** et les convertit en entités KrosmozJDR (sorts, objets, ressources, consommables, monstres, classes, panoplies…). Le système est **config-driven** : la source de vérité du mapping est en base de données (bootstrappée depuis des fichiers JSON), pas dans le code.

### Conversion des monstres

Le niveau d'un monstre utilise l'échelle Dofus 1–300 vers Krosmoz 1–30 :
`floor([d]/10)`, puis limitation entre 1 et 30. Les niveaux Dofus 1 à 9 produisent
donc un niveau Krosmoz 1.

Les autres conversions propres aux monstres suivent ces principes :

- les six caractéristiques principales utilisent une courbe non linéaire entre 6 et 30 ;
- PA, PM, PO, esquives, Tacle et Fuite conservent leur valeur, avec des limites plus larges que les personnages ;
- les résistances Dofus deviennent des paliers relatifs `-100`, `-50`, `0`, `50` ou `100` ; elles n'alimentent pas les résistances fixes ;
- le bonus critique Dofus (`criticalHitBonus`) devient un bonus Krosmoz rare de 0 à 3 ; un Critique négatif et l’Échec critique (`criticalMiss`, s’il est présent) alimentent le bonus d’échec 0 à 3 ; le soin est ramené linéairement de 5–40 vers 0–7 ;
- les Kamas ne sont pas importés depuis un monstre ;
- l’image vient du champ `img`, sinon de `gfxId` (`https://api.dofusdb.fr/img/monsters/{gfxId}.png`). Le PNG n’est pas indexé par l’id de fiche. Si le téléchargement Media Library échoue (ou `--noimage`), l’URL DofusDB est tout de même écrite sur `creatures.image`.

### Conversion des objets et panoplies

Les effets numériques des objets sont convertis avec des formules signées : un malus Dofus reste un bonus
Krosmoz négatif, dans une plage symétrique. Les caractéristiques principales sont limitées à `±4` (+2 forgemagie), les PA
à `±5` et les PM à `±2`, hors marge de forgemagie.

Les résistances en pourcentage sont ignorées pour les objets individuels et restent disponibles dans le
JSON brut. Pour les panoplies, elles deviennent des paliers de `-2` à `2` aux seuils `-50`, `-20`, `8`
et `13`. L'ID DofusDB `0` est volontairement ignoré car il regroupe des effets techniques hétérogènes ;
les dommages multi-éléments utilisent l'ID `16`.

À l’intégration, le **prix Dofus n’est plus versé dans `price_custom`** des équipements : `EntityPriceRecalculator` écrit `price_calculated` (formule bonus + niveau + rareté). Les ressources conservent le prix Dofus dans `price`. Les consommables sont recalculés après attache de la recette (somme des ingrédients).

Accès **réservé aux administrateurs** : les routes API de masse passent par `role:admin` + `password.confirm`. L’atelier UI est `/admin/content/dofusdb` (même confirmation). `/scrapping` et `/admin/project-maintenance` redirigent vers cet atelier. La maj **unitaire** depuis une fiche est ouverte aux MJ+ (`POST /api/entities/{type}/{id}/dofusdb-refresh`). Une panoplie **déjà en base** ne voit pas son `state` / ses droits / son auteur réécrits par l’intégration : seuls nom, description, bonus et pièces sont mis à jour.

## Pipeline

```mermaid
flowchart TD
  Config["ConfigLoader + ScrappingMappingService\n(source.json, entities/*.json ; mapping runtime = BDD)"]
  Collect["Collecte — CollectService + DofusDbClient\nHTTP, pagination, cache, enrichissements"]
  Normalize["Normalisation (sorts uniquement)\nSpellGlobalNormalizer"]
  Convert["Conversion — ConversionService + FormatterApplicator\nchemin source -> formatters -> champs modele\nItemEffectsToBonusConverter, SpellEffectsConversionService"]
  Validate["Validation — CharacteristicLimitService\nmerge, clamp min/max par caracteristique"]
  Integrate["Integration — IntegrationService\necriture BDD (creatures, spells, items, panoplies...)"]
  Relations["Relations — RelationResolutionService (optionnel)\nimport des entites liees (drops, invocations)"]
  Config --> Collect --> Normalize --> Convert --> Validate --> Integrate --> Relations
```

Le pipeline est assemblé par `ScrappingPipelineFactory::createDefault()` (ou `Orchestrator::default()`), dépendances résolues via le conteneur Laravel. Pour les imports longs, l'exécution passe par `app/Jobs/ProcessScrappingJob.php` (suivi en table `scrapping_jobs`).

### Robustesse et diagnostics

- Les mappings sont validés avant conversion : chemin source, cibles, formatters et formules liées.
- Un formatter inconnu bloque explicitement la conversion au lieu d'être ignoré.
- `runMany()` isole les erreurs par élément et retourne `itemResults`, les compteurs `success` / `errors` et les diagnostics.
- Les conversions pilotées par une caractéristique exposent une trace : valeur brute, formule, résultat calculé et clamp éventuel.
- Une caractéristique ou un effet non mappé produit une revue manuelle ; l'import des autres données peut continuer en état `raw`.
- La prévisualisation web affiche les revues manuelles et les traces de conversion dans une section dédiée.

## Création Intelligente V1

La conversion des objets utilise maintenant une couche norm-aware minimale :
- `ItemEffectsToBonusConverter` filtre les bonus incompatibles avec le type d'équipement lorsque la caractéristique définit `allowed_item_type_ids`.
- `NormAwareEntityProcessor` enrichit la preview des items avec `_smart_creation` : puissance seedable, rapport aux `norms_grid`, signature de bonus et `price_calculated` indicatif.
- Les services purs sont testables sans base : `NormsResolver`, `PowerCoefficientAssigner`, `EquipmentPriceCalculator`, `DuplicateEquipmentSignatureChecker`.

Cette v1 enrichit la preview et prépare l'import normé sans forcer de snap automatique à l'écriture. Les imports continuent de passer par les validations min/max existantes.

La conversion borne les nombres ; elle ne produit pas un design JDR (sorts lisibles à table, PNJ cohérents). Ce chantier est cadré dans [IA générative](../../IA/README.md) (non implémenté).

## Où modifier le mapping

| Type de règle | Où | Support |
| --- | --- | --- |
| Chemin source → cible (`level`, `name`…) par entité | **BDD (runtime)** | `scrapping_entity_mappings` + `scrapping_entity_mapping_targets`. Bootstrap via `ScrappingEntityMappingSeeder` (data `database/seeders/data/scrapping_entity_mappings.php`). |
| Id caractéristique DofusDB → caractéristique Krosmoz (bonus objets/panoplies) | **BDD** | colonne `dofusdb_characteristic_id` sur `characteristic_object` (seeder `DofusdbCharacteristicIdSeeder`). |
| EffectId DofusDB → sous-effet Krosmoz (effets de sorts) | **BDD** (fallback PHP) | table `dofusdb_effect_mappings` (seeder `DofusdbEffectMappingSeeder`). |
| Formules / limites de conversion (niveau, vie, attributs) | **BDD** | `characteristic_creature`, `characteristic_object`, `characteristic_spell` (`formula`, `min`, `max`, `conversion_formula`). |

Vocabulaire : un **formatter** est une fonction whitelistée appliquée à une valeur extraite (ex. `dofusdb_level`), enregistrée dans `FormatterApplicator`. Un **`from_path`** est un chemin en notation point dans les données brutes (ex. `spell_global.apCost`). Une **target** est un couple `(model, field)`.

Les textes Dofus **désenvoûtable** / **Désenvoûtable** / **DÉSENVOÛTABLE** deviennent **dissipable** (casse conservée) via `KrosmozGameTerms`, appliqué par `pickLang` et par les descriptions d’effets de sorts. Relancer `php artisan game-terms:rewrite-dissipable` après un import ancien. Les noms *Désenvoûtement* ne sont pas renommés.

## Routes API (extrait)

Toutes préfixées `/api/dofusdb` (`routes/api/scrapping.php`, noms `scrapping.*`). Ancien préfixe `/api/scrapping` : redirect 307.

- `GET /config`, `GET /meta` — configuration et métadonnées.
- `GET /search/{entity}` — recherche (collecte seule, sans intégration). Query `only_missing=1` : uniquement les IDs DofusDB absents en local ; `meta.total` = nombre de manquants (pagination serveur).
- `GET /preview/{type}/{id}`, `POST /preview/batch` — aperçu Brut / Converti / Krosmoz.
- `POST /jobs`, `GET /jobs`, `GET /jobs/{id}`, `POST /jobs/{id}/cancel` — jobs asynchrones.
- `POST /import/{class|monster|item|resource|consumable|spell|panoply}/{id}`, `POST /import/batch|range|all` — import.
- `GET|PATCH /resource-types`, `/item-types`, `/consumable-types` (+ `/pending`, `/decision`…) — registres de types.
- `GET /dofusdb/item-types`, `/monster-races` — catalogues DofusDB.

Les types d'objets/ressources/consommables et les races de monstres sont gérés **en BDD** (`item_types`, `resource_types`, `consumable_types`, `monster_races`) ; les catalogues DofusDB sont exposés par des services dédiés (`DofusDbItemTypesCatalogService`, `DofusDbMonsterRacesCatalogService`).
À l'import d'un monstre, `monster_race_id` reçu du mapping représente l'identifiant de race DofusDB :
l'intégration le résout vers la clé locale et crée une race brouillon si elle manque.

### Conversion des sorts

Le niveau de sort provient du niveau minimal Dofus et non du grade : il est divisé par 10 puis borné à
1–20. Les paramètres globaux sont bornés aux plafonds Krosmoz (portée 20, 6 lancers/tour, 4/cible,
10 tours de relance). Les bonus utilisés par les sous-effets sont convertis par leurs définitions
`*_spell` : critique et échec de 0 à 5 (un Critique négatif devient de l’échec), résistances relatives par paliers, résistances fixes, soins, initiative et
dégâts fixes.

L'identifiant DofusDB `16` alimente les dégâts fixes multi-éléments ; `103` désigne la puissance d'arme
et ne doit pas être utilisé à cette fin. Les métadonnées `castInLine`, `castInDiagonal`, type de cible,
cumul maximal et délai global sont normalisées séparément des effets.

Pour les effets, `diceNum` et `diceSide` sont des bornes minimale et maximale DofusDB, et non une notation
de dés. La plage est convertie en formule Krosmoz avant intégration ; la formule brute reste disponible
uniquement pour diagnostic. Les variantes négatives sont importées comme retraits, les vols de PA/PM
comme vols de caractéristiques, et les effets critiques disposent de leur propre formule convertie.

La zone et l’élément d’un sort ne sont pas importés depuis les champs globaux : ils sont déduits des
sous-effets de chaque degré. Les restrictions de lancement, le cumul maximal et le délai global sont
clampés à partir de leurs définitions `*_spell`, puis le snapshot des mappings est régénéré depuis ces
règles.

## Commandes CLI

| Commande | Rôle |
| --- | --- |
| `php artisan scrapping:setup` | Initialise le socle (migrations + seeders caractéristiques/mappings). Variantes `--fresh`, `--skip-migrate`. |
| `php artisan scrapping:run` | Collecte / preview / import. Masse : `--type-mode=allowed` / `--race-mode=allowed` (défaut, `allow_scrap`) ; `--id` / `--typeId` / `--type-mode=all` pour outrepasser. |
| `php artisan scrapping:seeders:export` | Exporte les données BDD vers `database/seeders/data/*`. |
| `php artisan scrapping:types:seed` | Extrait les item-types depuis l'API puis seede les types. |
| `php artisan scrapping:effects:map` | Propose des mappings effectId → sous-effet. |
| `php artisan scrapping:audit` | Audite sans écriture les mappings, formules manquantes et mappings d'effets incomplets (`--json`, `--fail-on-review`). Les entités `catalogOnly` (ex. `monster-race`) sont ignorées. |
| `php artisan scrapping:effects:quality-gate` | Seuils conversion effets (couverture, mappings, `value_converted`). |
| `php artisan characteristics:audit-definitions` | Structure + qualité des JSON de caractéristiques. |

Hors `--simulate`, `scrapping:run` exécute **par défaut** `scrapping:audit --fail-on-review`
avant toute écriture. Si l’import inclut `spell`, `scrapping:effects:quality-gate` tourne ensuite.
Un import ciblé (`--id` / `--ids`) passe `--allow-empty` : un sort sans niveaux d’effet
ne doit pas faire échouer la gate globale (base encore vide). Un scrap de masse reste strict
(`expected_rows=0` = échec). Désactivation explicite : `--no-quality-gate` (diagnostic uniquement).

Checklist scrap serveur : [SERVER_MASS_SCRAP.md](./SERVER_MASS_SCRAP.md).

Les sorts locaux dont le `dofusdb_id` renvoie 404 côté API sont archivés (`state=archived`,
`auto_update=false`) : ils restent consultables mais ne sont plus candidats aux resync auto.

## UI (admin)

- Atelier : `resources/js/Pages/Admin/Content/DofusdbWorkshop/Index.vue` (route `/admin/content/dofusdb`), modes **Récupérer** / **Mettre à jour** / **Compléter** (`?mode=`). Checkboxes de propriétés (tout/rien, image incluse), relations, état `raw` à la création. Recherche = compteur ; tableau léger optionnel ; import via jobs `/api/dofusdb`. Compléter = `only_missing` serveur + `update_mode=ignore`. Mettre à jour = une case Respecter auto_update. Cartes d’entrée sur `/admin/content` (`Dashboard/Index.vue`).
- Tableau optionnel : `ScrappingLightTable.vue`. Composables `resources/js/Composables/scrapping/*`, modes `resources/js/utils/scrapping/workshopMode.js`.
- Registres de types : page commune `/admin/content/types/{kind}`. `show_in_catalog` = marque « en jeu » dans le registre admin (plus un pré-coche des catalogues) ; `allow_scrap` = import / maj DofusDB. Déplacement équipements ↔ ressources ↔ consommables.
- Maj unitaire MJ : panneau sur la fiche (`POST /api/entities/{type}/{id}/dofusdb-refresh`), pas l’atelier. `allow_scrap` filtre l’import de masse, pas Sources sur une fiche déjà identifiée.

## Pour aller plus loin

- `docs/features/scrapping/README.md` — flux complet et points de modification.
- `docs/features/scrapping/README.md` — architecture config-driven.
- `docs/features/effects/README.md` — système d'effets (normalisation + bonus).
- `docs/features/scrapping/README.md` — mapping champ par champ.
