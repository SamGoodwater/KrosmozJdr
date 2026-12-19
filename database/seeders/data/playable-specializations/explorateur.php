<?php

declare(strict_types=1);

/**
 * Fiche jouable de spécialisation : l’Explorateur·rice, fiche au barème 2.4.6.
 *
 * Signature : Orientation, imposée au niveau 1 (capacity_pick 2 : Orientation + une au choix).
 * Dès le niveau 3, chaque style (guide, pisteur·euse, éclaireur·euse, campeur·euse) a ses maîtrises,
 * ses capacités et ses aptitudes ; les capacités montent par paliers (`degrees`).
 *
 * Écarts au barème, et ce qu'ils compensent :
 * - Pas de métier ni d’instrument : ces lignes sont fermées. Le pot kits de route / langues / jeux de camp
 *   les remplace au même coût (1 pt), et la marge de trois kits du niveau 1 est ouverte en entier.
 * - Pas de rituel : aucun style n’est magique.
 * - Expertises nommées par style (Survie pour le guide, le pisteur et le campeur, plus une compétence du style).
 * - Le pli du Monde reste une capacité du guide au niveau 20 (le modèle archivé en faisait une aptitude).
 *
 * Ton : docs/IA/TON.md.
 *
 * @return array<string, mixed>
 */
$guaranteed = 'garantie';
$freeSlot = 'choix';

$link = static function (string $name, string $slot = 'choix', ?string $style = null): array {
    $entry = [
        'name' => $name,
        'type' => $slot,
        'link' => true,
    ];
    if ($style !== null && $style !== '') {
        $entry['style'] = $style;
    }

    return $entry;
};

return [
    'playable' => true,
    'envelope' => '2.4.6',
    'name' => 'Explorateur·rice',
    'importPageSlug' => 'import-specialization-explorateur-rice',
    'importPageTitle' => 'Spécialisation Explorateur·rice',
    'sectionSlugPrefix' => 'import-explorateur-rice',
    'shortDescription' => 'Spécialisation orientée découverte, terrain et autonomie.',
    'description' => 'Tu lis le sol, le vent, les traces. Incarnam, routes d’Amakna, crêtes des Montagnes : tu sais où tu vas, depuis combien de temps, et ce qui t’a précédé.',
    'identity' => 'En tant qu’Explorateur·rice, tu n’es pas un Crâ de plus. Tes capacités servent à ne pas te perdre, à voir le piège, à faire passer le groupe. On vient te chercher pour la piste, pas pour la forêt habitée (c’est le Sylvain) ni pour la mer (c’est le Marin).',
    'focus' => 'Orientation, survie, traces, pièges, cartes',
    'characteristics' => 'Agilité (principale). Sagesse pour lire le terrain.',
    'idealFor' => 'Crâ, Ouginak, Forgelance, Sram ; tout personnage qui veut un métier de piste hors des sorts de classe.',
    'difference' => 'L’Explorateur·rice n’est pas un ranger D&D, ni un Sylvain. Tes capacités tiennent sur une carte, une trace, un camp. Tu ne parles pas aux bêtes, tu ne commandes pas un navire.',
    'synergies' => [
        'Crâ' => 'L’œil long et la piste : tu vois arriver, tu sais par où rentrer.',
        'Ouginak' => 'Le nez et la carte : tu suis, tu ne t’égares pas.',
        'Forgelance' => 'L’avant-garde qui plante la lance et le camp.',
        'Sram' => 'Les traces qu’on ne veut pas laisser, tu les lis quand même.',
    ],
    'progression' => [
        1 => ['6 points de maîtrise', '2 compétences', '1 kit (boussole)', '1 sauvegarde (Agilité)', '1 aptitude', 'Orientation + 1 capacité'],
        3 => ['3 points de maîtrise', 'Style', '2ᵉ sauvegarde (style)', '1 capacité'],
        6 => ['2 points de maîtrise', '1 compétence', '1 aptitude', '2 capacités'],
        9 => ['2 points de maîtrise', 'Expertise possible', '1 aptitude', '1 capacité'],
        12 => ['4 points de maîtrise', '1 compétence', '1 capacité'],
        15 => ['2 points de maîtrise', '1 aptitude', '1 capacité'],
        20 => ['4 points : 2 achats parmi expertise, aptitude, capacité'],
    ],
    'styles_at' => 3,
    'styles' => [
        'guide' => [
            'name' => 'Guide',
            'blurb' => 'Le prochain repère, le croisement, le temps à pied. Les autres arrivent parce que tu sais où.',
            'save' => 'la Sagesse',
            'ritual' => null,
        ],
        'pisteur-euse' => [
            'name' => 'Pisteur·euse',
            'blurb' => 'Qui est passé, combien, depuis quand. La trace est une question, et tu as la réponse.',
            'save' => 'l’Intelligence',
            'ritual' => null,
        ],
        'eclaireur-euse' => [
            'name' => 'Éclaireur·euse',
            'blurb' => 'Tu passes devant. La corde, le mauvais pas, le piège qui n’est pas encore tendu.',
            'save' => 'la Force',
            'ritual' => null,
        ],
        'campeur-euse' => [
            'name' => 'Campeur·euse',
            'blurb' => 'L’eau, le vent, l’abri. Tu sais où la nuit peut se poser.',
            'save' => 'la Vitalité',
            'ritual' => 12,
        ],
    ],
    'levels' => [
        1 => [
            'offers' => [
                'skills' => [
                    'athletics_mastery',
                    'investigation_mastery',
                    'nature_mastery',
                    'perception_mastery',
                    'survival_mastery',
                ],
                'save' => 'save_agility_mastery',
                'style_skills' => [],
                'style_saves' => [],
                'languages_open' => true,
                'tools' => [
                    'corde',
                    'grappin',
                    'lanterne',
                    'filtre à eau',
                    'piquets de camp',
                    'carnet de cartes',
                ],
                'granted_tools' => [
                    'boussole',
                ],
                'instruments' => [],
                'games' => [
                    'dés',
                    'osselets',
                    'cartes',
                ],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [],
                'style_instruments' => [],
                'style_games' => [],
                'style_jobs' => [],
            ],
            'gains' => '6 points de maîtrise · 2 compétences · 1 kit (boussole) · 1 sauvegarde (Agilité) · 1 aptitude · Orientation + 1 capacité',
            'flavor' => 'Tu poses une boussole, une corde, un carnet. Le premier geste, c’est de savoir dans quelle direction tu vas.',
            'masteries' => [
                'Points' => 'Tu as 6 points. Tu les dépenses en kits de route (jusqu’à trois de plus), en langues (jusqu’à deux) et en jeux de camp (jusqu’à deux), 1 point chacun. Pas de métier ni d’instrument.',
                'Langues' => 'Tu parles le commun, comme tout le monde. Tu peux apprendre une langue de route, pour les gens qu’on croise.',
                'Outils' => 'Le premier kit t’est offert : une boussole. Tu peux en choisir d’autres parmi : une corde, un grappin, une lanterne, un filtre à eau, des piquets de camp, un carnet de cartes.',
                'Jeux' => 'Tu peux maîtriser un jeu de camp : dés, osselets ou cartes.',
                'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Agilité.',
                'Compétences' => 'Tu en choisis deux parmi : Survie, Perception, Nature, Athlétisme, Investigation.',
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Coup d’œil du terrain',
                    'type' => 'Passive',
                    'effect' => 'Une minute à regarder un lieu sauvage, et tu sais où trouver l’eau, un abri et la sortie la plus simple, à 500 m à la ronde. Ce qu’on a caché exprès demande encore Survie, DD 12.',
                ],
                [
                    'name' => 'Jambes de route',
                    'type' => 'Passive',
                    'effect' => 'Tu as l’avantage aux jets contre la fatigue de marche forcée. Une journée de marche ne te ralentit pas le lendemain.',
                ],
                [
                    'name' => 'Sac bien rangé',
                    'type' => 'Passive',
                    'effect' => 'En voyage, tu portes le double de charge avant d’être encombré·e. Tu sors de ton sac l’objet que tu veux sans fouiller, même dans le noir.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Orientation',
                    'ritual_available' => true,
                    'type' => $guaranteed,
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'Hors combat, tu sais toujours le nord et le temps écoulé depuis le dernier camp, tant que tu es à l’air libre. En 10 minutes tu traces un itinéraire simple. Le MJ tranche si le ciel est magiquement brouillé.',
                ],
                $link('Grande foulée'),
                $link('Alarme'),
                $link('Lumière'),
                $link('Assistance'),
            ],
        ],
        3 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'guide' => [
                        'investigation_mastery',
                        'perception_mastery',
                        'survival_mastery',
                    ],
                    'pisteur-euse' => [
                        'investigation_mastery',
                        'perception_mastery',
                        'survival_mastery',
                    ],
                    'eclaireur-euse' => [
                        'athletics_mastery',
                        'perception_mastery',
                        'stealth_mastery',
                    ],
                    'campeur-euse' => [
                        'athletics_mastery',
                        'nature_mastery',
                        'survival_mastery',
                    ],
                ],
                'style_saves' => [
                    'guide' => 'save_wisdom_mastery',
                    'pisteur-euse' => 'save_intelligence_mastery',
                    'eclaireur-euse' => 'save_strength_mastery',
                    'campeur-euse' => 'save_vitality_mastery',
                ],
                'languages_open' => true,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [
                    'guide' => [],
                    'pisteur-euse' => [
                        'carnet de cartes',
                        'pour noter les traces',
                    ],
                    'eclaireur-euse' => [
                        'corde',
                        'grappin',
                    ],
                    'campeur-euse' => [
                        'filtre à eau',
                        'piquets de camp',
                    ],
                ],
                'style_instruments' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_games' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_jobs' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
            ],
            'gains' => '3 points de maîtrise · Style · 2ᵉ sauvegarde (style) · 1 capacité',
            'flavor' => 'Tu ne te perds plus. Les autres, parfois, si tu les lâches.',
            'unlock_style' => true,
            'masteries' => [
                'Points' => 'Tu as 3 points. Jusqu’à deux compétences (liste du niveau 1 et celle de ton style), 1 point chacune. Le reste en kits de route, langues ou jeux de camp, 1 point chacun.',
                'Style' => 'Tu choisis Guide, Pisteur·euse, Éclaireur·euse ou Campeur·euse. C’est ta façon d’ouvrir le chemin. Le choix est définitif.',
            ],
            'style_masteries' => [
                'guide' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Sagesse.',
                    'Compétences' => 'Ta liste ajoute Survie, Perception et Investigation.',
                    'Langue' => 'Ton style met en avant une langue de route, pour les gens qu’on croise.',
                ],
                'pisteur-euse' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Intelligence.',
                    'Compétences' => 'Ta liste ajoute Investigation, Survie et Perception.',
                    'Outil' => 'Ton style met en avant le carnet de cartes, pour noter les traces.',
                ],
                'eclaireur-euse' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Force.',
                    'Compétences' => 'Ta liste ajoute Athlétisme, Perception et Discrétion.',
                    'Outil' => 'Ton style met en avant la corde et le grappin.',
                ],
                'campeur-euse' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Vitalité.',
                    'Compétences' => 'Ta liste ajoute Survie, Athlétisme et Nature.',
                    'Outil' => 'Ton style met en avant le filtre à eau et les piquets de camp.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Cachette de fortune',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, tu trouves ou tu improvises un abri pour six : hors de vue d’une route ou d’une patrouille banale. Une nuit. Une magie qui cherche te trouve encore.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Huit personnes, fouille DD 18',
                            'effect' => 'En 10 minutes, tu trouves ou tu improvises un abri pour huit : hors de vue d’une route ou d’une patrouille. Une fouille attentive le trouve avec Perception ou Survie, DD 18. Une nuit. Une magie qui cherche te trouve encore.',
                        ],
                    ],
                ],
                [
                    'name' => 'Marque de sentier',
                    'type' => $freeSlot,
                    'style' => 'guide',
                    'pa' => '1',
                    'casting_time' => '1 minute',
                    'is_magic' => false,
                    'effect' => 'En une minute, tu laisses trois signes que seuls tes allié·e·s lisent, sans jet : une direction, un danger, un point d’eau. Ils tiennent jusqu’au prochain repos long, ou jusqu’à une pluie battante.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Six signes, résistent à la pluie',
                            'effect' => 'En une minute, tu laisses jusqu’à six signes que seuls tes allié·e·s lisent, sans jet : une direction, un danger, un point d’eau, une heure de passage. Ils tiennent une semaine, pluie comprise.',
                        ],
                    ],
                ],
                [
                    'name' => 'Rappel de piste',
                    'type' => $freeSlot,
                    'style' => 'guide',
                    'pa' => '1',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Tu marques un lieu déjà foulé : un cairn, une entaille, un nœud. Pendant 24 heures, tu sais dans quelle direction il se trouve, dans un rayon d’un kilomètre. Une fois par jour.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => '10 km, deux marques',
                            'effect' => 'Tu marques un lieu déjà foulé : un cairn, une entaille, un nœud. Pendant 24 heures, tu sais dans quelle direction il se trouve, dans un rayon de 10 kilomètres. Deux marques à la fois. Une fois par jour.',
                        ],
                    ],
                ],
                $link('Aide', 'choix', 'guide'),
                [
                    'name' => 'Lecture de traces',
                    'type' => $freeSlot,
                    'style' => 'pisteur-euse',
                    'pa' => '1',
                    'casting_time' => '10 minutes',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes sur un sol, tu dis qui est passé : la taille, le nombre, la fraîcheur. Pas ce qu’il pensait. Test de Survie, DD 12. Une magie qui efface les traces te ferme la porte.',
                    'degrees' => [
                        [
                            'required_level' => 6,
                            'note' => 'Une minute',
                            'casting_time' => '1 minute',
                            'effect' => 'En une minute sur un sol, tu dis qui est passé : la taille, le nombre, la fraîcheur. Pas ce qu’il pensait. Test de Survie, DD 12. Une magie qui efface les traces te ferme la porte.',
                        ],
                        [
                            'required_level' => 12,
                            'note' => 'Traces de trois jours',
                            'casting_time' => '1 minute',
                            'effect' => 'En une minute sur un sol, tu dis qui est passé dans les trois derniers jours : la taille, le nombre, la fraîcheur, la charge portée. Pas ce qu’il pensait. Test de Survie, DD 12. Une magie qui efface les traces te ferme la porte.',
                        ],
                    ],
                ],
                $link('Connais ta cible', 'choix', 'pisteur-euse'),
                $link('Localiser des animaux ou des plantes', 'choix', 'pisteur-euse'),
                [
                    'name' => 'Détection de pièges',
                    'ritual_available' => true,
                    'type' => $freeSlot,
                    'style' => 'eclaireur-euse',
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'En avançant lentement, tu as l’avantage pour voir les pièges non magiques dans un rayon de 5 m. En combat, 1 PA depuis la réserve de Wakfu pour inspecter le sol à côté de toi.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => '9 m, vitesse normale',
                            'effect' => 'En marchant à vitesse normale, tu as l’avantage pour voir les pièges non magiques dans un rayon de 9 m. En combat, 1 PA depuis la réserve de Wakfu pour inspecter le sol dans un rayon de 3 m.',
                        ],
                    ],
                ],
                $link('Pattes d\'araignée', 'choix', 'eclaireur-euse'),
                $link('Saut', 'choix', 'eclaireur-euse'),
                [
                    'name' => 'Feu de camp',
                    'type' => $freeSlot,
                    'style' => 'campeur-euse',
                    'pa' => '1',
                    'casting_time' => '10 minutes',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, tu poses un feu, un abri contre la pluie et un tour de veille. Pour ce repos, le groupe ignore le désavantage d’un froid simple. Une fois par jour.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Froid rude, feu discret',
                            'effect' => 'En 10 minutes, tu poses un feu, un abri contre la pluie et un tour de veille. Pour ce repos, le groupe ignore le froid simple et le froid rude. Le feu ne se voit pas à plus de 30 m. Une fois par jour.',
                        ],
                    ],
                ],
                $link('Baies nourricières', 'choix', 'campeur-euse'),
                $link('Purification de la nourriture et de l\'eau', 'choix', 'campeur-euse'),
                $link('Passage sans trace'),
                $link('Vision dans le noir'),
            ],
        ],
        6 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_saves' => [],
                'languages_open' => false,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [
                    'guide' => [
                        'nécessaire de cartographe',
                    ],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [
                        'lanterne sourde',
                    ],
                    'campeur-euse' => [
                        'ustensiles de cuisine',
                    ],
                ],
                'style_instruments' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_games' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_jobs' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 compétence · 1 aptitude · 2 capacités',
            'flavor' => 'Tu dessines pour que les autres reviennent. Pas pour décorer.',
            'masteries' => [
                'Points' => 'Tu as 2 points : deux maîtrises parmi kits de route, langues et jeux de camp, 1 point chacune. Pas de métier.',
            ],
            'style_masteries' => [
                'guide' => [
                    'Compétence' => 'Tu en choisis une parmi Survie, Histoire ou Persuasion.',
                    'Outil' => 'Ton style met en avant le nécessaire de cartographe.',
                ],
                'pisteur-euse' => [
                    'Compétence' => 'Tu en choisis une parmi Investigation, Perception ou Nature.',
                ],
                'eclaireur-euse' => [
                    'Compétence' => 'Tu en choisis une parmi Athlétisme, Acrobaties ou Discrétion.',
                    'Outil' => 'Ton style met en avant la lanterne sourde.',
                ],
                'campeur-euse' => [
                    'Compétence' => 'Tu en choisis une parmi Survie, Nature ou Médecine.',
                    'Outil' => 'Ton style met en avant les ustensiles de cuisine.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Ventre de route',
                    'type' => 'Passive',
                    'effect' => 'Tu tiens trois jours sans manger et une journée sans boire avant de subir la fatigue. Une eau douteuse, tu la reconnais sans jet.',
                ],
                [
                    'name' => 'Jamais vraiment perdu',
                    'type' => 'Passive',
                    'style' => 'guide',
                    'effect' => 'Tant que tu voyages à l’air libre, tu sais dans quelle direction tu vas et depuis combien de temps tu marches. Un terrain difficile, une nuit sans étoiles ou un itinéraire brouillé ne t’égarent pas. Une magie qui le dit explicitement, si.',
                ],
                [
                    'name' => 'Trace fraîche',
                    'type' => 'Passive',
                    'style' => 'pisteur-euse',
                    'effect' => 'Un coup d’œil suffit : tu sais sans jet si une trace a moins d’une heure, moins d’un jour, ou plus. Tu as l’avantage en Survie pour suivre une piste que tu as déjà lue.',
                ],
                [
                    'name' => 'Marcheur de tête',
                    'type' => 'Passive',
                    'style' => 'eclaireur-euse',
                    'effect' => 'Tant que tes allié·e·s marchent dans tes pas, ils ignorent le terrain difficile naturel que tu traverses déjà : boue, pente, broussailles. Pas un terrain magique.',
                ],
                [
                    'name' => 'Sommeil léger',
                    'type' => 'Passive',
                    'style' => 'campeur-euse',
                    'effect' => 'Tu dors partout : sol dur, pluie, froid simple. Ton repos long compte quand même. Un bruit qui n’est pas celui du camp te réveille, et tu n’as pas le désavantage à l’initiative au réveil.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Cartographe',
                    'ritual_available' => true,
                    'type' => $freeSlot,
                    'pa' => '2',
                    'time_before_use_again' => '1×/voyage',
                    'is_magic' => false,
                    'effect' => 'Après une journée de marche, tu poses une carte utilisable. Le groupe a l’avantage pour refaire le même chemin. Une région à la fois. Une fois par voyage.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Trois régions, carte prêtée',
                            'effect' => 'Après une journée de marche, tu poses une carte utilisable. Le groupe a l’avantage pour refaire le même chemin, même sans toi : la carte se prête. Tu gardes trois régions à jour. Une fois par voyage.',
                        ],
                    ],
                ],
                [
                    'name' => 'Fil d’Ariane',
                    'type' => $freeSlot,
                    'style' => 'guide',
                    'pa' => '1',
                    'duration' => '1 heure',
                    'is_magic' => false,
                    'effect' => 'Pendant une heure, tu retrouves le chemin déjà parcouru aujourd’hui, même dans le noir ou la brume. Si une magie brouille le chemin, le MJ le dit.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Toute la semaine',
                            'duration' => '8 heures',
                            'effect' => 'Pendant huit heures, tu retrouves tout chemin parcouru cette semaine, même dans le noir ou la brume. Si une magie brouille le chemin, le MJ le dit.',
                        ],
                    ],
                ],
                $link('Monture fantôme', 'choix', 'guide'),
                $link('Message', 'choix', 'guide'),
                $link('Détection des vivants', 'choix', 'pisteur-euse'),
                $link('Localiser un objet', 'choix', 'pisteur-euse'),
                $link('Trouver les pièges', 'choix', 'eclaireur-euse'),
                $link('Corde enchantée', 'choix', 'eclaireur-euse'),
                $link('Petite hutte', 'choix', 'campeur-euse'),
                $link('Création de nourriture et d\'eau', 'choix', 'campeur-euse'),
                [
                    'name' => 'Passage discret',
                    'type' => $freeSlot,
                    'pa' => '2',
                    'duration' => '1 heure',
                    'is_magic' => false,
                    'effect' => 'Pendant une heure, six personnes voyagent sans laisser de traces évidentes. Vous allez moins vite. Un pisteur ordinaire te cherche avec Perception ou Survie, DD 15. Un nez magique n’est pas trompé.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Huit heures, DD 18',
                            'duration' => '8 heures',
                            'effect' => 'Pendant huit heures, six personnes voyagent sans laisser de traces évidentes, à vitesse normale. Un pisteur ordinaire te cherche avec Perception ou Survie, DD 18. Un nez magique n’est pas trompé.',
                        ],
                    ],
                ],
                $link('Marche sur l\'eau'),
            ],
        ],
        9 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_saves' => [],
                'languages_open' => false,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_instruments' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_games' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_jobs' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · expertise possible · 1 aptitude · 1 capacité',
            'flavor' => 'Un geste, un cercle, un silence. Le camp tient.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Une expertise nommée par ton style (2 points), ou une compétence de ta liste et un kit, une langue ou un jeu, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'guide' => [
                    'Compétence' => 'Une parmi Survie, Perception ou Perspicacité.',
                    'Expertise' => 'Survie, si tu la maîtrises déjà.',
                ],
                'pisteur-euse' => [
                    'Compétence' => 'Une parmi Investigation, Survie ou Perception.',
                    'Expertise' => 'Survie ou Investigation, si tu la maîtrises déjà.',
                ],
                'eclaireur-euse' => [
                    'Compétence' => 'Une parmi Athlétisme, Acrobaties ou Perception.',
                    'Expertise' => 'Survie ou Athlétisme, si tu la maîtrises déjà.',
                ],
                'campeur-euse' => [
                    'Compétence' => 'Une parmi Survie, Nature ou Médecine.',
                    'Expertise' => 'Survie, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Mémoire des lieux',
                    'type' => 'Passive',
                    'effect' => 'Un lieu que tu as traversé une fois, tu le reconnais des années plus tard. Tu sais d’où tu étais arrivé·e et où menait le chemin, même si le paysage a changé.',
                ],
                [
                    'name' => 'Personne ne se perd',
                    'type' => 'Passive',
                    'style' => 'guide',
                    'effect' => 'Un·e allié·e à qui tu as donné l’itinéraire du jour (une minute) ne se perd pas jusqu’au prochain repos long, même séparé·e du groupe, même si le ciel se couvre. Une magie qui égare, si.',
                ],
                [
                    'name' => 'Mémoire des traces',
                    'type' => 'Passive',
                    'style' => 'pisteur-euse',
                    'effect' => 'Quand tu lis une trace, tu sais aussi si la créature portait une charge, boitait ou courait. Une trace que tu as déjà lue, tu la reconnais sans jet, même des semaines plus tard.',
                ],
                [
                    'name' => 'Pas de montagne',
                    'type' => 'Passive',
                    'style' => 'eclaireur-euse',
                    'effect' => 'Le terrain difficile naturel ne te ralentit pas. Tu as l’avantage aux jets pour ne pas tomber : éboulis, corniche, glace, pont de corde.',
                ],
                [
                    'name' => 'Repos de marche',
                    'type' => 'Contextuelle (repos)',
                    'style' => 'campeur-euse',
                    'reuse' => '1×/jour',
                    'effect' => 'Quand le groupe pose le camp sous ta direction, un repos court suffit là où la fatigue de marche demanderait un repos long. Pas pour les sorts. Une fois par jour.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Camp sûr',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'duration' => '8 heures',
                    'effect' => 'Tu scelles un campement pour huit heures. Les oreilles indiscrètes et les bêtes banales passent à côté. Une créature qui force l’entrée te réveille. Ce n’est pas un sanctuaire. 3 PA depuis la réserve de Wakfu.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Scrutations banales',
                            'effect' => 'Tu scelles un campement pour huit heures. Les oreilles indiscrètes, les bêtes banales et les scrutations ordinaires passent à côté. Une créature qui force l’entrée réveille tout le camp. Ce n’est pas un sanctuaire. 3 PA depuis la réserve de Wakfu.',
                        ],
                    ],
                ],
                $link('Augure', 'choix', 'guide'),
                $link('Clairvoyance', 'choix', 'guide'),
                $link('Localiser une créature', 'choix', 'pisteur-euse'),
                [
                    'name' => 'Piste lavée',
                    'type' => $freeSlot,
                    'style' => 'pisteur-euse',
                    'pa' => '3',
                    'duration' => '1 heure',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Tu suis une trace après une pluie légère, une rivière traversée ou un sol de pierre, pendant une heure. Test de Survie, DD 18. Une magie qui efface la trace te ferme la porte. Une fois par jour.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Orage, une journée',
                            'duration' => '1 jour',
                            'effect' => 'Tu suis une trace après un orage, une rivière traversée ou un sol de pierre, pendant une journée. Test de Survie, DD 18. Une magie qui efface la trace te ferme la porte. Une fois par jour.',
                        ],
                    ],
                ],
                [
                    'name' => 'Corde et grappin',
                    'type' => $freeSlot,
                    'style' => 'eclaireur-euse',
                    'pa' => '2',
                    'casting_time' => '10 minutes',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, tu ouvres un passage vertical pour le groupe : une falaise, un mur, un puits. Test d’Athlétisme si c’est vilain. Une fois le passage posé, les autres n’ont pas à le refaire.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Une minute, sans test',
                            'casting_time' => '1 minute',
                            'effect' => 'En une minute, tu ouvres un passage vertical pour le groupe : une falaise, un mur, un puits. Pas de test, sauf paroi lisse ou tempête. Une fois le passage posé, les autres n’ont pas à le refaire.',
                        ],
                    ],
                ],
                $link('Léger comme une plume', 'choix', 'eclaireur-euse'),
                [
                    'name' => 'Ration de marche',
                    'type' => $freeSlot,
                    'style' => 'campeur-euse',
                    'pa' => '2',
                    'casting_time' => '10 minutes',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, avec ce que le terrain offre, tu improvises un repas pour six. Ça calme la faim. Ça ne remplace pas un repos. Une fois par jour.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Repas fortifiant',
                            'effect' => 'En 10 minutes, avec ce que le terrain offre, tu improvises un repas pour six. Ça calme la faim, et chaque convive a l’avantage à son prochain jet de sauvegarde contre la fatigue ou le froid avant le prochain repos. Une fois par jour.',
                        ],
                    ],
                ],
                $link('Protection contre le poison', 'choix', 'campeur-euse'),
                $link('Respiration aquatique'),
            ],
        ],
        12 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_saves' => [],
                'languages_open' => false,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [
                    'guide' => [],
                    'pisteur-euse' => [
                        'nécessaire de moulage (plâtre',
                        'cire',
                    ],
                    'eclaireur-euse' => [
                        'crampons',
                        'pitons',
                    ],
                    'campeur-euse' => [],
                ],
                'style_instruments' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_games' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [
                        'jeu de camp de plus (dés',
                        'osselets',
                        'cartes',
                    ],
                ],
                'style_jobs' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
            ],
            'gains' => '4 points de maîtrise · 1 compétence · 1 capacité',
            'flavor' => 'Tu as déjà foulé ce coin de terre. Il te le rend un peu.',
            'masteries' => [
                'Points' => 'Tu as 4 points. Une expertise nommée par ton style (2 points) si tu la veux, et des kits de route, des langues ou des jeux de camp pour le reste, 1 point chacun (quatre au plus). Pas de métier.',
            ],
            'style_masteries' => [
                'guide' => [
                    'Compétence' => 'Tu en choisis une parmi Survie, Histoire ou Persuasion.',
                    'Langue' => 'Ton style met en avant une langue de plus, pour les régions lointaines.',
                    'Expertise' => 'Survie ou Perception, si tu la maîtrises déjà.',
                ],
                'pisteur-euse' => [
                    'Compétence' => 'Tu en choisis une parmi Investigation, Perspicacité ou Nature.',
                    'Outil' => 'Ton style met en avant le nécessaire de moulage (plâtre, cire).',
                    'Expertise' => 'Survie ou Investigation, si tu la maîtrises déjà.',
                ],
                'eclaireur-euse' => [
                    'Compétence' => 'Tu en choisis une parmi Athlétisme, Discrétion ou Perception.',
                    'Outil' => 'Ton style met en avant les crampons et les pitons.',
                    'Expertise' => 'Survie, Athlétisme ou Discrétion, si tu la maîtrises déjà.',
                ],
                'campeur-euse' => [
                    'Compétence' => 'Tu en choisis une parmi Survie, Médecine ou Athlétisme.',
                    'Jeu' => 'Ton style met en avant un jeu de camp de plus (dés, osselets, cartes).',
                    'Expertise' => 'Survie ou Nature, si tu la maîtrises déjà.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Piste ouverte',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Une fois par jour, tu trouves un raccourci. Le voyage du jour prend la moitié du temps, ou évite une rencontre banale. Le MJ dit si le terrain refuse.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Les deux à la fois',
                            'effect' => 'Une fois par jour, tu trouves un raccourci. Le voyage du jour prend la moitié du temps et évite une rencontre banale. Le MJ dit si le terrain refuse.',
                        ],
                    ],
                ],
                $link('Lien télépathique', 'choix', 'guide'),
                $link('Légende', 'choix', 'guide'),
                $link('Scrutation', 'choix', 'pisteur-euse'),
                [
                    'name' => 'Contre-piste',
                    'type' => $freeSlot,
                    'style' => 'pisteur-euse',
                    'pa' => '3',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu sais si une trace a été brouillée exprès : faux pas, retour en arrière, rivière remontée. Test d’Investigation, DD 18 : tu retrouves la vraie direction. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Sans test',
                            'effect' => 'Tu sais si une trace a été brouillée exprès : faux pas, retour en arrière, rivière remontée. Tu retrouves la vraie direction sans test, sauf si une magie l’a effacée. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Vol', 'choix', 'eclaireur-euse'),
                $link('Œil magique', 'choix', 'eclaireur-euse'),
                [
                    'name' => 'Abri de toile',
                    'type' => $freeSlot,
                    'style' => 'campeur-euse',
                    'pa' => '3',
                    'casting_time' => '10 minutes',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, tu poses un abri contre la pluie et le vent, pour six. Il tient jusqu’au prochain repos. Ce n’est pas un fortin.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Tempête, douze personnes',
                            'effect' => 'En 10 minutes, tu poses un abri contre la pluie, le vent et la tempête, pour douze. Il tient jusqu’au prochain repos. Ce n’est pas un fortin.',
                        ],
                    ],
                ],
                [
                    'name' => 'Veille',
                    'type' => $freeSlot,
                    'style' => 'campeur-euse',
                    'pa' => '2',
                    'is_magic' => false,
                    'effect' => 'Tu montes la garde. Tant que tu es éveillé·e, le groupe ne peut pas être surpris par ce que tu pourrais voir ou entendre. Ce repos-là, tu dors moins : pas d’autre bénéfice.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Sans fatigue',
                            'effect' => 'Tu montes la garde. Tant que tu es éveillé·e, le groupe ne peut pas être surpris par ce que tu pourrais voir ou entendre. Ta veille ne te coûte pas ton repos long.',
                        ],
                    ],
                ],
                $link('Communion avec la nature'),
                $link('Liberté de mouvement'),
            ],
        ],
        15 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_saves' => [],
                'languages_open' => false,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_instruments' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_games' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_jobs' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 aptitude · 1 capacité',
            'flavor' => 'Tu vois le campement d’hier, le piège d’avant-hier, et celui qu’on n’a pas encore tendu.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Une expertise nommée par ton style (2 points), ou une compétence de ta liste et un kit, une langue ou un jeu, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'guide' => [
                    'Compétence' => 'Une parmi Survie, Perception, Histoire ou Persuasion.',
                    'Expertise' => 'Survie ou Perception, si tu la maîtrises déjà.',
                    'Langue' => 'Ton style met en avant une langue de plus.',
                ],
                'pisteur-euse' => [
                    'Compétence' => 'Une parmi Investigation, Survie, Perception ou Nature.',
                    'Expertise' => 'Survie ou Investigation, si tu la maîtrises déjà.',
                ],
                'eclaireur-euse' => [
                    'Compétence' => 'Une parmi Athlétisme, Acrobaties, Discrétion ou Perception.',
                    'Expertise' => 'Athlétisme ou Discrétion, si tu la maîtrises déjà.',
                ],
                'campeur-euse' => [
                    'Compétence' => 'Une parmi Survie, Nature, Médecine ou Athlétisme.',
                    'Expertise' => 'Survie ou Nature, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Vieilles pierres',
                    'type' => 'Passive',
                    'effect' => 'Devant une ruine, une borne ou un vieux chemin, tu sais sans jet à peu près quand il a servi pour la dernière fois, et par qui : des marchands, une armée, des pèlerins. Pas leurs noms.',
                ],
                [
                    'name' => 'Route longue',
                    'type' => 'Passive',
                    'style' => 'guide',
                    'effect' => 'Quand tu guides le voyage, le groupe marche deux heures de plus par jour sans fatigue de marche forcée. Une rencontre banale sur la route est repérée avant le contact.',
                ],
                [
                    'name' => 'Trace qui ne ment pas',
                    'type' => 'Passive',
                    'style' => 'pisteur-euse',
                    'effect' => 'Une créature dont tu as lu la trace cette semaine, tu sais si elle est passée là où tu te tiens. Oui ou non, même après la pluie. Une magie qui le cache explicitement, non.',
                ],
                [
                    'name' => 'Œil de l’éclaireur·euse',
                    'type' => 'Passive',
                    'style' => 'eclaireur-euse',
                    'effect' => 'En terrain naturel, tu repères sans jet les traces récentes, les campements abandonnés et les pièges que la magie n’a pas cachés. Le groupe ne peut pas être surpris tant que tu es éveillé·e et que tu peux voir.',
                ],
                [
                    'name' => 'Nuit réparatrice',
                    'type' => 'Contextuelle (repos)',
                    'style' => 'campeur-euse',
                    'effect' => 'Après un repos long dans un camp que tu as posé, chaque allié·e retire un niveau de fatigue de plus, et récupère un dé de vie de plus.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Guide du groupe',
                    'type' => $freeSlot,
                    'pa' => '4',
                    'is_magic' => false,
                    'effect' => 'Pendant un voyage, tes allié·e·s ont l’avantage aux tests de Survie et de Perception que tu diriges. Ils n’ont pas ton résultat : tu montres, ils suivent.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Athlétisme aussi',
                            'effect' => 'Pendant un voyage, tes allié·e·s ont l’avantage aux tests de Survie, de Perception et d’Athlétisme que tu diriges. Ils n’ont pas ton résultat : tu montres, ils suivent.',
                        ],
                    ],
                ],
                [
                    'name' => 'Traversée impossible',
                    'type' => $freeSlot,
                    'style' => 'guide',
                    'pa' => '4',
                    'casting_time' => '1 heure',
                    'time_before_use_again' => '1×/semaine',
                    'is_magic' => false,
                    'effect' => 'Une fois par semaine, tu fais passer six personnes par un obstacle qui devrait les arrêter : une crête, un marais, un éboulis. Une heure. Un mur de magie tient encore. 4 PA depuis la réserve de Wakfu.',
                ],
                $link('Divination', 'choix', 'guide'),
                $link('Vision suprême', 'choix', 'pisteur-euse'),
                [
                    'name' => 'Proie en vue',
                    'type' => $freeSlot,
                    'style' => 'pisteur-euse',
                    'pa' => '4',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Une fois par jour, sur une piste que tu suis, tu sais si la créature est encore devant, et à peu près à quelle distance : moins d’une heure, une demi-journée, plus. Une magie qui la cache te ferme la porte.',
                ],
                [
                    'name' => 'Premier pas',
                    'type' => $freeSlot,
                    'style' => 'eclaireur-euse',
                    'pa' => '4',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Une fois par jour, tu vois le piège ou le mauvais pas avant d’y mettre le pied, dans un rayon de 9 m, sans jet. Un piège magique compte, s’il a un déclencheur visible.',
                ],
                $link('Façonnage de la pierre', 'choix', 'eclaireur-euse'),
                $link('Terrain hallucinatoire', 'choix', 'eclaireur-euse'),
                [
                    'name' => 'Relais de piste',
                    'type' => $freeSlot,
                    'style' => 'campeur-euse',
                    'pa' => '3',
                    'is_magic' => false,
                    'effect' => 'Tu caches un sac dans un lieu déjà foulé : une journée de rations, une corde, une lanterne. Tu le retrouves plus tard. Une cache à la fois.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Trois caches',
                            'effect' => 'Tu caches un sac dans un lieu déjà foulé : une journée de rations, une corde, une lanterne. Tu le retrouves plus tard. Trois caches à la fois, dans trois régions si tu veux.',
                        ],
                    ],
                ],
                $link('Festin des héros', 'choix', 'campeur-euse'),
                $link('Trouver un chemin'),
            ],
        ],
        20 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_saves' => [],
                'languages_open' => false,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_instruments' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_games' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
                'style_jobs' => [
                    'guide' => [],
                    'pisteur-euse' => [],
                    'eclaireur-euse' => [],
                    'campeur-euse' => [],
                ],
            ],
            'gains' => '4 points : 2 achats parmi expertise, aptitude, capacité',
            'flavor' => 'Le Monde a des plis. Tu en as marché quelques-uns.',
            'masteries' => [
                'Points' => 'Tu as 4 points et tu achètes deux des trois, 2 points chacun : une expertise nommée par ton style, une aptitude, une capacité.',
            ],
            'style_masteries' => [
                'guide' => ['Expertise' => 'Survie ou Perception, déjà maîtrisée, pas encore en expertise.'],
                'pisteur-euse' => ['Expertise' => 'Survie ou Investigation, déjà maîtrisée, pas encore en expertise.'],
                'eclaireur-euse' => ['Expertise' => 'Survie, Athlétisme ou Discrétion, déjà maîtrisée, pas encore en expertise.'],
                'campeur-euse' => ['Expertise' => 'Survie ou Nature, déjà maîtrisée, pas encore en expertise.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Connu·e des routes',
                    'type' => 'Contextuelle (route)',
                    'effect' => 'Sur les routes, on connaît ton nom. Passeurs, aubergistes de relais et guides du coin te logent et te renseignent. Tu as l’avantage au premier test de Persuasion de la scène avec eux. En ville, ton nom ne vaut rien.',
                ],
                [
                    'name' => 'Boussole vivante',
                    'ritual_available' => true,
                    'type' => 'Passive',
                    'style' => 'guide',
                    'effect' => 'Tu ne peux plus être égaré·e, même par une magie qui brouille le chemin : tu sais toujours où est le nord et par où tu es venu·e. Un portail ou une téléportation, si.',
                ],
                [
                    'name' => 'Le sol raconte',
                    'type' => 'Passive',
                    'style' => 'pisteur-euse',
                    'effect' => 'En 10 minutes sur un lieu, tu reconstitues à grands traits ce qui s’y est passé dans les trois derniers jours : un camp, une bagarre, une fuite, combien, dans quel ordre. Une magie qui efface les traces te ferme la porte.',
                ],
                [
                    'name' => 'Voie ouverte',
                    'type' => 'Passive',
                    'style' => 'eclaireur-euse',
                    'effect' => 'Quand tu as franchi un obstacle naturel (paroi, gué, crevasse), tes allié·e·s qui passent derrière toi dans la même scène réussissent le test sans jet si le DD est de 15 ou moins. Au-delà, ils ont l’avantage.',
                ],
                [
                    'name' => 'Feu qui tient',
                    'type' => 'Passive',
                    'style' => 'campeur-euse',
                    'effect' => 'Un feu que tu as allumé ne s’éteint ni sous la pluie ni sous le vent, et les bêtes banales ne s’en approchent pas. Autour, cette nuit-là, le groupe a l’avantage aux jets de sauvegarde contre la peur.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Carte du Monde',
                    'type' => $freeSlot,
                    'pa' => '6',
                    'time_before_use_again' => '1×/mois',
                    'effect' => 'Une fois par mois, tu ouvres un chemin vers un lieu que tu as déjà foulé, même sur un autre continent. Le groupe, six personnes, arrive au plus près praticable. Un lieu jamais vu demande un ancrage : un objet, une carte, un témoin.',
                ],
                [
                    'name' => 'Le pli du Monde',
                    'type' => $freeSlot,
                    'style' => 'guide',
                    'pa' => '6',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Une fois par jour, tu sais si un lieu que tu nommes, et que tu as déjà foulé, est encore joignable à pied depuis ici, et en combien de jours, à la grosse. Tu n’y vas pas. Tu le sais.',
                ],
                $link('Zaap de poche', 'choix', 'guide'),
                [
                    'name' => 'Dernière trace',
                    'type' => $freeSlot,
                    'style' => 'pisteur-euse',
                    'pa' => '6',
                    'casting_time' => '10 minutes',
                    'time_before_use_again' => '1×/semaine',
                    'effect' => 'Une fois par semaine, tu nommes une créature dont tu as déjà lu la trace. Tu sais où elle a laissé sa dernière trace, sur le même continent : la région, puis le lieu à un kilomètre près. Une magie qui la cache te donne seulement la région.',
                ],
                $link('Légende', 'choix', 'pisteur-euse'),
                $link('Excavation', 'choix', 'eclaireur-euse'),
                $link('Fusion dans la pierre', 'choix', 'eclaireur-euse'),
                [
                    'name' => 'Bivouac de poche',
                    'type' => $freeSlot,
                    'style' => 'campeur-euse',
                    'pa' => '6',
                    'duration' => '8 heures',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu déplies un camp pour huit heures : des toiles, un feu, le silence dehors. Six personnes y dorment. Rien de ce qu’il crée ne reste quand il se replie. Une fois par jour. 6 PA depuis la réserve de Wakfu.',
                ],
                $link('Contrôle du climat', 'choix', 'campeur-euse'),
                $link('Téléportation'),
            ],
        ],
    ],
];
