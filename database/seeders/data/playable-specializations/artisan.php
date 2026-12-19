<?php

declare(strict_types=1);

/**
 * Fiche jouable de spécialisation : l’Artisan·e, fiche au barème 2.4.6.
 *
 * Signature : Œil du matériau, imposée au niveau 1 (capacity_pick 2 : la signature + une au choix).
 * Dès le niveau 3, chaque style (forgeron, façonneur, alchimiste) a ses maîtrises, ses capacités et ses aptitudes ;
 * le rituel s’ouvre au niveau 6 pour l’Alchimiste seulement.
 * Spé-métier : jusqu’à deux métiers dès le niveau 1 (2 pts chacun, dans le budget), un troisième au 6 ou au 12.
 * Ligne instruments fermée ; les outils (jusqu’à 3 en plus du kit) prennent le relais.
 * Ton : docs/IA/TON.md.
 *
 * @return array<string, mixed>
 */
$signature = 'garantie';
$pick = 'choix';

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
    'name' => 'Artisan·e',
    'importPageSlug' => 'import-specialization-artisan-e',
    'importPageTitle' => 'Spécialisation Artisan·e',
    'sectionSlugPrefix' => 'import-artisan-e',
    'shortDescription' => 'Spécialisation tournée vers la fabrication, la réparation et les métiers.',
    'description' => 'Tu vis du geste et de la matière : recettes, réparations, œil pour un bon minerai. Guildes de Bonta, forges de Brâkmar, établi de village : un métier, tout le monde peut en apprendre ; toi, tu en fais une identité.',
    'identity' => 'En tant qu’Artisan·e, tu transformes le monde plutôt que de seulement le traverser. Tes capacités servent à estimer, réparer, inventer. On te cherche pour qu’un objet tienne, pas pour un 13ᵉ sort de classe.',
    'focus' => 'Fabrication, réparation, métiers, ateliers',
    'characteristics' => 'Intelligence (principale). Force pour la forge et le bois.',
    'idealFor' => 'Forgelance, Xélor, Enutrof, Steamer ; tout personnage qui veut vivre de ses mains hors des sorts de classe.',
    'difference' => 'Un personnage peut apprendre jusqu’à 6 métiers sans cette spécialisation (section 4.3). L’Artisan·e n’est pas « quelqu’un qui a un métier » : c’est quelqu’un dont le métier change la table. Tu ne remplaces pas le Négociant pour vendre, ni le Forgelance pour frapper.',
    'synergies' => [
        'Forgelance' => 'Le forgeron de légende, lame et métier collés l’un à l’autre.',
        'Xélor' => 'Mécanismes, horloges, objets bizarres.',
        'Enutrof' => 'La chaîne complète : minerai, lingot, vente.',
        'Steamer' => 'La machine et l’établi : deux façons de faire tenir un objet.',
    ],
    'progression' => [
        1 => ['6 points de maîtrise', '2 compétences', '1 kit d’outils', '1 sauvegarde (Intelligence)', '1 aptitude', 'Œil du matériau + 1 capacité'],
        3 => ['3 points de maîtrise', 'Style', '2ᵉ sauvegarde (style)', '1 capacité'],
        6 => ['2 points de maîtrise', '1 compétence', '1 aptitude', '2 capacités', 'Rituel (Alchimiste)'],
        9 => ['2 points de maîtrise', '1 aptitude', '1 capacité'],
        12 => ['4 points de maîtrise', '1 compétence', '1 capacité'],
        15 => ['2 points de maîtrise', '1 aptitude', '1 capacité'],
        20 => ['4 points : 2 achats parmi expertise, aptitude, capacité'],
    ],
    'styles_at' => 3,
    'styles' => [
        'forgeron' => [
            'name' => 'Forgeron',
            'blurb' => 'Tu chauffes, tu frappes, tu sors le minerai. La pièce doit tenir un coup.',
            'save' => 'la Force',
            'ritual' => null,
        ],
        'faconneur' => [
            'name' => 'Façonneur',
            'blurb' => 'Tu coupes, tu couds, tu ajustes. Le bois, le cuir, le tissu ou la pierre prennent la forme qu’il faut.',
            'save' => 'l’Agilité',
            'ritual' => null,
        ],
        'alchimiste' => [
            'name' => 'Alchimiste',
            'blurb' => 'Tu mesures, tu fais macérer, tu goûtes du bout des lèvres. La préparation a un effet, ou elle n’en a pas.',
            'save' => 'la Sagesse',
            'ritual' => 6,
        ],
    ],
    'levels' => [
        1 => [
            'offers' => [
                'skills' => [
                    'arcana_mastery',
                    'athletics_mastery',
                    'history_mastery',
                    'investigation_mastery',
                    'nature_mastery',
                    'perception_mastery',
                ],
                'save' => 'save_intelligence_mastery',
                'style_skills' => [],
                'style_saves' => [],
                'languages_open' => true,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => true,
                'style_tools' => [],
                'style_instruments' => [],
                'style_games' => [],
                'style_jobs' => [],
            ],
            'gains' => '6 points de maîtrise · 2 compétences · 1 kit d’outils · 1 sauvegarde (Intelligence) · 1 aptitude · Œil du matériau + 1 capacité',
            'flavor' => 'Tu poses tes outils et tu choisis ton premier métier sérieux. Ce n’est pas encore de la magie : c’est de l’habitude.',
            'masteries' => [
                'Points' => 'Tu as 6 points. Un métier coûte 2 points : la plupart des Artisan·e·s en prennent un ou deux dès maintenant, un d’artisanat et un de récolte. Le reste va en outils, langues ou jeux, 1 point chacun.',
                'Commun' => 'Tu parles le commun, comme tout le monde.',
                'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Intelligence.',
                'Compétences' => 'Choisis-en deux parmi : Investigation, Perception, Arcanes, Athlétisme, Histoire, Nature.',
                'Outils' => 'Le kit de ton métier d’artisanat t’est offert (forge, bijouterie, couture, menuiserie…). Tu peux en prendre jusqu’à trois autres, 1 point chacun.',
                'Métiers' => 'Jusqu’à deux métiers au niveau 1, 2 points chacun. Tu fabriques du Commun. La forgemagie n’est pas dans cette liste.',
                'Langues et jeux' => 'Jusqu’à deux langues et deux jeux, 1 point chacun. Le jargon des guildes, tu l’apprends en travaillant.',
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Tour de main',
                    'type' => 'Contextuelle (1×/scène)',
                    'effect' => 'Une fois par scène, tu as l’avantage à un test avec des outils que tu maîtrises.',
                ],
                [
                    'name' => 'Jargon des guildes',
                    'type' => 'Passive',
                    'effect' => 'Tu reconnais à vue la marque d’une guilde ou d’un atelier sur un objet fabriqué, et la région d’où il sort. Tu as l’avantage aux tests d’Histoire sur l’origine d’une pièce d’artisanat.',
                ],
                [
                    'name' => 'Bonne veine',
                    'type' => 'Contextuelle (récolte)',
                    'effect' => 'Quand tu récoltes pour un de tes métiers, tu vois sans test si le filon, l’arbre ou la plante est épuisé ou malade. Une fois par jour, tu ramènes une unité de plus d’une ressource commune.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Œil du matériau',
                    'type' => $signature,
                    'pa' => '1',
                    'effect' => 'En 10 minutes (1 PA depuis la réserve de Wakfu en combat), tu estimes rareté, défauts et usage d’une ressource ou d’un objet non magique. Tu ne lis pas les enchantements volontairement cachés.',
                ],
                [
                    'name' => 'Établi familier',
                    'type' => $pick,
                    'casting_time' => '1 heure',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Sur un vrai établi, avec les ressources, une heure te suffit pour fabriquer un objet Commun de ton métier d’artisanat, sans jet. Une fois par jour.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Peu commun',
                            'effect' => 'Sur un vrai établi, avec les ressources, une heure te suffit pour fabriquer un objet Commun de ton métier d’artisanat, sans jet. Quatre heures pour un objet Peu commun, sans jet non plus. Une fois par jour.',
                        ],
                    ],
                ],
                $link('Identification'),
                $link('Lumière'),
                $link('Main du mage'),
                $link('Alarme'),
                $link('Réparation'),
            ],
        ],
        3 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'forgeron' => [
                        'athletics_mastery',
                        'intimidation_mastery',
                        'investigation_mastery',
                    ],
                    'faconneur' => [
                        'investigation_mastery',
                        'perception_mastery',
                        'stealth_mastery',
                    ],
                    'alchimiste' => [
                        'arcana_mastery',
                        'medicine_mastery',
                        'nature_mastery',
                    ],
                ],
                'style_saves' => [
                    'forgeron' => 'save_strength_mastery',
                    'faconneur' => 'save_agility_mastery',
                    'alchimiste' => 'save_wisdom_mastery',
                ],
                'languages_open' => true,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => true,
                'style_tools' => [
                    'forgeron' => [
                        'outils de forgeron',
                        'pioche de mineur',
                    ],
                    'faconneur' => [
                        'outils de menuisier',
                        'de tailleur',
                        'de sculpteur',
                    ],
                    'alchimiste' => [
                        'l’alambic',
                        'kit d’herboriste',
                    ],
                ],
                'style_instruments' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_games' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_jobs' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
            ],
            'gains' => '3 points de maîtrise · Style · 2ᵉ sauvegarde (style) · 1 capacité',
            'unlock_style' => true,
            'flavor' => 'On te laisse un établi à toi. Tu commences à copier ce que tu as vu, pas seulement ce qu’on t’a appris.',
            'masteries' => [
                'Points' => 'Tu as 3 points : jusqu’à deux compétences (1 point chacune) parmi la liste du niveau 1 et celle de ton style. Le reste va en outils, langues ou jeux, 1 point chacun.',
                'Style' => 'Choisis Forgeron, Façonneur ou Alchimiste, de préférence celui qui colle à tes métiers. Ce choix est définitif.',
            ],
            'style_masteries' => [
                'forgeron' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Force.',
                    'Compétences' => 'Ta liste s’ouvre à Athlétisme, Intimidation et Investigation.',
                    'Outils' => 'Ton style met en avant les outils de forgeron et la pioche de mineur.',
                ],
                'faconneur' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Agilité.',
                    'Compétences' => 'Ta liste s’ouvre à Perception, Investigation et Discrétion.',
                    'Outils' => 'Ton style met en avant les outils de menuisier, de tailleur et de sculpteur.',
                ],
                'alchimiste' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Sagesse.',
                    'Compétences' => 'Ta liste s’ouvre à Nature, Médecine et Arcanes.',
                    'Outils' => 'Ton style met en avant l’alambic et le kit d’herboriste.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Esquisse de recette',
                    'type' => $pick,
                    'casting_time' => '10 minutes',
                    'is_magic' => false,
                    'effect' => 'Après dix minutes sur un objet Commun ou Peu commun, tu fais un test d’Intelligence (Investigation), DD 12. Réussite : tu notes une recette imparfaite. Échec : les ressources de l’essai sont perdues.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Objet Rare, DD 15',
                            'effect' => 'Après dix minutes sur un objet Commun, Peu commun ou Rare, tu fais un test d’Intelligence (Investigation) : DD 12, ou DD 15 pour un objet Rare. Réussite : tu notes une recette imparfaite. Échec : les ressources de l’essai sont perdues.',
                        ],
                    ],
                ],
                [
                    'name' => 'Réparation de fortune',
                    'type' => $pick,
                    'style' => 'forgeron',
                    'pa' => '2',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Avec tes outils, tu remets en état un objet cassé ou usé, non magique. En une heure, au calme, la réparation tient. En combat, 2 PA depuis la réserve de Wakfu : elle tient jusqu’à la fin de la scène, puis elle lâche. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Objet magique mineur',
                            'effect' => 'Avec tes outils, tu remets en état un objet cassé ou usé, même un objet magique Commun ou Peu commun (sa magie ne revient qu’après un repos long). En une heure, au calme, la réparation tient. En combat, 2 PA depuis la réserve de Wakfu : elle tient jusqu’à la fin de la scène, puis elle lâche. Une fois par scène.',
                        ],
                    ],
                ],
                [
                    'name' => 'Lame redressée',
                    'type' => $pick,
                    'style' => 'forgeron',
                    'pa' => '1',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu redresses une arme ou une armure abîmée, faussée ou ébréchée. Jusqu’à la fin de la scène, elle n’a plus le malus d’un matériel abîmé. En combat, 1 PA. Une fois par scène.',
                ],
                [
                    'name' => 'Marque d’atelier',
                    'type' => $pick,
                    'style' => 'forgeron',
                    'is_magic' => false,
                    'effect' => 'Tu poinçonnes une pièce sortie de tes mains. Auprès d’une guilde qui a vu cette marque, tu as l’avantage au premier test de Chance de la scène. Si tu as déjà vendu de la camelote sous cette marque, le test a le désavantage.',
                ],
                $link('Flamme éternelle', 'choix', 'forgeron'),
                [
                    'name' => 'Mesure juste',
                    'type' => $pick,
                    'style' => 'faconneur',
                    'casting_time' => '1 minute',
                    'is_magic' => false,
                    'effect' => 'En une minute, tu estimes le poids, le volume, la pièce manquante ou le défaut d’assemblage d’un objet non magique. Tu repars avec un chiffre utile, pas avec une recette.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Bâtiment, navire, machine',
                            'effect' => 'En une minute, tu estimes le poids, le volume, la pièce manquante ou le défaut d’assemblage d’un objet non magique. En dix minutes, tu fais de même pour un mur, un pont, une charpente, une coque ou une grosse machine : tu sais où elle va céder. Un chiffre utile, pas une recette.',
                        ],
                    ],
                ],
                [
                    'name' => 'Retouche sur mesure',
                    'type' => $pick,
                    'style' => 'faconneur',
                    'casting_time' => '10 minutes',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'En dix minutes, tu ajustes un vêtement, une selle, une sangle ou un outil à la personne qui s’en sert. Jusqu’au prochain repos long, elle a l’avantage au premier test lié à cet objet. Une fois par jour.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Deux personnes',
                            'effect' => 'En dix minutes, tu ajustes un vêtement, une selle, une sangle ou un outil à la personne qui s’en sert. Tu peux le faire pour deux personnes par jour. Jusqu’au prochain repos long, chacune a l’avantage au premier test lié à son objet.',
                        ],
                    ],
                ],
                $link('Corde enchantée', 'choix', 'faconneur'),
                [
                    'name' => 'Goutte d’essai',
                    'type' => $pick,
                    'style' => 'alchimiste',
                    'pa' => '1',
                    'time_before_use_again' => '1×/scène',
                    'ritual_available' => true,
                    'is_magic' => false,
                    'effect' => 'Tu identifies une potion, un poison ou une préparation non magique en la sentant ou en y goûtant une goutte, sans danger. Tu nommes son effet évident. En combat, 1 PA. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Préparations magiques',
                            'effect' => 'Tu identifies une potion, un poison ou une préparation, même magique, en la sentant ou en y goûtant une goutte, sans danger. Tu nommes son effet évident. Un effet caché demande un test d’Intelligence (Arcanes), DD 18. En combat, 1 PA. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Détection du poison et des maladies', 'choix', 'alchimiste'),
                $link('Purification de la nourriture et de l\'eau', 'choix', 'alchimiste'),
                [
                    'name' => 'Main sûre',
                    'type' => $pick,
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Une fois par jour, tu relances un test de fabrication ou de réparation raté. Un 1 naturel reste un 1.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Deux fois par jour',
                            'time_before_use_again' => '2×/jour',
                            'effect' => 'Deux fois par jour, tu relances un test de fabrication ou de réparation raté. Un 1 naturel reste un 1.',
                        ],
                    ],
                ],
            ],
        ],
        6 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_saves' => [],
                'languages_open' => false,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => true,
                'style_tools' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_instruments' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_games' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_jobs' => [
                    'forgeron' => [
                        'forgeur',
                        'mineur',
                        'bricoleur',
                        'au niveau 1',
                    ],
                    'faconneur' => [
                        'tailleur',
                        'bricoleur',
                        'bûcheron',
                        'au niveau 1',
                    ],
                    'alchimiste' => [
                        'paysan',
                        'herboriste',
                        'au niveau 1',
                    ],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 compétence · 1 aptitude · 2 capacités · rituel (Alchimiste)',
            'flavor' => 'Tu n’es plus bloqué·e hors des murs. Tes outils tiennent dans un sac, et ta signature commence à circuler.',
            'masteries' => [
                'Points' => 'Tu as 2 points : un métier de plus (2 points, trois au plus sur ta carrière), ou deux outils, langues ou jeux (1 point chacun). Si tu prends ton troisième métier ici, tu ne le reprends pas au niveau 12.',
            ],
            'style_masteries' => [
                'forgeron' => [
                    'Compétence' => 'Une parmi Athlétisme, Intimidation ou Investigation.',
                    'Métier' => 'Si tu en prends un : forgeur, mineur ou bricoleur, au niveau 1.',
                ],
                'faconneur' => [
                    'Compétence' => 'Une parmi Perception, Investigation ou Discrétion.',
                    'Métier' => 'Si tu en prends un : tailleur, bricoleur ou bûcheron, au niveau 1.',
                ],
                'alchimiste' => [
                    'Compétence' => 'Une parmi Nature, Médecine ou Arcanes.',
                    'Métier' => 'Si tu en prends un : paysan ou herboriste, au niveau 1.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Outils bien tenus',
                    'type' => 'Passive',
                    'effect' => 'Tes outils ne cassent pas sur un échec, même sur un 1 naturel. Avec des outils empruntés ou de fortune du bon métier, tu n’as pas de désavantage.',
                ],
                [
                    'name' => 'Peau de forge',
                    'type' => 'Passive',
                    'style' => 'forgeron',
                    'effect' => 'La chaleur d’une forge, d’un four ou d’un métal chauffé ne te gêne pas : tu le tiens à mains nues le temps d’un geste. Tu as l’avantage aux jets de sauvegarde contre la chaleur extrême non magique. Pas contre un sort de feu.',
                ],
                [
                    'name' => 'Réseau d’ateliers',
                    'type' => 'Contextuelle (ville)',
                    'style' => 'faconneur',
                    'effect' => 'En ville, tu trouves un établi et un contact de métier sans jet, sauf dans un quartier vraiment hostile. On te prête des outils courants. On ne te donne pas un artefact.',
                ],
                [
                    'name' => 'Palais d’alchimiste',
                    'type' => 'Passive',
                    'style' => 'alchimiste',
                    'effect' => 'À la première gorgée, tu sais si une boisson ou un plat est drogué ou empoisonné. Tu as l’avantage aux jets de sauvegarde contre les poisons avalés non magiques.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Atelier portable',
                    'type' => $pick,
                    'casting_time' => '1 heure',
                    'duration' => 'Jusqu’au prochain repos long',
                    'is_magic' => false,
                    'effect' => 'En une heure, tu montes un établi de fortune. Tu peux fabriquer hors d’une ville : tes tests d’outils ont le désavantage, au lieu d’être impossibles faute d’établi. L’établi tient jusqu’au prochain repos long.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Sans désavantage',
                            'casting_time' => '10 minutes',
                            'effect' => 'En dix minutes, tu montes un établi de fortune. Tu peux fabriquer hors d’une ville, sans désavantage à tes tests d’outils. L’établi tient jusqu’au prochain repos long.',
                        ],
                    ],
                ],
                [
                    'name' => 'Coin et colle',
                    'type' => $pick,
                    'style' => 'forgeron',
                    'pa' => '2',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu improvises une réparation qui doit tenir le temps d’une scène : une porte, une roue, une attache, une grille. Dix minutes, ou 2 PA en combat. Ensuite ça lâche. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Tient une journée',
                            'effect' => 'Tu improvises une réparation qui tient jusqu’au prochain repos long : une porte, une roue, une attache, une grille. Dix minutes, ou 2 PA en combat. Ensuite ça lâche. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Verrou magique', 'choix', 'forgeron'),
                $link('Agrandir/rétrécir', 'choix', 'forgeron'),
                [
                    'name' => 'Signature d’artisan',
                    'type' => $pick,
                    'style' => 'faconneur',
                    'is_magic' => false,
                    'effect' => 'Tu signes une pièce. Dans une autre ville, une guilde qui respecte le geste te reconnaît : tu as l’avantage au premier test social avec elle dans la scène. Quelqu’un qui copie ta marque, tu le vois sans test.',
                ],
                $link('Serviteur invisible', 'choix', 'faconneur'),
                $link('Collet magique', 'choix', 'faconneur'),
                [
                    'name' => 'Baume d’atelier',
                    'type' => $pick,
                    'style' => 'alchimiste',
                    'casting_time' => '10 minutes',
                    'duration' => 'Jusqu’au prochain repos long',
                    'time_before_use_again' => '1×/jour',
                    'ritual_available' => true,
                    'is_magic' => false,
                    'effect' => 'En dix minutes, avec des herbes et ton alambic, tu prépares deux doses de baume. Une dose appliquée rend 1d4 PV ou arrête un saignement. Les doses s’éventent au prochain repos long. Une fois par jour.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => '1d8 PV, trois doses',
                            'effect' => 'En dix minutes, avec des herbes et ton alambic, tu prépares trois doses de baume. Une dose appliquée rend 1d8 PV, arrête un saignement ou retire l’état Empoisonné d’origine naturelle. Les doses s’éventent au prochain repos long. Une fois par jour.',
                        ],
                    ],
                ],
                $link('Protection contre le poison', 'choix', 'alchimiste'),
                $link('Restauration inférieure', 'choix', 'alchimiste'),
                $link('Aide'),
                $link('Localiser un objet'),
            ],
        ],
        9 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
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
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_instruments' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_games' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_jobs' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 aptitude · 1 capacité',
            'flavor' => 'Tu ne poses plus seulement une pièce : tu changes un peu ce que l’objet fait, le temps d’une scène.',
            'masteries' => [
                'Points' => 'Tu as 2 points : une expertise nommée par ton style (2 points), ou une compétence de ta liste plus un outil, une langue ou un jeu, ou deux outils, langues ou jeux.',
            ],
            'style_masteries' => [
                'forgeron' => [
                    'Compétence' => 'Une parmi Athlétisme, Intimidation ou Histoire.',
                    'Expertise' => 'Investigation ou Athlétisme, si tu la maîtrises déjà.',
                ],
                'faconneur' => [
                    'Compétence' => 'Une parmi Perception, Discrétion ou Histoire.',
                    'Expertise' => 'Investigation ou Perception, si tu la maîtrises déjà.',
                ],
                'alchimiste' => [
                    'Compétence' => 'Une parmi Nature, Médecine ou Arcanes.',
                    'Expertise' => 'Investigation ou Médecine, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Carnet de tête',
                    'type' => 'Passive',
                    'effect' => 'Tu retiens sans carnet toute recette que tu as fabriquée ou esquissée. Tu as l’avantage aux tests d’Investigation pour comprendre à quoi sert un mécanisme ou un outil non magique inconnu.',
                ],
                [
                    'name' => 'Entretien du soir',
                    'type' => 'Contextuelle (repos long)',
                    'style' => 'forgeron',
                    'effect' => 'Si tu passes une heure d’un repos long à entretenir l’équipement, jusqu’à quatre armes ou armures du groupe ne peuvent pas être brisées ni faussées par un effet non magique jusqu’au repos long suivant.',
                ],
                [
                    'name' => 'Gestes économiques',
                    'type' => 'Passive',
                    'style' => 'faconneur',
                    'effect' => 'Le temps de fabrication de tes métiers d’Artisan·e est réduit d’un quart, sans descendre sous dix minutes. Tu gagnes du temps, pas des ressources.',
                ],
                [
                    'name' => 'Macération lente',
                    'type' => 'Passive',
                    'style' => 'alchimiste',
                    'effect' => 'Les potions, baumes et consommables que tu fabriques gardent leur effet deux fois plus longtemps avant de s’éventer. Une potion de soin de ta main rend 2 PV de plus.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Amélioration mineure',
                    'type' => $pick,
                    'casting_time' => '10 minutes',
                    'time_before_use_again' => '1×/objet/jour',
                    'is_magic' => false,
                    'effect' => 'Dix minutes, tes outils, un objet non magique. Jusqu’au prochain repos, il donne +1 à un jet d’attaque ou de compétence lié à son usage. Pas de cumul. Pas de forgemagie. Une fois par objet et par jour.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Deux objets',
                            'effect' => 'Dix minutes, tes outils, un ou deux objets non magiques. Jusqu’au prochain repos, chacun donne +1 à un jet d’attaque ou de compétence lié à son usage. Pas de cumul. Pas de forgemagie. Une fois par objet et par jour.',
                        ],
                    ],
                ],
                [
                    'name' => 'Tranchant trempé',
                    'type' => $pick,
                    'style' => 'forgeron',
                    'pa' => '1',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu trempes un tranchant ou une plaque. Jusqu’à la fin de la scène, la lame coupe une corde, un filet, une sangle ou une planche en une action, sans test. Ou bien la prochaine attaque critique contre cette armure devient une attaque normale. En combat, 1 PA. Une fois par scène.',
                ],
                [
                    'name' => 'Rien ne se perd',
                    'type' => $pick,
                    'style' => 'forgeron',
                    'is_magic' => false,
                    'effect' => 'Quand une fabrication rate, tu récupères la moitié des ressources communes engagées, arrondie à l’inférieur. Les ingrédients rares et magiques sont perdus.',
                ],
                $link('Fabrication', 'choix', 'forgeron'),
                [
                    'name' => 'Couture reprise',
                    'type' => $pick,
                    'style' => 'faconneur',
                    'casting_time' => '10 minutes',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Tu reprends une prise, une sangle ou une couture. Jusqu’au prochain repos long, la personne qui porte l’objet ignore le désavantage d’un équipement mal ajusté ou encombrant. Une fois par jour.',
                ],
                $link('Fabrication', 'choix', 'faconneur'),
                $link('Façonnage de la pierre', 'choix', 'faconneur'),
                [
                    'name' => 'Dose sûre',
                    'type' => $pick,
                    'style' => 'alchimiste',
                    'time_before_use_again' => '1×/jour',
                    'ritual_available' => true,
                    'is_magic' => false,
                    'effect' => 'Tu termines une dose de ton métier. Son effet évident est sûr : pas de test pour savoir si elle a pris, et pas d’effet secondaire raté. Une fois par jour.',
                ],
                $link('Panacée', 'choix', 'alchimiste'),
                [
                    'name' => 'Recette lue à l’envers',
                    'type' => $pick,
                    'casting_time' => '10 minutes',
                    'ritual_available' => true,
                    'is_magic' => false,
                    'effect' => 'Après dix minutes sur un objet Commun, tu nommes les ressources évidentes de sa fabrication. Pas les runes. Pas le secret d’un maître.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Peu commun',
                            'effect' => 'Après dix minutes sur un objet Commun ou Peu commun, tu nommes les ressources évidentes de sa fabrication, et l’atelier ou la région d’où il sort. Pas les runes. Pas le secret d’un maître.',
                        ],
                    ],
                ],
                $link('Bouche magique'),
            ],
        ],
        12 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_saves' => [],
                'languages_open' => true,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => true,
                'style_tools' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_instruments' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_games' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_jobs' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
            ],
            'gains' => '4 points de maîtrise · 1 compétence · 1 capacité',
            'flavor' => 'Tu tentes ce qui n’est pas encore dans le catalogue. Ça casse parfois. C’est le métier.',
            'masteries' => [
                'Points' => 'Tu as 4 points : une expertise nommée par ton style (2 points), ton troisième métier s’il n’a pas été pris au niveau 6 (2 points), et des outils, langues ou jeux (1 point chacun, jusqu’à quatre) pour le reste.',
            ],
            'style_masteries' => [
                'forgeron' => [
                    'Compétence' => 'Une parmi Athlétisme, Intimidation ou Investigation.',
                    'Expertise' => 'Investigation ou Athlétisme, si tu la maîtrises déjà.',
                    'Métier' => 'Le troisième métier s’il n’a pas été pris au niveau 6. La forgemagie peut l’être, si tu as déjà forgeur.',
                ],
                'faconneur' => [
                    'Compétence' => 'Une parmi Perception, Investigation ou Discrétion.',
                    'Expertise' => 'Investigation ou Perception, si tu la maîtrises déjà.',
                    'Métier' => 'Le troisième métier s’il n’a pas été pris au niveau 6. La forgemagie peut l’être, si tu as déjà forgeur.',
                ],
                'alchimiste' => [
                    'Compétence' => 'Une parmi Nature, Médecine ou Arcanes.',
                    'Expertise' => 'Investigation ou Médecine, si tu la maîtrises déjà.',
                    'Métier' => 'Le troisième métier s’il n’a pas été pris au niveau 6 (paysan, herboriste…), au niveau 1.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Prototype',
                    'type' => $pick,
                    'time_before_use_again' => '1×/semaine',
                    'is_magic' => false,
                    'effect' => 'Une fois par semaine, tu vises un objet d’une rareté au-dessus de ton niveau de métier. Test d’Intelligence (Investigation), DD 16, avec les ressources de la rareté visée. Échec : l’établi est hors service jusqu’à un repos long. Ce n’est pas une routine.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'DD 15, établi épargné',
                            'effect' => 'Une fois par semaine, tu vises un objet d’une rareté au-dessus de ton niveau de métier. Test d’Intelligence (Investigation), DD 15, avec les ressources de la rareté visée. Échec : les ressources sont perdues, l’établi tient. Ce n’est pas une routine.',
                        ],
                    ],
                ],
                [
                    'name' => 'Réparer l’irréparable',
                    'type' => $pick,
                    'style' => 'forgeron',
                    'casting_time' => '8 heures',
                    'is_magic' => false,
                    'effect' => 'Huit heures, tes outils, un artefact fêlé, une rune qui a sauté ou un mécanisme xélor arrêté. Test d’Intelligence (Investigation), DD 15. Réussite : ça tient. Échec : tu n’aggraves rien. Le MJ dit si la pièce est trop unique pour passer à l’établi.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Quatre heures',
                            'casting_time' => '4 heures',
                            'effect' => 'Quatre heures, tes outils, un artefact fêlé, une rune qui a sauté ou un mécanisme xélor arrêté. Test d’Intelligence (Investigation), DD 15. Réussite : ça tient. Échec : tu n’aggraves rien. Le MJ dit si la pièce est trop unique pour passer à l’établi.',
                        ],
                    ],
                ],
                $link('Lévitation', 'choix', 'forgeron'),
                $link('Réparer l’irréparable', 'choix', 'faconneur'),
                [
                    'name' => 'Ajustement d’usage',
                    'type' => $pick,
                    'style' => 'faconneur',
                    'casting_time' => '10 minutes',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Dix minutes, tes outils. Jusqu’au prochain repos, un objet change d’usage mineur : une sangle devient une poignée, une lame devient un levier, une cape devient un brancard. Pas de bonus de combat. Une fois par jour.',
                ],
                $link('Coffre secret', 'choix', 'faconneur'),
                [
                    'name' => 'Flacon de fumée',
                    'type' => $pick,
                    'style' => 'alchimiste',
                    'pa' => '2',
                    'po' => '6 cases',
                    'duration' => '1 minute',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu brises un flacon préparé à l’avance. Une fumée épaisse remplit un cube de 3 cases (6 m hors combat) pendant une minute : on n’y voit rien, on n’y vise personne. Un vent fort la dissipe. 2 PA depuis la réserve de Wakfu. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Fumée âcre',
                            'effect' => 'Tu brises un flacon préparé à l’avance. Une fumée épaisse remplit un cube de 3 cases (6 m hors combat) pendant une minute : on n’y voit rien, on n’y vise personne. Une créature qui y commence son tour fait un jet de Vitalité, DD 18, ou elle tousse et perd 1 PA. Un vent fort la dissipe. 2 PA depuis la réserve de Wakfu. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Restauration supérieure', 'choix', 'alchimiste'),
                $link('Légende'),
                $link('Œil magique'),
            ],
        ],
        15 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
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
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_instruments' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_games' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_jobs' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 aptitude · 1 capacité',
            'flavor' => 'Une pièce, parfois, sort mieux que le catalogue. Tu le savais déjà. Maintenant tu le vises.',
            'masteries' => [
                'Points' => 'Tu as 2 points : une expertise nommée par ton style (2 points), ou une compétence de ta liste plus un outil, une langue ou un jeu, ou deux outils, langues ou jeux.',
            ],
            'style_masteries' => [
                'forgeron' => [
                    'Compétence' => 'Une parmi Athlétisme, Intimidation, Investigation ou Histoire.',
                    'Expertise' => 'Investigation, Athlétisme ou Intimidation, si tu la maîtrises déjà.',
                ],
                'faconneur' => [
                    'Compétence' => 'Une parmi Perception, Investigation, Discrétion ou Histoire.',
                    'Expertise' => 'Investigation, Perception ou Discrétion, si tu la maîtrises déjà.',
                ],
                'alchimiste' => [
                    'Compétence' => 'Une parmi Nature, Médecine ou Arcanes.',
                    'Expertise' => 'Investigation, Médecine ou Nature, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Nom sur l’établi',
                    'type' => 'Contextuelle (ville)',
                    'effect' => 'Dans une ville où tu as déjà travaillé une journée, un atelier te prête des outils peu communs pour la journée, une fois par ville. Les artisan·e·s du coin te connaissent de nom.',
                ],
                [
                    'name' => 'Maître d’un geste',
                    'type' => 'Passive',
                    'style' => 'forgeron',
                    'effect' => 'Un de tes métiers d’artisanat est traité comme un niveau de plus pour la rareté maximale, sans dépasser 5. Tu choisis lequel en gagnant l’aptitude. Huit heures d’étude pour en changer.',
                ],
                [
                    'name' => 'Mains infatigables',
                    'type' => 'Passive',
                    'style' => 'faconneur',
                    'effect' => 'Tu travailles à l’établi jusqu’à douze heures par jour sans gagner de fatigue. Pendant un repos court, tu avances d’une heure une fabrication en cours.',
                ],
                [
                    'name' => 'Sang d’alambic',
                    'type' => 'Passive',
                    'style' => 'alchimiste',
                    'effect' => 'Les poisons et les maladies non magiques ne te touchent plus. Tu as l’avantage aux jets de sauvegarde contre les poisons magiques.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Pièce de maître',
                    'type' => $pick,
                    'time_before_use_again' => '1×/mois',
                    'is_magic' => false,
                    'effect' => 'Une fois par mois, un objet Commun ou Peu commun que tu fabriques se comporte comme un objet Rare pour un bonus mineur, au jugement du MJ. Tu dépenses les ressources d’un objet Rare. Pas besoin d’un 20 naturel.',
                ],
                [
                    'name' => 'Arme de renom',
                    'type' => $pick,
                    'style' => 'forgeron',
                    'time_before_use_again' => '1×/mois',
                    'is_magic' => false,
                    'effect' => 'Une fois par mois, une arme ou une armure que tu forges compte une rareté au-dessus pour un seul bonus mineur, au choix du MJ. Tu dépenses les ressources de cette rareté. Les forgerons qui la voient savent qui l’a faite.',
                ],
                $link('Télékinésie', 'choix', 'forgeron'),
                [
                    'name' => 'Mise à la taille',
                    'type' => $pick,
                    'style' => 'faconneur',
                    'time_before_use_again' => '1×/mois',
                    'is_magic' => false,
                    'effect' => 'Une fois par mois, une pièce que tu ajustes à quelqu’un lui donne l’avantage au premier test de chaque journée lié à cette pièce, pendant une semaine.',
                ],
                [
                    'name' => 'Copie honnête',
                    'type' => $pick,
                    'style' => 'faconneur',
                    'casting_time' => '1 jour',
                    'time_before_use_again' => '1×/semaine',
                    'is_magic' => false,
                    'effect' => 'En une journée, tu reproduis l’apparence d’un objet Commun ou Peu commun que tu as sous les yeux. La copie n’a pas la magie de l’original. Un examen attentif la perce : Investigation, DD 18. Une fois par semaine.',
                ],
                [
                    'name' => 'Préparation de maître',
                    'type' => $pick,
                    'style' => 'alchimiste',
                    'time_before_use_again' => '1×/mois',
                    'ritual_available' => true,
                    'is_magic' => false,
                    'effect' => 'Une fois par mois, une préparation que tu achèves agit un cran au-dessus de son effet évident : plus de PV, plus longtemps, ou un état de plus retiré. Le MJ dit le cran.',
                ],
                $link('Guérison', 'choix', 'alchimiste'),
                [
                    'name' => 'Œuvre unique',
                    'type' => $pick,
                    'time_before_use_again' => '1×/campagne',
                    'is_magic' => false,
                    'effect' => 'Avec le MJ, tu conçois un objet qui n’est pas dans le catalogue. C’est long, cher et mémorable. Une fois par campagne. Ce n’est pas un souhait, et un objet Unique de quête ne se fabrique toujours pas.',
                ],
                $link('Scrutation'),
            ],
        ],
        20 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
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
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_instruments' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_games' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
                'style_jobs' => [
                    'forgeron' => [],
                    'faconneur' => [],
                    'alchimiste' => [],
                ],
            ],
            'gains' => '4 points : 2 achats parmi expertise, aptitude, capacité',
            'flavor' => 'Deux gestes de toujours, sans y penser. Le reste, tu l’as déjà forgé.',
            'masteries' => [
                'Points' => 'Tu as 4 points et tu achètes deux des trois, 2 points chacun : une expertise, une aptitude ou une capacité ci-dessous.',
            ],
            'style_masteries' => [
                'forgeron' => ['Expertise' => 'Investigation, Athlétisme ou Intimidation, déjà maîtrisée, pas encore en expertise.'],
                'faconneur' => ['Expertise' => 'Investigation, Perception ou Discrétion, déjà maîtrisée, pas encore en expertise.'],
                'alchimiste' => ['Expertise' => 'Investigation, Médecine ou Nature, déjà maîtrisée, pas encore en expertise.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Geste de toujours',
                    'type' => 'Passive',
                    'effect' => 'Sur un test avec des outils que tu maîtrises, un 9 ou moins au d20 compte comme un 10.',
                ],
                [
                    'name' => 'Enclume vivante',
                    'type' => 'Passive',
                    'style' => 'forgeron',
                    'effect' => 'Un feu de camp et une pierre plate te suffisent pour forger comme à l’atelier. Tu as l’avantage aux tests de Force pour plier, tordre ou briser un objet de métal : barreau, chaîne, serrure.',
                ],
                [
                    'name' => 'Ouvrage invisible',
                    'type' => 'Passive',
                    'style' => 'faconneur',
                    'effect' => 'Une couture, un double fond ou un assemblage que tu caches dans un objet ne se trouve qu’avec un test d’Investigation, DD 20. Quand tu touches un objet, tu sens sans test une cache faite par quelqu’un d’autre.',
                ],
                [
                    'name' => 'Fiole de réserve',
                    'type' => 'Contextuelle (repos long)',
                    'style' => 'alchimiste',
                    'effect' => 'Après chaque repos long, tu as sur toi une fiole commune de ton métier, prête sans l’avoir fabriquée : potion de soin mineure, antidote ou baume. Elle s’évente au repos long suivant.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Légende vivante de l’atelier',
                    'type' => $pick,
                    'time_before_use_again' => '1×/mois',
                    'is_magic' => false,
                    'effect' => 'Une fois par mois, tu sors un chef-d’œuvre : un objet de ton métier, rareté Rare, sans jet. Les allié·e·s qui portent une pièce que tu as travaillée ce mois-ci ont +1 à un jet d’outil ou d’attaque d’arme, une fois par scène.',
                ],
                [
                    'name' => 'Le geste enseigné',
                    'type' => $pick,
                    'style' => 'forgeron',
                    'casting_time' => '1 semaine',
                    'time_before_use_again' => '1×/an',
                    'is_magic' => false,
                    'effect' => 'En une semaine, tu transmets une technique à un personnage consentant. Il gagne un métier d’artisanat au niveau 1, ou un niveau de plus s’il l’a déjà, sans dépasser 5. Une fois par an.',
                ],
                $link('Excavation', 'choix', 'forgeron'),
                $link('Le geste enseigné', 'choix', 'faconneur'),
                [
                    'name' => 'Établi de poche',
                    'type' => $pick,
                    'style' => 'faconneur',
                    'pa' => '1',
                    'duration' => '8 heures',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu déplies un atelier pour huit heures : établi, étau, lumière. Tes tests d’outils n’ont plus le malus de celui qui travaille sans établi. Rien ne reste après. 1 PA depuis la réserve de Wakfu, une fois par jour.',
                ],
                $link('Métamorphose suprême', 'choix', 'faconneur'),
                [
                    'name' => 'Grand œuvre',
                    'ritual_available' => true,
                    'type' => $pick,
                    'style' => 'alchimiste',
                    'casting_time' => '8 heures',
                    'time_before_use_again' => '1×/mois',
                    'is_magic' => true,
                    'effect' => 'Une fois par mois, en huit heures d’alambic, tu achèves une préparation hors du commun. Choisis : une potion Rare de ton métier, sans jet, ou un remède qui retire à une créature tous ses poisons et toutes ses maladies, même magiques.',
                ],
                $link('Métamorphose suprême', 'choix', 'alchimiste'),
                $link('Établi de poche', 'choix', 'alchimiste'),
                $link('Divination'),
                $link('Métamorphose'),
            ],
        ],
    ],
];
