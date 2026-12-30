# Database — IA

> Schéma MySQL et seeders.

## Fichiers pivots

- `database/migrations/`
- `database/seeders/`
- `database/seeders/data/` — JSON versionnés (items, panoplies, consommables, 19 classes `playable`, 19 passifs + capacités de classe 3/9/14, sorts de classe **12 choix**/classe ≈30–32 variantes, **36** invocations, 28 monstres JDR, 5 PNJ Incarnam) + PHP `playable-breeds.php` (présentation des 19 classes) et `playable-specializations/*.php` (11 fiches ; blocs `aptitudes` → table `aptitudes` + pivot `aptitude_specialization`)
- Tables `aptitudes` + `aptitude_specialization` (palier) + `aptitude_creature` (aptitudes ajoutées à un monstre) ; commande `entities:migrate-specialization-aptitudes` pour basculer d’anciennes Capability spé passives.
- `npcs.official_id` / `auto_update` : upsert seeder `jdr:npc:incarnam:…`, `auto_update = false`. `npcs.sheet_mastery` : écarts de maîtrise ou d’expertise posés depuis la fiche, appliqués avant le palier de carrière. `creatures.failure_hit` / `failure_hit_context` : bonus d’échec critique (0 = 1-), distinct du bonus de critique. `creatures.wakfu_reserve` / `wakfu_reserve_context` : total forcé ou bonus de la réserve de Wakfu. `creatures.life_dice` : dé de vie de la fiche (sinon classe ou formule monstre). `creatures.life_dice_total` : part des dés.
- Pivot `creature_item` : `quantity`, `equipped`, `slot`, `slot_index` (inventaire vs kit porté).
- Table `creature_temporary_effects` : effets temporaires d’une créature (source consommable, sort ou capacité, lanceur éventuel, durée affichée copiée depuis la source, bonus et soin dans `payload`). Une durée `Instantané` n’y est plus posée. Consommables jouables : `consumables.duration` renseigné (`Instantané` ou jusqu’au prochain repos long).
- Table `creature_action_logs` : historique d’une créature (`kind`, `summary`, `payload`, `actor_user_id` nullable). Lecture avec la fiche ; écriture séance si la coquille est éditable.
- Table `play_log_messages` : journal de table (`user_id`, `scenario_id` nullable, `creature_id` nullable, `recipient_user_id` nullable, `speaker_creature_id` nullable, `kind` `text|roll`, `body`, `payload` JSON, `edited_at`). Personnel si `scenario_id` est null. Message privé si `recipient_user_id` est renseigné.
- Pivot `scenario_creature_user` : une créature attribuée à un joueur par scénario. Table `play_log_journal_colors` : couleur `*-800` par journal (`scenario_key`, 0 = personnel) et locuteur (`speaker_user_id` ou `speaker_creature_id`, l’autre à 0). `users.play_log_color` : repli global.
- Favoris user : table `user_favorites` (`user_id`, `entity_type`, `entity_id`)
- Jobs console admin : table `project_console_jobs` (domaine, %, sortie filtrée)
- Réglages IA métier : table `ia_generation_settings` (JSON `payload`, surcharge de `resources/ia/generation.json`)
- Astuces écran de chargement : table `loading_tips` (`body`, `url` nullable, `featured`, `is_active`, `duration_seconds` 2–30 défaut 8) — admin `/admin/loading-tips` (pas Contenu)
- Colonnes JSON/TEXT MySQL : pas de `DEFAULT` SQL non-NULL (erreur 1101). Défaut applicatif `User::$attributes` (`notification_channels`) et registres de types (`show_in_catalog` / `allow_scrap`). Totaux créature composables (`res_fixe_*`, etc.) : `NULL` = composition, pas `'0'`.
- Classes : visuels `breeds.symbol_full` / `symbol_bw` / `logo_male` / `logo_female` / `image_full_male` / `image_full_female` (alias `image`/`icon`) via `BreedImagePaths`.
- `conditions.canonical_condition_id` : FK self nullable, jeton Dofus → état JDR `playable`. `conditions.description` : `longText`, sans max de validation.
- Grimoire : `is_public` (défaut `true`) sur `npcs`, `monsters`, `items`, `panoplies`, `capabilities`, `spells`, `conditions`, `consumables`. Table `entity_user_shares` (`shareable_type`, `shareable_id`, `user_id`, `can_edit`, `can_share`, `granted_by` ; la ligne seule vaut lecture). `creatures.created_by` est nullable : supprimer un compte ne supprime plus ses créatures. Pivots `capability_campaign`, `capability_scenario`, `condition_campaign`, `condition_scenario`.

## Liens

- Entités : [../../features/entities/_ai.md](../../features/entities/_ai.md)
- Scrapping : [../../features/scrapping/_ai.md](../../features/scrapping/_ai.md)
