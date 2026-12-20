# Database — IA

> Schéma MySQL et seeders.

## Fichiers pivots

- `database/migrations/`
- `database/seeders/`
- `database/seeders/data/` — JSON versionnés (items, panoplies, consommables, 19 classes `playable`, 19 passifs + capacités de classe 3/9/14, sorts de classe **12 choix**/classe ≈30–32 variantes, **36** invocations, 28 monstres JDR, 5 PNJ Incarnam) + PHP `playable-breeds.php` (présentation des 19 classes) et `playable-specializations/*.php` (11 fiches ; blocs `aptitudes` → table `aptitudes` + pivot `aptitude_specialization`)
- Tables `aptitudes` + `aptitude_specialization` (palier) + `aptitude_creature` (aptitudes ajoutées à un monstre) ; commande `entities:migrate-specialization-aptitudes` pour basculer d’anciennes Capability spé passives.
- `npcs.official_id` / `auto_update` : upsert seeder `jdr:npc:incarnam:…`, `auto_update = false`. `npcs.sheet_mastery` : écarts de maîtrise ou d’expertise posés depuis la fiche, appliqués avant le palier de carrière. `creatures.failure_hit` / `failure_hit_context` : bonus d’échec critique (0 = 1-), distinct du bonus de critique. `creatures.wakfu_reserve` / `wakfu_reserve_context` : total forcé ou bonus de la réserve de Wakfu.
- Pivot `creature_item` : `quantity`, `equipped`, `slot`, `slot_index` (inventaire vs kit porté).
- Favoris user : table `user_favorites` (`user_id`, `entity_type`, `entity_id`)
- Jobs console admin : table `project_console_jobs` (domaine, %, sortie filtrée)
- Réglages IA métier : table `ia_generation_settings` (JSON `payload`, surcharge de `resources/ia/generation.json`)
- Astuces écran de chargement : table `loading_tips` (`body`, `url` nullable, `featured`, `is_active`, `duration_seconds` 2–30 défaut 8) — admin `/admin/loading-tips` (pas Contenu)
- Colonnes JSON/TEXT MySQL : pas de `DEFAULT` SQL non-NULL (erreur 1101). Défaut applicatif `User::$attributes` (`notification_channels`) et registres de types (`show_in_catalog` / `allow_scrap`). Totaux créature composables (`res_fixe_*`, etc.) : `NULL` = composition, pas `'0'`.
- Classes : visuels `breeds.symbol_full` / `symbol_bw` / `logo_male` / `logo_female` / `image_full_male` / `image_full_female` (alias `image`/`icon`) via `BreedImagePaths`.
- `conditions.canonical_condition_id` : FK self nullable, jeton Dofus → état JDR `playable`. `conditions.description` : `longText`, sans max de validation.

## Liens

- Entités : [../../features/entities/_ai.md](../../features/entities/_ai.md)
- Scrapping : [../../features/scrapping/_ai.md](../../features/scrapping/_ai.md)
