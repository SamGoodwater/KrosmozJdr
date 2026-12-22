# Journal de table — IA

> Chat persisté : messages et jets, personnel ou de scénario.

## Quand lire

- Panneau de table, `/r`, double-clic de fiche, droits `scenario_user`.

## Règles

- Invité : pas de journal persisté.
- `scenario_id` null = journal personnel de `user_id`.
- Scénario : créateur, pivot `scenario_user`, ou admin. Public seul insuffisant.
- Jets serveur : `DiceFormulaService`. Avantage / désavantage = deux lancers, total extrême.
- Jet de fiche : le serveur relit le bonus (`CreatureRuntimeStatsService`), formule `1d20+bonus`. Le client n’envoie pas le total.
- Relance = nouveau message (`origin_roll_id`). Un jet ne s’édite pas.

## Routes (`auth`)

- `GET /play-log?scenario_id=&after_id=`
- `POST /play-log` texte ou `/r` `/roll`
- `PATCH /play-log/{message}` texte
- `POST /play-log/{message}/reroll` `{ mode }`
- `POST /play-log/rolls` jet de fiche

## Fichiers

- Table `play_log_messages`
- `app/Services/PlayLog/*`, `PlayLogController`, `routes/web/play-log.php`
- UI : `PlayLogPanel.vue`, `usePlayLogStore.js`, hôte `Main.vue`
- Double-clic : scores, sauvegardes, compétences, initiative, touche, jets contre la mort
