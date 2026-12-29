# Journal de table — IA

> Chat persisté : messages et jets, personnel ou de scénario.

## Quand lire

- Panneau de table, `/r`, `/mp`, `/mj`, double-clic de fiche, droits `scenario_user`.

## Règles

- Invité : pas de journal persisté.
- `scenario_id` null = journal personnel de `user_id`.
- Scénario : créateur, pivot `scenario_user`, ou admin. Public seul insuffisant.
- Jets serveur : `DiceFormulaService`. Avantage / désavantage = deux lancers, total extrême.
- `/r` drapeaux n’importe où : `-a` avantage, `-d` ou `-b` désavantage, `-mp @Nom`, `-mj`. Priment sur le mode d’en-tête. Jet privé seulement avec un scénario.
- Jet de fiche : le serveur relit le bonus (`CreatureRuntimeStatsService`), formule `1d20+bonus`. Le client n’envoie pas le total. Dans un journal de scénario, mêmes droits d’incarnation que le chat (créature liée + attribuée, ou MJ+) ; le journal personnel n’exige qu’une fiche lisible.
- Jet contre la mort : d20 serveur, succès si ≥ 10 ; la fiche note un cœur, un crâne, deux crânes sur un 1, ou +1 PV et compteur à zéro sur un 20.
- Formule de séance (`health`, `shield`, `temp`, `hit_dice`) : le client envoie la formule, le serveur lance en normal et renvoie le total.
- Relance = nouveau message (`origin_roll_id`). Un jet ne s’édite pas. Jet incarné : mêmes droits `assertCanSpeakAs` que pour publier.
- Message privé (`recipient_user_id`) : auteur, destinataire, admin. L’effacement du destinataire ne rend pas le privé public (`recipient_user_id` inchangé ; hard-delete en cascade).
- Locuteur `speaker_creature_id` : joueur si attribué (`scenario_creature_user`) ; MJ+ toute créature liée au scénario.
- Attribution : rôle ≥ joueur pour soi ; MJ+ pour un autre. Une créature, un joueur par scénario.
- Couleur de bulle : table `play_log_journal_colors` par journal (`scenario_key` 0 = personnel) et locuteur (soi ou créature). Repli `users.play_log_color` puis palette. Portrait PNJ sans image : logo de classe (`logo_male`, sinon symbole).

## Routes (`auth`)

- `GET /play-log?scenario_id=&after_id=`
- `POST /play-log` texte, `/r` `/roll`, `/mp`, `/mj` ; `speaker_creature_id`
- `PATCH /play-log/{message}` texte
- `POST /play-log/{message}/reroll` `{ mode }`
- `POST /play-log/rolls` jet de fiche
- `PATCH /play-log/color` `{ play_log_color, scenario_id?, creature_id? }`
- `GET|POST|DELETE /play-log/assignment`

## Fichiers

- Tables `play_log_messages`, `play_log_journal_colors`, `scenario_creature_user` ; colonne `users.play_log_color` (repli)
- `app/Services/PlayLog/*`, `PlayLogController`, `routes/web/play-log.php`
- UI : `PlayLogPanel.vue`, `usePlayLogStore.js`, hôte `Main.vue`
- Attribution : options Full PNJ / monstre (`pageDetail`)
- Double-clic : scores, sauvegardes, compétences, initiative, touche, jets contre la mort
- Panneau Santé / dés de vie : un lancer de formule part aussi dans le journal
- UI jet : icône + nom + total ; formule et détail au survol ; cadre `border-glass-xs` teinté caractéristique ou élément
- Panneau : même image et mêmes voiles que `Main.vue`, cadrage `right center`, flou `24px` / `brightness(0.5)` ; non épinglé = plus transparent + `backdrop-blur` ; bord gauche `border-glass-l-md`
