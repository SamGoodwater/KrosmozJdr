<?php

declare(strict_types=1);

/**
 * Pages « L'Essentiel » : aide-mémoire après une première lecture des règles.
 *
 * Aligné sur `private/game/rules` (canons sept. 2026). Court, chapitré, avec
 * lien vers le livre pour le détail. Shortcodes {@code [[kref:…]]} convertis
 * par {@see PageSeeder} via {@see KrefShortcodeReplacer}.
 *
 * @return array<string, array{
 *   title: string,
 *   slug: string,
 *   icon: string|null,
 *   menu_order: int,
 *   intro_title: string,
 *   intro_html: string,
 *   download_catalog?: array{slug: string, title: string, settings: array<string, mixed>},
 *   sections: list<array{slug: string, title: string, html: string}>,
 *   include_reference_table?: bool
 * }>
 */
return [
    'bien-demarrer' => [
        'title' => 'Bien démarrer',
        'slug' => 'essentiels-bien-demarrer',
        'icon' => null,
        'menu_order' => 10,
        'intro_title' => 'À quoi ça sert',
        'intro_html' => '<p>Assez pour <strong>jouer une séance</strong> et pour <strong>MJ une campagne</strong> sans relire le tome. Un seul jeu de chiffres — le livre détaille. Livre : [[kref:page:regles-1-introduction|Règles]].</p>'
            .'<p>d20 · [[kref:characteristic:action_points_creature|PA]] · [[kref:characteristic:movement_points_creature|PM]] · [[kref:characteristic:range_creature|PO]] (portée) · round 6 s. Monde : le <strong>Krosmoz</strong>, les <strong>Douze</strong>, les <strong>kamas</strong>.</p>',
        'download_catalog' => [
            'slug' => 'telechargements',
            'title' => 'Téléchargements',
            'settings' => [
                'groups' => ['essentiel'],
            ],
        ],
        'sections' => [
            [
                'slug' => 'plan',
                'title' => 'Les chapitres',
                'html' => '<ol>'
                    .'<li>[[kref:page:essentiels-differences-dd|Si tu viens de D&D]] — écarts avec la 5e</li>'
                    .'<li>[[kref:page:essentiels-creation-personnage|Créer son personnage]] — budget, classe, spé</li>'
                    .'<li>[[kref:page:essentiels-actions-hors-combat|Hors combat]] — tests, surprise, temps</li>'
                    .'<li>[[kref:page:essentiels-combat|Combat]] — tour, tacle, réaction</li>'
                    .'<li>[[kref:page:essentiels-sante-etats|Santé, états, repos]] — PV, 0 PV, repos</li>'
                    .'<li>[[kref:page:essentiels-sorts-aptitudes|Sorts, capacités, aptitudes]] — lancer + rappels de fiche</li>'
                    .'<li>[[kref:page:essentiels-economie-progression|Équipement et progression]] — loot, XP, kamas</li>'
                    .'<li>[[kref:page:caracteristiques|Caractéristiques]] — bornes et formules</li>'
                    .'</ol>'
                    .'<p>Puces MJ : [[kref:pageSection:essentiels-bien-demarrer@essentiels-bien-demarrer-mj|Bien démarrer — MJ]].</p>'
                    .'<p>Tables de jeu : [[kref:page:bibliotheque-breed|Bibliothèques]].</p>',
            ],
            [
                'slug' => 'mj',
                'title' => 'Puces MJ',
                'html' => '<ul>'
                    .'<li><strong>DD</strong> : 15, −5 / +5, pas de jet si trivial — [[kref:page:regles-1-2-concepts-de-base|1.2.1]]</li>'
                    .'<li><strong>PNJ / monstre</strong> : gabarit + fiches Garde / Bouftou — [[kref:page:regles-5-1-ressources-mj|5.1.2]]</li>'
                    .'<li><strong>Budget rencontre / XP</strong> : [[kref:page:regles-5-1-ressources-mj|5.1.3]] · [[kref:page:regles-5-2-principes-dequilibrage|5.2.5]] (ex. 2 combats + quête ≈ 450 XP niv. 1)</li>'
                    .'<li><strong>Trésor / kamas</strong> : [[kref:page:regles-5-1-ressources-mj|5.1.4]] · [[kref:page:regles-5-3-tables-de-reference|5.3.2 / 5.3.5]]</li>'
                    .'<li><strong>Agressivité</strong> : 6 niveaux — [[kref:page:regles-3-2-combat|3.2.1]] · [[kref:page:regles-4-2-les-creatures|4.2.4]]</li>'
                    .'<li><strong>Météo / langues</strong> : [[kref:page:regles-5-3-tables-de-reference|5.3.3]] · [[kref:page:regles-4-1-lunivers|4.1.4–4.1.5]]</li>'
                    .'</ul>',
            ],
            [
                'slug' => 'jets',
                'title' => 'Jets',
                'html' => '<p><strong>1d20 + mod. + [[kref:characteristic:mastery_bonus_creature|maîtrise]]</strong> (si maîtrisée ; expertise = ×2 <strong>à la place</strong>). DD courant <strong>15</strong> (5 trivial → 30 quasi impossible). Le seuil se lit sur le dé : échec 1- et critique 20+ par défaut ; l’équipement peut élargir ces zones. Opposé : le plus haut gagne. Avantage / désavantage : relance le d20.</p>'
                    .'<p>MJ : base 15, <strong>−5 / +5</strong> selon le contexte ; <strong>pas de jet</strong> si trivial ou impossible. Ajuste au niveau (15 est dur au niv. 1).</p>'
                    .'<p>Maîtrise = <strong>1 + ⌊niveau/4⌋</strong> (+1 → +6). Expertise = double, max 3 (niv. 9 / 15 / 20).</p>'
                    .'<p>→ [[kref:page:regles-1-2-concepts-de-base|Concepts]] · [[kref:page:regles-3-5-competences|Compétences]]</p>',
            ],
            [
                'slug' => 'ressources',
                'title' => 'Ressources',
                'html' => '<table>'
                    .'<thead><tr><th></th><th>Base</th><th>Max</th><th>Combat</th><th>Hors combat</th></tr></thead>'
                    .'<tbody>'
                    .'<tr><td>[[kref:characteristic:action_points_creature|PA]]</td><td>6</td><td>12</td><td>Full chaque tour (sorts de classe)</td><td>Via [[kref:characteristic:wakfu_reserve_creature|Wakfu]]</td></tr>'
                    .'<tr><td>[[kref:characteristic:movement_points_creature|PM]]</td><td>3</td><td>6</td><td>Full chaque tour</td><td>Libre</td></tr>'
                    .'<tr><td>[[kref:characteristic:range_creature|PO]]</td><td>0</td><td>6</td><td>Portée + PO</td><td>—</td></tr>'
                    .'<tr><td>[[kref:characteristic:wakfu_reserve_creature|Wakfu]]</td><td>[[kref:characteristic:mastery_bonus_creature|Maîtrise]] + équipement (max +3)</td><td>—</td><td>Capacités et sorts appris</td><td>1 pt = 1× tes [[kref:characteristic:action_points_creature|PA]] max</td></tr>'
                    .'</tbody></table>'
                    .'<p>Initiative : 1d20 + modificateur d\'[[kref:characteristic:intelligence_creature|Intelligence]] + bonus d\'équipement. [[kref:characteristic:armor_class_creature|CA]] = 10 + <strong>mod.</strong> [[kref:characteristic:vitality_creature|Vitalité]] + bouclier / équipement.</p>'
                    .'<p>Combat <strong>significatif</strong> (enjeu réel) : les dieux rendent tes PA chaque tour, <strong>pour tes sorts de classe seulement</strong>. Capacités et sorts appris puisent toujours dans le Wakfu. Combat sans enjeu : le MJ coupe la régénération — 1 pt Wakfu = 1× PA max.</p>',
            ],
            [
                'slug' => 'boucle',
                'title' => 'Temps',
                'html' => '<p>Round / tour = <strong>6 s</strong>. Donjon : minutes. Ville / nature : heures. Voyage : jours. Repos → [[kref:page:essentiels-sante-etats|Santé]].</p>',
            ],
        ],
    ],
    'differences-dd' => [
        'title' => 'Si tu viens de D&D',
        'slug' => 'essentiels-differences-dd',
        'icon' => null,
        'menu_order' => 15,
        'intro_title' => 'Pour qui connaît la 5e',
        'intro_html' => '<p>Le squelette est celui de <strong>D&amp;D 5e</strong> : d20, niveaux 1–20, avantage, repos, 0 PV. Le combat et le personnage viennent de <strong>Dofus</strong>. Cette page suffit pour jouer ; le livre détaille.</p>'
            .'<p>→ [[kref:page:regles-1-1-presentation-du-jeu|Concept]] · [[kref:page:essentiels-bien-demarrer|Bien démarrer]]</p>',
        'sections' => [
            [
                'slug' => 'reste',
                'title' => 'Ce qui reste',
                'html' => '<ul>'
                    .'<li><strong>Jet</strong> — 1d20 + mod. + [[kref:characteristic:mastery_bonus_creature|maîtrise]] (expertise = ×2 <strong>à la place</strong>). Avantage / désavantage : relance le d20.</li>'
                    .'<li><strong>DD</strong> — 5 à 30, base 15. Opposé : le plus haut gagne.</li>'
                    .'<li><strong>Temps et grille</strong> — round 6 s, case 1,5 m, diagonale libre. Abri +2 / +5 / total.</li>'
                    .'<li><strong>0 PV</strong> — jets contre la mort (10+). 3 succès = stable, 3 échecs = mort. 1 = deux échecs, 20 = 1 [[kref:characteristic:life_points_creature|PV]].</li>'
                    .'<li><strong>Repos</strong> — court 1 h (dés de vie, un seul entre deux longs) ; long 8 h, [[kref:characteristic:life_points_creature|PV]] et Wakfu au complet.</li>'
                    .'</ul>'
                    .'<p>La maîtrise monte plus lentement : <strong>1 + ⌊niv./4⌋</strong> (+1 aux niv. 1–3, +6 seulement au niv. 20).</p>'
                    .'<p>Un critique ou un échec se lit sur le <strong>dé</strong> (20+ / 1- par défaut) pour les attaques, les tests et les sauvegardes. Métiers et forgemagie restent 1 / 20 naturels.</p>',
            ],
            [
                'slug' => 'personnage',
                'title' => 'Le personnage',
                'html' => '<table>'
                    .'<thead><tr><th>D&amp;D 5e</th><th>Ici</th></tr></thead>'
                    .'<tbody>'
                    .'<tr><td>Force</td><td>[[kref:characteristic:strength_creature|Force]] — sorts et armes <strong style="color:#d7b899">Terre</strong></td></tr>'
                    .'<tr><td>Dextérité</td><td>[[kref:characteristic:agility_creature|Agilité]] — <strong style="color:#86efac">Air</strong>, et la Fuite</td></tr>'
                    .'<tr><td>Constitution</td><td>[[kref:characteristic:vitality_creature|Vitalité]] — PV, et la [[kref:characteristic:armor_class_creature|CA]]</td></tr>'
                    .'<tr><td>Intelligence</td><td>[[kref:characteristic:intelligence_creature|Intelligence]] — <strong style="color:#fca5a5">Feu</strong>, et l’initiative</td></tr>'
                    .'<tr><td>Sagesse</td><td>[[kref:characteristic:wisdom_creature|Sagesse]] — soins, esquive [[kref:characteristic:action_points_creature|PA]]/[[kref:characteristic:movement_points_creature|PM]]</td></tr>'
                    .'<tr><td>Charisme</td><td>[[kref:characteristic:chance_creature|Chance]] — <strong style="color:#93c5fd">Eau</strong>, social, et le [[kref:characteristic:tackle_creature|Tacle]]</td></tr>'
                    .'</tbody></table>'
                    .'<p>Mod. = ⌊(score − 10) / 2⌋. Création : les six à <strong>8</strong>, <strong>10 points</strong> (une carac à 6, une fois, pour +2). Plafond de score <strong>14 + ⌊niv./2⌋</strong> (14 au niv. 1, 24 au niv. 20), plus <strong>+8</strong> d’équipement. Aux niv. <strong>4, 10, 16</strong> : <strong>2 points ou 1 trait</strong> (jusqu’à 6 pts via la classe).</p>'
                    .'<p><strong>19 classes</strong> Dofus, une seule (pas de multiclassage). La <strong>spécialisation</strong> (<strong>11 jouables</strong>) remplace la race et l’historique : paliers 1, 3, 6, 9, 12, 15, 20. L’historique et les neuf alignements restent narratifs.</p>'
                    .'<p>Sauvegarde = 1d20 + modificateur. La maîtrise s’ajoute seulement si une fiche l’accorde.</p>'
                    .'<p>→ [[kref:page:essentiels-creation-personnage|Créer son personnage]] · [[kref:page:regles-2-4-choisir-sa-specialisation|Spécialisations]]</p>',
            ],
            [
                'slug' => 'tour',
                'title' => 'Le tour',
                'html' => '<p>À la place d’une action, d’une action bonus et d’un déplacement : un budget, remis au max au début de chaque tour d’un combat qui compte.</p>'
                    .'<table>'
                    .'<thead><tr><th></th><th>Base</th><th>Max</th></tr></thead>'
                    .'<tbody>'
                    .'<tr><td>[[kref:characteristic:action_points_creature|PA]]</td><td>6</td><td>12</td></tr>'
                    .'<tr><td>[[kref:characteristic:movement_points_creature|PM]]</td><td>3 (4,5 m)</td><td>6 (9 m)</td></tr>'
                    .'<tr><td>[[kref:characteristic:range_creature|PO]]</td><td>0</td><td>6</td></tr>'
                    .'</tbody></table>'
                    .'<p>Sort ou attaque simple : <strong>3–4 PA</strong>. Zone ou gros effet : <strong>5</strong>. Bonus : <strong>2–3</strong>, une fois par round. Avec 6 PA tu lances en général deux sorts. 1 PM = 1 case, découpable entre les actions. La [[kref:characteristic:range_creature|PO]] s’ajoute à la portée du sort.</p>'
                    .'<p>Initiative : 1d20 + modificateur d’[[kref:characteristic:intelligence_creature|Intelligence]] + équipement. <strong>1 réaction</strong> par round (2–3 PA), hors de ton tour, si la fiche le dit. Un boss dépense en plus des <strong>PA légendaires</strong> entre les tours des autres.</p>'
                    .'<p>→ [[kref:page:essentiels-combat|Combat]]</p>',
            ],
            [
                'slug' => 'corps-a-corps',
                'title' => 'Le corps à corps',
                'html' => '<table>'
                    .'<thead><tr><th>En 5e</th><th>Ici</th></tr></thead>'
                    .'<tbody>'
                    .'<tr><td>Attaque d’opportunité</td><td>[[kref:characteristic:tackle_creature|Tacle]] automatique si tu es adjacent <strong>orthogonal</strong> à un hostile. Pour partir : <strong>Fuite</strong> (1d20 + [[kref:characteristic:agility_creature|Agilité]]) vs <strong>Tacle</strong> (1d20 + [[kref:characteristic:chance_creature|Chance]]). Échec : tu restes, 1 PM dépensé, retente au tour suivant. La diagonale ne tacle pas.</td></tr>'
                    .'<tr><td>Flanking (avantage, option)</td><td><strong>+2</strong> au toucher si la cible est entourée par au moins 2 créatures</td></tr>'
                    .'<tr><td>Action Esquiver</td><td>3 PA + 2 PM, seule action du tour : désavantage pour te toucher, avantage aux jets d’[[kref:characteristic:agility_creature|Agilité]]</td></tr>'
                    .'</tbody></table>'
                    .'<p>L’<strong>esquive PA</strong> et l’<strong>esquive PM</strong> (8 + mod. [[kref:characteristic:wisdom_creature|Sagesse]]) sont un second seuil : elles évitent un retrait de PA ou de PM. Ce n’est pas l’action Esquiver.</p>'
                    .'<p>→ [[kref:page:regles-3-2-combat|3.2.3]]</p>',
            ],
            [
                'slug' => 'magie',
                'title' => 'La magie',
                'html' => '<p>Les emplacements de sorts deviennent deux ressources.</p>'
                    .'<ul>'
                    .'<li><strong>Combat qui compte</strong> — les [[kref:characteristic:action_points_creature|PA]] reviennent chaque tour, mais seulement pour tes <strong>sorts de classe</strong> : les dieux n’aident qu’avec les sorts qu’ils ont donnés. Une capacité ou un sort appris puise dans la réserve, même en combat.</li>'
                    .'<li><strong>Hors combat</strong> (ou combat sans enjeu) — la [[kref:characteristic:wakfu_reserve_creature|réserve de Wakfu]] paie. Elle vaut le bonus de maîtrise (+3 max d’équipement). <strong>1 point = une fois tes PA max</strong>.</li>'
                    .'</ul>'
                    .'<p>Tu apprends <strong>12 sorts de classe</strong> d’ici le niveau 12 (3 au niveau 1, une variante par emplacement). Ensuite chaque sort s’intensifie sur <strong>ses</strong> lignes : les dés montent, tu n’en apprends pas de nouveau. Un sort peut n’avoir aucune ligne de plus. La concentration n’existe que si la fiche le dit.</p>'
                    .'<p>→ [[kref:page:essentiels-sorts-aptitudes|Sorts]] · [[kref:page:regles-3-3-sorts|3.3]]</p>',
            ],
            [
                'slug' => 'defense',
                'title' => 'Toucher et encaisser',
                'html' => '<ul>'
                    .'<li><strong>[[kref:characteristic:armor_class_creature|CA]]</strong> — 10 + mod. de [[kref:characteristic:vitality_creature|Vitalité]] + équipement. Pas de Dextérité, pas d’armure légère / intermédiaire / lourde.</li>'
                    .'<li><strong>Éléments</strong> — Feu, Eau, Terre, Air, Neutre. Résistance −100 % (dégâts doublés), −50 %, 0, 50 % (moitié), 100 % (immunité), plus une résistance fixe de 0 à 10.</li>'
                    .'<li><strong>Bouclier</strong> — points qui absorbent avant les [[kref:characteristic:life_points_creature|PV]] temporaires. Le vol de vie ne les atteint pas. Chute et poussée les ignorent.</li>'
                    .'<li><strong>Critique d’attaque</strong> — 20+ sur le dé, dés doublés. L’équipement peut élargir le critique (19+, 18+, 17+) et l’échec (2-, 3-, 4-).</li>'
                    .'<li><strong>Matos</strong> — chapeau, cape, ceinture, bottes, amulette, deux anneaux, arme, bouclier, panoplies, Dofus, forgemagie. L’arme porte surtout des bonus : on frappe avec les sorts.</li>'
                    .'</ul>'
                    .'<p>PV max = max du dé de vie (d6 à d12 selon la classe) + un gain par niveau après le 1er (dé de vie, ou 6 + un petit dé, selon la méthode choisie pour la table) + (mod. Vitalité × niveau) + équipement.</p>'
                    .'<p>MJ qui convertit un monstre ou un scénario 5e : [[kref:page:regles-5-2-principes-dequilibrage|5.2.1]]. Le livre joueur prime : une réaction existe si la fiche le dit.</p>',
            ],
        ],
    ],
    'creation' => [
        'title' => 'Créer son personnage',
        'slug' => 'essentiels-creation-personnage',
        'icon' => null,
        'menu_order' => 20,
        'intro_title' => 'Ordre',
        'intro_html' => '<p>Classe → spé → caracs → perso → matos. Monte 2–3 stats, pas six demi-mesures.</p>'
            .'<p>→ [[kref:page:regles-2-1-introduction-a-la-creation|Création complète]]</p>',
        'sections' => [
            [
                'slug' => 'etapes',
                'title' => 'Les cinq étapes',
                'html' => '<ol>'
                    .'<li><strong>Classe</strong> — <strong>19 classes</strong>, 4 voies (une orientation par voie, selon la fiche), 3 sorts au départ parmi 8 variantes environ, un passif, dé de vie → [[kref:page:bibliotheque-breed|Classes]]</li>'
                    .'<li><strong>Spé</strong> — <strong>11 jouables</strong> ; paliers 1, 3, 6, 9, 12, 15, 20 → [[kref:page:bibliotheque-specialization|Spés]]</li>'
                    .'<li><strong>Caracs</strong> — 6×8, <strong>10 pts</strong> (option : 1 score à 6 → +2 pts). Plafond niv. 1 : score <strong>14</strong> (mod +2)</li>'
                    .'<li><strong>Perso</strong> — alignement, historique, quête</li>'
                    .'<li><strong>Matos</strong> — équipement de classe + kamas (indicatifs)</li>'
                    .'</ol>',
            ],
            [
                'slug' => 'caracs',
                'title' => 'Caractéristiques',
                'html' => '<p>Mod. = ⌊(score − 10) / 2⌋. Six stats : [[kref:characteristic:vitality_creature|Vita]], [[kref:characteristic:strength_creature|For]], [[kref:characteristic:agility_creature|Agi]], [[kref:characteristic:intelligence_creature|Int]], [[kref:characteristic:wisdom_creature|Sag]], [[kref:characteristic:chance_creature|Cha]].</p>'
                    .'<p>Niv. 1 : [[kref:characteristic:action_points_creature|PA]] 6, [[kref:characteristic:movement_points_creature|PM]] 3, [[kref:characteristic:range_creature|PO]] 0. Caracs via la classe aux niv. <strong>4, 10, 16</strong> : <strong>2 points ou 1 trait</strong> (jusqu’à 6 pts). Les spécialisations n’en donnent pas. Plafond du <strong>score</strong> : <strong>14 + ⌊niv./2⌋</strong> (score <strong>14</strong> au niv. 1, 24 au niv. 20). Équipement : <strong>+8</strong> au total par carac, forgemagie comprise.</p>'
                    .'<p>Table unique (sorts / carac / spé / maîtrise) : [[kref:page:regles-2-3-choisir-sa-classe|2.3.2]]. PV max = max du dé de vie (d6 à d12 selon la classe) + un gain par niveau après le 1er (dé de vie, ou 6 + un petit dé, selon la méthode choisie pour la table) + (mod. Vitalité × niveau) + équipement.</p>'
                    .'<p>→ [[kref:page:caracteristiques|Tableau]] · [[kref:page:regles-2-2-les-caracteristiques|Règles caracs]]</p>',
            ],
            [
                'slug' => 'classe-spe',
                'title' => 'Classe et spé',
                'html' => '<p><strong>Classe</strong> : identité, 12 choix de sorts, mécanique, passif, capacités de classe (niv. 3, 9, 14) — [[kref:page:regles-2-3-choisir-sa-classe|Choisir sa classe]].</p>'
                    .'<p><strong>Spé</strong> : <strong>11 jouables</strong> ; paliers 1, 3, 6, 9, 12, 15, 20 (barème [[kref:page:regles-2-4-choisir-sa-specialisation|2.4.6]]). Points de maîtrises à chaque palier ; style choisi au niv. 3. Capacités au choix (souvent 1, 2 au niv. 6 ; signature imposée possible au niv. 1). Aptitudes au choix aux niv. 1, 6, 9, 15 (et au 20 parmi expertise / aptitude / capacité). Trait possible à la place d’une capacité dès le niv. 12. Pas de points de carac. Rituel : palier selon le style. — [[kref:page:regles-2-4-choisir-sa-specialisation|Choisir sa spé]].</p>'
                    .'<p><strong>Compétences</strong> : Athlétisme, Acrobaties, Discrétion, Escamotage, Arcanes, Histoire, Investigation, Nature, Religion, Connaissance des créatures, Dressage, Médecine, Perception, Perspicacité, Survie, Herbaliste, Persuasion, Représentation, Supercherie, Intimidation (For ou Cha). → [[kref:page:regles-3-5-competences|3.5.1]]</p>',
            ],
            [
                'slug' => 'equipement',
                'title' => 'Matos de départ',
                'html' => '<p>Prends ce qui colle à ta classe. Panoplie = bonus si plusieurs pièces — [[kref:page:bibliotheque-panoply|Panoplies]].</p>'
                    .'<p>→ [[kref:page:regles-2-6-sequiper|S\'équiper]]</p>',
            ],
        ],
    ],
    'actions-hors-combat' => [
        'title' => 'Hors combat',
        'slug' => 'essentiels-actions-hors-combat',
        'icon' => null,
        'menu_order' => 30,
        'intro_title' => 'En bref',
        'intro_html' => '<p>Annonce ce que tu fais et combien de temps ça prend. Pas de dé pour une porte ouverte.</p>'
            .'<p>→ [[kref:page:regles-3-1-partir-a-laventure|Partir à l\'aventure]]</p>',
        'sections' => [
            [
                'slug' => 'exploration',
                'title' => 'Explorer',
                'html' => '<ul>'
                    .'<li><strong>Observer</strong> — [[kref:characteristic:perception_creature|Perception]] (passive = 10 + mod. [[kref:characteristic:wisdom_creature|Sagesse]] + maîtrise si maîtrisée + équipement + bonus de classe)</li>'
                    .'<li><strong>Marcher</strong> — 45 / 36 / 27 km/j (rapide / normal / lent)</li>'
                    .'<li><strong>Fouiller, crocheter, parler</strong> — le MJ fixe compétence + DD</li>'
                    .'<li><strong>Sorts / capacités</strong> — ça puise dans la [[kref:characteristic:wakfu_reserve_creature|réserve de Wakfu]]</li>'
                    .'<li><strong>Métiers</strong> — récolte / artisanat / forgemagie, max 6 métiers — [[kref:page:regles-4-3-les-metiers|4.3]]</li>'
                    .'<li><strong>Piège de donjon</strong> — Perception pour voir, save pour encaisser (ex. niv. 3 : DD 13, 2d6) — [[kref:page:regles-3-1-partir-a-laventure|3.1.3]]</li>'
                    .'</ul>',
            ],
            [
                'slug' => 'competences',
                'title' => 'Tests',
                'html' => '<p>Même formule que [[kref:pageSection:essentiels-bien-demarrer@essentiels-bien-demarrer-jets|Jets]]. DD 15 sauf si le MJ dit autrement.</p>'
                    .'<p>→ [[kref:page:regles-3-5-competences|Compétences]]</p>',
            ],
            [
                'slug' => 'reactions',
                'title' => 'Surprise et social',
                'html' => '<ul>'
                    .'<li><strong>Surprise</strong> — [[kref:characteristic:agility_creature|Agilité]] ([[kref:characteristic:stealth_creature|Discrétion]]) vs [[kref:characteristic:wisdom_creature|Sagesse]] ([[kref:characteristic:perception_creature|Perception]]) : le surpris saute le 1er tour</li>'
                    .'<li><strong>Social</strong> — [[kref:characteristic:persuasion_creature|Persuasion]] vs [[kref:characteristic:wisdom_creature|Sagesse]] si ça coince</li>'
                    .'</ul>'
                    .'<p>→ [[kref:page:regles-3-1-partir-a-laventure|Situations tendues]]</p>',
            ],
            [
                'slug' => 'temps',
                'title' => 'Temps',
                'html' => '<p>Échelles : minutes (donjon), heures (ville), jours (voyage), rounds (6 s). Repos → [[kref:pageSection:essentiels-sante-etats@essentiels-sante-etats-repos|Santé — Repos]].</p>',
            ],
        ],
    ],
    'combat' => [
        'title' => 'Combat',
        'slug' => 'essentiels-combat',
        'icon' => null,
        'menu_order' => 40,
        'intro_title' => 'En bref',
        'intro_html' => '<p>Initiative, budget [[kref:characteristic:action_points_creature|PA]]/[[kref:characteristic:movement_points_creature|PM]], [[kref:characteristic:tackle_creature|tacle]], 1 réaction / round. Un d20 pour toucher <em>et</em> pour le retrait. Un <strong>boss</strong> a des <strong>PA légendaires</strong> (hors PA de tour), utilisables entre deux tours.</p>'
            .'<p>→ [[kref:page:regles-3-2-combat|Combat complet]]</p>',
        'sections' => [
            [
                'slug' => 'mise-en-place',
                'title' => 'Lancer le combat',
                'html' => '<ol>'
                    .'<li>Initiative : 1d20 + modificateur d\'[[kref:characteristic:intelligence_creature|Intelligence]] + bonus d\'équipement (1 jet par groupe de mobs identiques)</li>'
                    .'<li>Surprise ? → [[kref:pageSection:essentiels-actions-hors-combat@essentiels-actions-hors-combat-reactions|Surprise]]</li>'
                    .'<li>Place, rappelle les [[kref:page:conditions|états]] déjà actifs</li>'
                    .'</ol>',
            ],
            [
                'slug' => 'tour',
                'title' => 'Un tour',
                'html' => '<p><strong>Début</strong> : [[kref:characteristic:action_points_creature|PA]]/[[kref:characteristic:movement_points_creature|PM]] au max, effets persistants.</p>'
                    .'<table>'
                    .'<thead><tr><th>Action</th><th>Coût</th></tr></thead>'
                    .'<tbody>'
                    .'<tr><td>Attaque / sort standard</td><td>3–4 [[kref:characteristic:action_points_creature|PA]]</td></tr>'
                    .'<tr><td>Gros effet / zone</td><td>5 [[kref:characteristic:action_points_creature|PA]]</td></tr>'
                    .'<tr><td>Bonus</td><td>2–3 [[kref:characteristic:action_points_creature|PA]] (1×/round)</td></tr>'
                    .'<tr><td>Réaction (hors de ton tour)</td><td>2–3 [[kref:characteristic:action_points_creature|PA]] (1×/round)</td></tr>'
                    .'<tr><td>Utiliser un objet / potion</td><td>1 [[kref:characteristic:action_points_creature|PA]]</td></tr>'
                    .'<tr><td>Case</td><td>1 [[kref:characteristic:movement_points_creature|PM]]</td></tr>'
                    .'<tr><td>Esquiver (action, pas l’esquive [[kref:characteristic:action_points_creature|PA]]/[[kref:characteristic:movement_points_creature|PM]])</td><td>3 [[kref:characteristic:action_points_creature|PA]] + 2 [[kref:characteristic:movement_points_creature|PM]]</td></tr>'
                    .'</tbody></table>'
                    .'<p><strong>Fin</strong> : effets de fin de tour, tour suivant. Un <strong>boss</strong> recharge alors ses <strong>PA légendaires</strong> (pas au début du round, pas comme tes [[kref:characteristic:action_points_creature|PA]] de tour).</p>'
                    .'<p>Grille : 1 [[kref:characteristic:movement_points_creature|PM]] = 1 case = 1,5 m, diagonale OK. Tacle : adjacent <strong>orthogonal</strong> seulement. Mains nues : 1d4 + ⌊niv./4⌋, 2 PA.</p>'
                    .'<p>Critique d’attaque : 20+ = auto, <strong>dés doublés</strong> sauf fiche. Échec : 1- par défaut. Un bonus de critique +1 affiche 19+ ; un bonus d’échec +1 affiche 2-.</p>',
            ],
            [
                'slug' => 'resoudre',
                'title' => 'Résoudre une attaque',
                'html' => '<p>Égalité : <strong>≥ réussit</strong>. Un retrait [[kref:characteristic:action_points_creature|PA]]/[[kref:characteristic:movement_points_creature|PM]] ne change pas le mode du sort.</p>'
                    .'<table>'
                    .'<thead><tr><th></th><th>Touche (attaquant)</th><th>Sauvegarde (cible)</th></tr></thead>'
                    .'<tbody>'
                    .'<tr><td><strong>Dégâts / effets</strong></td><td>1d20 + mod (carac du sort) ≥ [[kref:characteristic:armor_class_creature|CA]]</td><td>1d20 + save (carac du sort) ≥ DD. DD = 8 + mod <strong>du lanceur</strong> + [[kref:characteristic:mastery_bonus_creature|maîtrise]]. Save réussie : seulement ce que la fiche dit (pas de moitié par défaut).</td></tr>'
                    .'<tr><td><strong>Retrait [[kref:characteristic:action_points_creature|PA]]/[[kref:characteristic:movement_points_creature|PM]]</strong></td><td><strong>Le même d20</strong> ≥ [[kref:characteristic:dodge_action_points_creature|Esquive PA]] ou [[kref:characteristic:dodge_movement_points_creature|Esquive PM]]</td><td><strong>Jet d’attaque du lanceur</strong> (carac d’attaque, sinon celle du DD) ≥ [[kref:characteristic:dodge_action_points_creature|Esquive PA]] ou [[kref:characteristic:dodge_movement_points_creature|Esquive PM]]. La save ne compte pas pour le retrait.</td></tr>'
                    .'</tbody></table>'
                    .'<p>Les deux caracs (lanceur / save) peuvent différer. Soutien : auto, aucun jet, retraits compris. Cible consentante : aucun jet contre elle, elle accepte tout le sort (dégâts compris). <strong>Épargne</strong> : le lanceur choisit des créatures qui ne prennent pas les dégâts mais reçoivent le reste, sans jet si elles consentent. → [[kref:page:regles-3-3-sorts|3.3.2]]</p>',
            ],
            [
                'slug' => 'reactions',
                'title' => 'Tacle, fuite, réaction',
                'html' => '<p>Pas d’attaque d’opportunité D&amp;D. [[kref:characteristic:tackle_creature|Tacle]] auto au corps-à-corps (pas en diagonale). Fuite : jet Fuite vs [[kref:characteristic:tackle_creature|Tacle]] (coût 1 PM) ; échec = tu restes collé, retente au tour suivant.</p>'
                    .'<p>Réaction de sort / capacité : 1×/round, hors de ton tour, si la fiche le permet.</p>'
                    .'<p><strong>Fin de combat</strong> : fuite hors tacle, reddition, poursuite — le MJ coupe quand l’enjeu tombe. → [[kref:page:regles-3-2-combat|3.2.3]]</p>',
            ],
            [
                'slug' => 'boss-pa-legendaires',
                'title' => 'Boss — PA légendaires',
                'html' => '<p>Un monstre <strong>boss</strong> a un pool de <strong>PA légendaires</strong> (chiffre après le tag Boss), distinct des [[kref:characteristic:action_points_creature|PA]] de son tour.</p>'
                    .'<ul>'
                    .'<li>Utilisables <strong>entre</strong> deux tours d’autres créatures, pour des sorts ou des capacités — <strong>en plus</strong> de son tour.</li>'
                    .'<li>Il en dépense autant qu’il veut, dans la limite du restant.</li>'
                    .'<li>Le pool se recharge à la <strong>fin du tour du boss</strong>.</li>'
                    .'<li>Ce n’est <strong>pas</strong> une réaction (pas la limite 1×/round, pas 2–3 [[kref:characteristic:action_points_creature|PA]] de tour).</li>'
                    .'</ul>'
                    .'<p>→ [[kref:page:regles-3-2-combat|3.2.2]]</p>',
            ],
            [
                'slug' => 'sante-etats',
                'title' => 'PV',
                'html' => '<p>Dégâts : boucliers → [[kref:characteristic:life_points_creature|PV]] temp → [[kref:characteristic:life_points_creature|PV]] (sauf chute / poussée : pas de bouclier). Le reste : [[kref:page:essentiels-sante-etats|Santé, états, repos]].</p>',
            ],
        ],
    ],
    'sante-etats' => [
        'title' => 'Santé, états, repos',
        'slug' => 'essentiels-sante-etats',
        'icon' => null,
        'menu_order' => 45,
        'intro_title' => 'Survie',
        'intro_html' => '<p>Boucliers, puis [[kref:characteristic:life_points_creature|PV]] temp, puis [[kref:characteristic:life_points_creature|PV]] — sauf chute / poussée (pas de bouclier). Note tes états sur la fiche.</p>'
            .'<p>→ [[kref:page:regles-3-2-combat|Gérer la santé]]</p>',
        'sections' => [
            [
                'slug' => 'pv',
                'title' => 'Absorption',
                'html' => '<p>Ordre : <strong>boucliers</strong> (cumulables, pas à 0 PV, dissipables) → <strong>[[kref:characteristic:life_points_creature|PV]] temp</strong> (pas de cumul, pas de dissipation, ne réveillent pas) → <strong>[[kref:characteristic:life_points_creature|PV]]</strong>.</p>'
                    .'<p><strong>Chute / poussée</strong> : le bouclier n’encaisse pas → [[kref:characteristic:life_points_creature|PV]] temp puis [[kref:characteristic:life_points_creature|PV]].</p>'
                    .'<p>Vol de vie : pas sur les boucliers. Max [[kref:characteristic:life_points_creature|PV]] : <strong>max du dé de vie (d6 à d12 selon la classe) + un gain par niveau après le 1er (dé de vie, ou 6 + un petit dé, selon la méthode choisie pour la table) + (mod. Vitalité × niveau) + équipement</strong>.</p>',
            ],
            [
                'slug' => 'zero-pv',
                'title' => 'À 0 PV',
                'html' => '<p>Mort instantanée si le surplus ≥ max [[kref:characteristic:life_points_creature|PV]]. Sinon inconscience + jets contre la mort (d20, 10+) : 3 succès = stable, 3 échecs = mort. 1 = 2 échecs, 20 = +1 [[kref:characteristic:life_points_creature|PV]]. Stabiliser : [[kref:characteristic:medicine_creature|Médecine]] DD 10. Les sbires peuvent mourir à 0 sans jets.</p>',
            ],
            [
                'slug' => 'etats',
                'title' => 'Traits et états',
                'html' => '<p><strong>Traits</strong> : permanents, non dissipables. <strong>États</strong> : temporaires, souvent dissipables. Glyphe : si tu dissipes alors que tu restes dessus, l’effet revient.</p>'
                    .'<p>→ [[kref:page:conditions|États]] · [[kref:page:bibliotheque-condition|Bibliothèque]]</p>',
            ],
            [
                'slug' => 'repos',
                'title' => 'Repos',
                'html' => '<p><strong>Court</strong> : 1 h, dés de vie, <strong>un seul entre deux longs</strong> ; Wakfu : 1 pt si une capacité le permet. <strong>Long</strong> : 8 h, 1×/jour, [[kref:characteristic:life_points_creature|PV]] + [[kref:characteristic:wakfu_reserve_creature|Wakfu]] au complet (récupère la moitié des dés de vie, arrondi inf.).</p>'
                    .'<p>→ [[kref:page:regles-3-1-partir-a-laventure|Gestion du temps]]</p>',
            ],
        ],
    ],
    'sorts-aptitudes' => [
        'title' => 'Sorts, capacités, aptitudes',
        'slug' => 'essentiels-sorts-aptitudes',
        'icon' => null,
        'menu_order' => 50,
        'intro_title' => 'Pouvoirs',
        'intro_html' => '<p>Avant de lancer : [[kref:characteristic:action_points_creature|PA]], portée, ligne de vue, touche ou sauvegarde ?</p>'
            .'<p>→ [[kref:page:regles-3-3-sorts|Sorts]] · [[kref:page:regles-3-4-aptitudes-et-capacites|Aptitudes et capacités]]</p>',
        'sections' => [
            [
                'slug' => 'typologie',
                'title' => 'Ce que tu as',
                'html' => '<ul>'
                    .'<li><strong>Sorts de classe</strong> — 3 au départ, déblocages niv. 2–12 (les 12 sont acquis au niv. 12)</li>'
                    .'<li><strong>Appris</strong> — parchemin ou maître (2 j × niveau, ÷4 avec maître)</li>'
                    .'<li><strong>Parchemin jetable</strong> — une fois ; détruit si le sort réussit</li>'
                    .'<li><strong>Capacités</strong> — de la spé, et 1 à 3 de la classe (niv. 3, 9, 14) ; leurs [[kref:characteristic:action_points_creature|PA]] sont toujours pris dans la réserve de Wakfu, même en combat (coût noté « x PA depuis la réserve de Wakfu »)</li>'
                    .'<li><strong>Aptitudes</strong> — de la spé ; passives / déclenchées, gratuites ; au choix aux niv. 1, 6, 9, 15 (et au 20)</li>'
                    .'</ul>'
                    .'<p>→ [[kref:page:bibliotheque-spell|Sorts]] · [[kref:page:bibliotheque-capability|Capacités]]</p>',
            ],
            [
                'slug' => 'lancement',
                'title' => 'Lancer',
                'html' => '<p>Touche, sauvegarde, retraits : même tableau que [[kref:pageSection:essentiels-combat@essentiels-combat-resoudre|Combat — Résoudre]]. Pas de moitié par défaut. Cible consentante : aucun jet contre elle (règle générale, les fiches ne la rappellent pas) ; elle prend aussi les dégâts. <strong>Épargne</strong> : seulement si la fiche le dit — pas de dégâts, le reste s’applique.</p>'
                    .'<p>→ [[kref:page:regles-3-3-sorts|3.3.2]]</p>',
            ],
            [
                'slug' => 'rituel',
                'title' => 'Rituel',
                'html' => '<p>Une capacité ou un sort de classe marqué <strong>« rituel possible »</strong> se lance hors combat si ton <strong>style</strong> de spécialisation a ouvert le rituel (palier propre à chaque style, ou jamais). Effet : temps de lancement <strong>+ 10 minutes</strong>, <strong>0 [[kref:characteristic:action_points_creature|PA]]</strong>. Impossible en combat. Les fiches non marquées ne peuvent pas être rituelles.</p>'
                    .'<p>→ [[kref:page:regles-3-4-aptitudes-et-capacites|3.4.2]] · [[kref:page:regles-3-3-sorts|3.3.2]] · [[kref:page:regles-2-4-choisir-sa-specialisation|2.4.6]]</p>',
            ],
            [
                'slug' => 'wakfu',
                'title' => 'Wakfu',
                'html' => '<p>Hors combat (ou combat sans enjeu) : 1 pt de réserve = une fois tes [[kref:characteristic:action_points_creature|PA]] max. Combat sérieux : les [[kref:characteristic:action_points_creature|PA]] reviennent chaque tour pour tes sorts de classe ; capacités et sorts appris puisent toujours dans la réserve. Gratuité rare (tours de magie) ; hors combat on privilégie le rituel si la fiche et le style le permettent. Récup : repos long (plein) ; repos court : 1 pt si une capacité le permet.</p>',
            ],
            [
                'slug' => 'rappels',
                'title' => 'Rappels de fiche',
                'html' => '<ul>'
                    .'<li><strong>Invocation</strong> — contrôlée, joue à ton tour, 1 h puis disparaît (sauf exception). Ne laisse rien.</li>'
                    .'<li><strong>Piège</strong> — caché (Perception), pas sous une créature. <strong>Glyphe</strong> — visible, début de tour si tu es dessus, cumulable. Si le max est atteint, le plus ancien disparaît. Dissipation de glyphe : l’effet revient si tu restes dessus.</li>'
                    .'<li><strong>Bouclier / PV temp / vol de vie / réaction</strong> — [[kref:page:essentiels-sante-etats|Santé]] et [[kref:page:essentiels-combat|Combat]]</li>'
                    .'</ul>',
            ],
        ],
    ],
    'economie-progression' => [
        'title' => 'Équipement et progression',
        'slug' => 'essentiels-economie-progression',
        'icon' => null,
        'menu_order' => 60,
        'intro_title' => 'Progression',
        'intro_html' => '<p>Un build cohérent bat trois bonus isolés. Vérifie les plafonds sur [[kref:page:caracteristiques|Caractéristiques]] avant d’acheter.</p>',
        'sections' => [
            [
                'slug' => 'loot',
                'title' => 'Loot',
                'html' => '<p>Dégâts et [[kref:characteristic:armor_class_creature|CA]] : niv. 1–5 (+1–2) · 6–10 (+2–3) · 11–15 (+3–4) · 16–20 (+4–5). Carac principale : +1 / +2 / +3 / <strong>+4 par objet</strong> (pas +5 au niv. 16–20). Plafond cumulé <strong>+8</strong>, dont <strong>+2</strong> de forgemagie.</p>'
                    .'<p><strong>XP</strong> : palier 1–5 ≈ 0–1000. Session type niv. 1 : 2 combats + 1 quête ≈ 450 XP. → [[kref:page:regles-5-2-principes-dequilibrage|5.2.5]]</p>'
                    .'<p>Kamas / rareté : [[kref:page:regles-4-1-lunivers|4.1.3]] · [[kref:page:regles-5-3-tables-de-reference|5.3.2]]</p>'
                    .'<p>→ [[kref:page:regles-5-2-principes-dequilibrage|Équilibrage]]</p>',
            ],
            [
                'slug' => 'equip',
                'title' => 'Emplacements',
                'html' => '<p>Arme, chapeau, cape, ceinture, bottes, amulette, <strong>deux anneaux</strong>, bouclier. Dofus : pas de limite de nombre. Trophées : en général 1–2. Panoplie = bonus de set — [[kref:page:bibliotheque-panoply|Panoplies]].</p>'
                    .'<p><strong>Monture</strong> : bonus (ex. [[kref:characteristic:movement_points_creature|PM]]) hors plafond ; perdus si tu descends. Tu peux avoir monture <em>et</em> familier.</p>'
                    .'<p>→ [[kref:page:regles-2-6-sequiper|S\'équiper]]</p>',
            ],
            [
                'slug' => 'consommables',
                'title' => 'Consommables',
                'html' => '<p>En combat : <strong>1 [[kref:characteristic:action_points_creature|PA]]</strong> en général. Même type d’effet : pas de cumul, le meilleur gagne. Parchemin de sortilège : détruit seulement si le sort réussit.</p>'
                    .'<p>→ [[kref:page:regles-4-4-ressources-et-consommables|Consommables]] · [[kref:page:bibliotheque-consumable|Bibliothèque]]</p>',
            ],
            [
                'slug' => 'forgemagie',
                'title' => 'Forgemagie',
                'html' => '<p>Runes sur l’[[kref:page:bibliotheque-item|équipement]]. Plafonds <code>max</code> et <code>forgemagie_max</code> séparés. Échec = perte · casse = adieu l’objet.</p>'
                    .'<p>→ [[kref:page:regles-4-3-les-metiers|Métiers]]</p>',
            ],
        ],
    ],
    'caracteristiques' => [
        'title' => 'Caractéristiques',
        'slug' => 'caracteristiques',
        'icon' => null,
        'menu_order' => 70,
        'intro_title' => 'Référence',
        'intro_html' => '<p>Bornes min/max, formules, équipement et forgemagie — pour valider un PJ, un [[kref:page:bibliotheque-item|objet]] ou un sort.</p>',
        'sections' => [],
        'include_reference_table' => true,
    ],
];
