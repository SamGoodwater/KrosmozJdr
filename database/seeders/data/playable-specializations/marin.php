<?php

declare(strict_types=1);

/**
 * Fiche jouable de spécialisation : le Marin·e, fiche au barème 2.4.6.
 *
 * Signature : Lire la houle, imposée au niveau 1 (capacity_pick 2 : Lire la houle + une au choix).
 * Dès le niveau 3, chaque style (matelot, timonier, corsaire, pêcheur·euse) a ses maîtrises, ses capacités et ses
 * aptitudes ; les capacités montent par paliers (`degrees`).
 *
 * Écarts au barème, et ce qu’ils compensent :
 * - Pas d’instrument : la ligne est fermée. Le pot kits / langues / jeux de quart la remplace au même coût (1 pt).
 * - Pas de métier au niveau 1. Un seul métier sur la carrière (pêcheur ou poissonnier), au niveau 6 ou au 12.
 * - Pas de rituel : aucun style n’est magique.
 * - Une seule expertise ouverte, pour tous les styles : Athlétisme.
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
    'name' => 'Marin·e',
    'importPageSlug' => 'import-specialization-marin-e',
    'importPageTitle' => 'Spécialisation Marin·e',
    'sectionSlugPrefix' => 'import-marin-e',
    'shortDescription' => 'Spécialisation tournée vers la mer, les navires, l’équipage et Sufokia.',
    'description' => 'L’Explorateur·rice lit la carte ; toi, tu lis la houle. Sufokia, l’île de Moon, un pont qui penche : tu vis du large, pas du sentier. Pirate, pêcheur·euse, corsaire : tu sais ce qu’un bateau peut encaisser.',
    'identity' => 'En tant que Marin·e, tu as le sel dans les coutures et un nœud plus fiable qu’un serment de Brâkmar. Tes capacités servent à tenir un pont, à nager, à lire le ciel. On te cherche pour traverser, pas pour pister une forêt.',
    'focus' => 'Mer, navires, équipage, météo',
    'characteristics' => 'Agilité (principale). Chance pour lire un équipage et une tempête.',
    'idealFor' => 'Pandawa, Roublard, Enutrof, Steamer ; personnages de Sufokia, pirates, escortes de convois maritimes.',
    'difference' => 'L’Explorateur·rice oriente, piste, désamorce. Le Marin·e manœuvre un navire, lit le ciel, tient un équipage et nage quand ça coule. Tu ne remplaces pas l’Artisan·e pour forger une épée, ni le Courtisan pour un salon.',
    'synergies' => [
        'Pandawa' => 'Rhum, mer, équilibre douteux sur un pont mouillé.',
        'Roublard' => 'Abordage, contrebande, criques sans douane.',
        'Enutrof' => 'Chasse au trésor, cartes mouillées, épaves.',
        'Steamer' => 'Navire comme machine, abordage comme formation.',
    ],
    'progression' => [
        1 => ['6 points de maîtrise', '2 compétences', '1 kit (cordages)', '1 sauvegarde (Agilité)', '1 aptitude', 'Lire la houle + 1 capacité'],
        3 => ['3 points de maîtrise', 'Style', '2ᵉ sauvegarde (style)', '1 capacité'],
        6 => ['2 points de maîtrise', '1 compétence', '1 aptitude', '2 capacités'],
        9 => ['2 points de maîtrise', 'Expertise possible', '1 aptitude', '1 capacité'],
        12 => ['4 points de maîtrise', '1 compétence', '1 capacité'],
        15 => ['2 points de maîtrise', '1 aptitude', '1 capacité'],
        20 => ['4 points : 2 achats parmi expertise, aptitude, capacité'],
    ],
    'styles_at' => 3,
    'styles' => [
        'matelot' => [
            'name' => 'Matelot',
            'blurb' => 'La corde, la manœuvre, les six bras qui tirent ensemble.',
            'save' => 'la Force',
            'ritual' => null,
        ],
        'timonier' => [
            'name' => 'Timonier',
            'blurb' => 'La barre, la passe, le ciel. Tu sais si la mer laisse passer.',
            'save' => 'la Sagesse',
            'ritual' => null,
        ],
        'corsaire' => [
            'name' => 'Corsaire',
            'blurb' => 'L’approche, l’angle mort, le grappin au bon moment.',
            'save' => 'la Chance',
            'ritual' => null,
        ],
        'pecheur-euse' => [
            'name' => 'Pêcheur·euse',
            'blurb' => 'Le filet, le banc, l’heure où l’on sort. Tu restes sur l’eau toute la journée.',
            'save' => 'la Vitalité',
            'ritual' => 12,
        ],
    ],
    'levels' => [
        1 => [
            'offers' => [
                'skills' => [
                    'acrobatics_mastery',
                    'athletics_mastery',
                    'deception_mastery',
                    'perception_mastery',
                    'survival_mastery',
                ],
                'save' => 'save_agility_mastery',
                'style_skills' => [],
                'style_saves' => [],
                'languages_open' => true,
                'tools' => [
                    'longue-vue',
                    'filet',
                    'grappin',
                    'ligne',
                    'boussole',
                    'cartes marines',
                ],
                'granted_tools' => [
                    'cordages',
                ],
                'instruments' => [],
                'games' => [
                    'dés de quart',
                    'cartes',
                ],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [],
                'style_instruments' => [],
                'style_games' => [],
                'style_jobs' => [],
            ],
            'gains' => '6 points de maîtrise · 2 compétences · 1 kit (cordages) · 1 sauvegarde (Agilité) · 1 aptitude · Lire la houle + 1 capacité',
            'flavor' => 'Tu reconnais un gréement pourri, un nœud qui va lâcher, une odeur de tempête. La mer n’est pas un décor : c’est un patron.',
            'masteries' => [
                'Points' => 'Tu as 6 points. Tu les dépenses en kits (jusqu’à trois de plus), en langues (jusqu’à deux) et en jeux de quart (jusqu’à deux), 1 point chacun. Pas de métier ni d’instrument à ce niveau.',
                'Langues' => 'Tu parles le commun, comme tout le monde. Le jargon des ports, tu l’as déjà dans la bouche.',
                'Outils' => 'Le premier kit t’est offert : des cordages. Tu peux en choisir d’autres parmi : une longue-vue, un filet, un grappin, une ligne, une boussole et des cartes marines.',
                'Jeux' => 'Tu peux maîtriser les dés de quart ou les cartes.',
                'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Agilité.',
                'Compétences' => 'Tu en choisis deux parmi : Athlétisme, Acrobaties, Perception, Survie, Supercherie.',
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Pied marin',
                    'type' => 'Passive',
                    'effect' => 'Sur un pont, une jetée, un sol qui bouge, tu ignores le malus d’équilibre du terrain agité. Pas un bonus en donjon stable.',
                ],
                [
                    'name' => 'Cent nœuds',
                    'type' => 'Passive',
                    'effect' => 'Tu fais ou défais n’importe quel nœud en une action. Tu sais d’un coup d’œil si un nœud tient. Tu as l’avantage pour te libérer d’une corde ou d’un filet.',
                ],
                [
                    'name' => 'Rat de quai',
                    'type' => 'Contextuelle (port)',
                    'effect' => 'Dans un port, en une heure, tu sais quels navires partent, où ils vont et qui embauche. Si un bateau va par là, tu trouves une place à bord, payée ou contre du travail.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Lire la houle',
                    'ritual_available' => true,
                    'type' => $guaranteed,
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => '10 minutes d’observation : tu prévois météo côtière, courant, ou si un navire à l’horizon file ou chasse. Pas une divination magique. 1×/scène.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'La journée de mer',
                            'effect' => '10 minutes d’observation : tu prévois météo côtière, courant, ou si un navire à l’horizon file ou chasse, pour toute la journée de mer. Un·e allié·e que tu as prévenu·e n’est pas surpris·e par ce temps-là. Pas une divination magique. 1×/scène.',
                        ],
                    ],
                ],
                [
                    'name' => 'À l’eau',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'Tu nages longtemps : avantage en Athlétisme dans l’eau. En combat, 1 PA depuis la réserve de Wakfu pour retenir un·e allié·e à côté de toi, il ne coule pas ce tour-ci. Hors combat, en une minute, tu récupères un objet à faible profondeur.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Profondeur 9 m',
                            'effect' => 'Tu nages longtemps : avantage en Athlétisme dans l’eau. En combat, 1 PA depuis la réserve de Wakfu pour retenir un·e allié·e à côté de toi, il ne coule pas ce tour-ci. Hors combat, en une minute, tu récupères un objet jusqu’à 9 m de fond.',
                        ],
                    ],
                ],
                $link('Alarme'),
                $link('Lumière'),
                $link('Message'),
            ],
        ],
        3 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'matelot' => [
                        'acrobatics_mastery',
                        'athletics_mastery',
                    ],
                    'timonier' => [
                        'perception_mastery',
                        'survival_mastery',
                    ],
                    'corsaire' => [
                        'acrobatics_mastery',
                        'deception_mastery',
                        'perception_mastery',
                    ],
                    'pecheur-euse' => [
                        'athletics_mastery',
                        'perception_mastery',
                        'survival_mastery',
                    ],
                ],
                'style_saves' => [
                    'matelot' => 'save_strength_mastery',
                    'timonier' => 'save_wisdom_mastery',
                    'corsaire' => 'save_chance_mastery',
                    'pecheur-euse' => 'save_vitality_mastery',
                ],
                'languages_open' => true,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => true,
                'style_tools' => [
                    'matelot' => [
                        'nécessaire de voilier (aiguille',
                        'toile',
                        'fil poissé',
                    ],
                    'timonier' => [
                        'longue-vue',
                    ],
                    'corsaire' => [
                        'grappin',
                    ],
                    'pecheur-euse' => [
                        'filet',
                        'ligne',
                    ],
                ],
                'style_instruments' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_games' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_jobs' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
            ],
            'gains' => '3 points de maîtrise · Style · 2ᵉ sauvegarde (style) · 1 capacité',
            'flavor' => 'Tu nages. Tu lis la houle. L’estomac suit.',
            'unlock_style' => true,
            'masteries' => [
                'Points' => 'Tu as 3 points. Jusqu’à deux compétences (liste du niveau 1 et celle de ton style), 1 point chacune. Le reste en kits, langues ou jeux de quart, 1 point chacun.',
                'Style' => 'Tu choisis Matelot, Timonier, Corsaire ou Pêcheur·euse. C’est le métier du large que tu as appris. Le choix est définitif.',
            ],
            'style_masteries' => [
                'matelot' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Force.',
                    'Compétences' => 'Ta liste ajoute Athlétisme et Acrobaties.',
                    'Outil' => 'Ton style met en avant le nécessaire de voilier (aiguille, toile, fil poissé).',
                ],
                'timonier' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Sagesse.',
                    'Compétences' => 'Ta liste ajoute Survie et Perception.',
                    'Outil' => 'Ton style met en avant la longue-vue.',
                ],
                'corsaire' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Chance.',
                    'Compétences' => 'Ta liste ajoute Supercherie, Perception et Acrobaties.',
                    'Outil' => 'Ton style met en avant le grappin.',
                ],
                'pecheur-euse' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Vitalité.',
                    'Compétences' => 'Ta liste ajoute Survie, Athlétisme et Perception.',
                    'Outil' => 'Ton style met en avant le filet ou la ligne.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Quart selon toi',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Une fois par scène, tu donnes un ordre selon ton métier du large. Matelot : jusqu’à six personnes qui t’entendent ont +1 à leur prochain test pour hisser, tenir ou larguer. Timonier : tu dis si la passe reste ouverte jusqu’au soir. Corsaire : tu désignes l’angle mort d’un navire et l’endroit du grappin, le premier test d’accostage a l’avantage. Pêcheur·euse : tu désignes où poser le filet, le prochain essai n’est pas vide s’il y a du poisson (une fois par jour).',
                ],
                [
                    'name' => 'Écope',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu vides, tu colmates ou tu tiens une voie d’eau le temps d’une scène. Un bateau, une cale, une cave inondée. Une fois par scène. La coque n’est pas réparée.',
                ],
                [
                    'name' => 'Lire le gréement',
                    'type' => $freeSlot,
                    'style' => 'matelot',
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, la main sur le cordage, tu nommes un défaut évident d’un navire, d’un pont de corde ou d’un filet, et si ça tient la journée. Pas l’état de toute la coque. En combat, 1 PA depuis la réserve de Wakfu pour savoir si une corde ou un mât va lâcher ce tour-ci.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Deux défauts, la semaine',
                            'effect' => 'En 10 minutes, la main sur le cordage, tu nommes deux défauts d’un navire, d’un pont de corde ou d’un filet, et s’il tient la semaine. Pas l’état de toute la coque. En combat, 1 PA depuis la réserve de Wakfu pour savoir si une corde ou un mât va lâcher ce tour-ci.',
                        ],
                    ],
                ],
                [
                    'name' => 'Nœud qui tient',
                    'type' => $freeSlot,
                    'style' => 'matelot',
                    'pa' => '2',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, tu attaches, hisses ou répares un gréement simple : un pont de corde, un filet, une sangle. DD 12. En combat, 2 PA depuis la réserve de Wakfu pour sangler une créature consentante ou déjà maîtrisée. La sangle tient la scène.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => '1 minute, sans test',
                            'effect' => 'En 1 minute, tu attaches, hisses ou répares un gréement simple, sans test : un pont de corde, un filet, une sangle. En combat, 2 PA depuis la réserve de Wakfu pour sangler une créature consentante ou déjà maîtrisée. La sangle tient jusqu’à ce qu’on la tranche.',
                        ],
                    ],
                ],
                $link('Bourrasque', 'choix', 'timonier'),
                $link('Augure', 'choix', 'timonier'),
                $link('Silence', 'choix', 'corsaire'),
                $link('Pattes d\'araignée', 'choix', 'corsaire'),
                [
                    'name' => 'Gourde salée',
                    'type' => $freeSlot,
                    'style' => 'pecheur-euse',
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'En une heure de côte ou de pont, tu trouves de l’eau ou du poisson pour le groupe. De quoi tenir un repos. Pas de quoi nourrir une flotte.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Un repas pour six',
                            'effect' => 'En une heure de côte ou de pont, tu trouves de l’eau et du poisson pour le groupe : un vrai repas pour six personnes et de quoi tenir un repos. Pas de quoi nourrir une flotte.',
                        ],
                    ],
                ],
                $link('Communication avec les animaux', 'choix', 'pecheur-euse'),
                $link('Localiser des animaux ou des plantes', 'choix', 'pecheur-euse'),
            ],
        ],
        6 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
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
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [
                        'nasse',
                        'casier',
                    ],
                ],
                'style_instruments' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_games' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_jobs' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 compétence · 1 aptitude · 2 capacités',
            'flavor' => 'Un cri, et six personnes bougent dans le même sens. Ça marche aussi pour un chariot.',
            'masteries' => [
                'Points' => 'Tu as 2 points : le métier de pêcheur ou de poissonnier (2 points), ou deux maîtrises parmi kits, langues et jeux de quart, 1 point chacune. Un seul métier sur la carrière : si tu le prends ici, tu ne le reprends pas au niveau 12.',
            ],
            'style_masteries' => [
                'matelot' => ['Compétence' => 'Tu en choisis une parmi Athlétisme, Acrobaties ou Perception.'],
                'timonier' => [
                    'Compétence' => 'Tu en choisis une parmi Survie, Perception ou Histoire.',
                    'Langue' => 'Ton style met en avant une langue de port.',
                ],
                'corsaire' => ['Compétence' => 'Tu en choisis une parmi Supercherie, Intimidation ou Acrobaties.'],
                'pecheur-euse' => [
                    'Compétence' => 'Tu en choisis une parmi Survie, Athlétisme ou Nature.',
                    'Outil' => 'Ton style met en avant la nasse ou le casier.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Heure des marées',
                    'type' => 'Contextuelle (côte)',
                    'effect' => 'Sur une côte que tu vois, tu sais l’heure de la marée. Tu sais quand un gué, une grotte ou un banc de sable sera noyé ou découvert, à une demi-heure près.',
                ],
                [
                    'name' => 'Bras de manœuvre',
                    'type' => 'Passive',
                    'style' => 'matelot',
                    'effect' => 'Tu grimpes à un mât, une échelle de corde ou un filet à vitesse normale. Quand tu hisses ou tires avec d’autres, tu as l’avantage en Athlétisme.',
                ],
                [
                    'name' => 'Nez au vent',
                    'type' => 'Passive',
                    'style' => 'timonier',
                    'effect' => 'Dehors, tu sais toujours d’où vient le vent et l’heure à peu près. Tu sens un changement de temps une heure avant qu’il arrive.',
                ],
                [
                    'name' => 'Saut d’abordage',
                    'type' => 'Passive',
                    'style' => 'corsaire',
                    'effect' => 'Passer d’un pont à l’autre, sauter jusqu’à 3 m entre deux navires ou grimper une coque ne te coûte pas de mouvement en plus. Une passerelle qui bouge ne te fait pas tomber.',
                ],
                [
                    'name' => 'Estomac de mer',
                    'type' => 'Passive',
                    'style' => 'pecheur-euse',
                    'effect' => 'Tu ignores le mal de mer, le roulis et la fatigue des veilles en mer. En carrosse, si tu veux. En donjon, rien.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Cri de pont',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Une fois par scène, tu donnes un ordre clair à un petit groupe : hisser, abattre, larguer, reculer un chariot, tenir une porte. Jusqu’à six créatures qui t’entendent ont +1 à leur prochain jet lié à cet ordre. 1 PA depuis la réserve de Wakfu.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => '+2',
                            'effect' => 'Une fois par scène, tu donnes un ordre clair à un petit groupe : hisser, abattre, larguer, reculer un chariot, tenir une porte. Jusqu’à six créatures qui t’entendent ont +2 à leur prochain jet lié à cet ordre. 1 PA depuis la réserve de Wakfu.',
                        ],
                    ],
                ],
                $link('Corde enchantée', 'choix', 'matelot'),
                $link('Léger comme une plume', 'choix', 'matelot'),
                [
                    'name' => 'Voix de vigie',
                    'type' => $freeSlot,
                    'style' => 'timonier',
                    'pa' => '1',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Ton cri porte à 300 m sur l’eau, à 60 m en ville. Tes allié·e·s qui l’entendent savent où tu es. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Un mot d’ordre',
                            'effect' => 'Ton cri porte à 300 m sur l’eau, à 60 m en ville. Tes allié·e·s qui l’entendent savent où tu es, et comprennent un mot d’ordre convenu (repli, abordage, cap au nord). Une fois par scène.',
                        ],
                    ],
                ],
                $link('Envoi de message', 'choix', 'timonier'),
                [
                    'name' => 'Sondeur d’épave',
                    'ritual_available' => true,
                    'type' => $freeSlot,
                    'style' => 'corsaire',
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, tu estimes si une épave, une cale ou une crique cache de l’air, une eau mauvaise, du Wakfu pourri ou un trou qui aspire. Pas une détection magique.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Ce qui reste à prendre',
                            'effect' => 'En 10 minutes, tu estimes si une épave, une cale ou une crique cache de l’air, une eau mauvaise, du Wakfu pourri ou un trou qui aspire. Tu sais aussi s’il reste une cargaison à prendre, et à peu près où. Pas une détection magique.',
                        ],
                    ],
                ],
                $link('Vision dans le noir', 'choix', 'corsaire'),
                $link('Purification de la nourriture et de l\'eau', 'choix', 'pecheur-euse'),
                $link('Sondeur d’épave', 'choix', 'pecheur-euse'),
                $link('Respiration aquatique'),
                $link('Marche sur l\'eau'),
            ],
        ],
        9 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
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
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_instruments' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_games' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_jobs' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · expertise possible · 1 aptitude · 1 capacité',
            'flavor' => 'Tu vois la voile avant les autres. Tu prépares l’abordage comme un plan, pas comme une charge.',
            'masteries' => [
                'Points' => 'Tu as 2 points. L’expertise en Athlétisme (2 points), si tu le maîtrises déjà. Sinon une compétence de ta liste et un kit, une langue ou un jeu de quart, ou deux de ces maîtrises. Athlétisme est la seule expertise de la spé.',
            ],
            'style_masteries' => [
                'matelot' => [
                    'Compétence' => 'Une parmi Athlétisme, Acrobaties ou Perception.',
                    'Expertise' => 'Athlétisme, si tu le maîtrises déjà.',
                ],
                'timonier' => [
                    'Compétence' => 'Une parmi Survie, Perception ou Histoire.',
                    'Expertise' => 'Athlétisme, si tu le maîtrises déjà.',
                ],
                'corsaire' => [
                    'Compétence' => 'Une parmi Supercherie, Perception ou Intimidation.',
                    'Expertise' => 'Athlétisme, si tu le maîtrises déjà.',
                ],
                'pecheur-euse' => [
                    'Compétence' => 'Une parmi Survie, Athlétisme ou Nature.',
                    'Expertise' => 'Athlétisme, si tu le maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Calme dans la tempête',
                    'type' => 'Contextuelle (gros temps)',
                    'effect' => 'Le vent, la pluie et la houle ne te donnent pas le désavantage pour viser, écouter ou grimper. Sur l’eau, tu as l’avantage aux jets de sauvegarde contre la peur.',
                ],
                [
                    'name' => 'Poigne de cordier',
                    'type' => 'Passive',
                    'style' => 'matelot',
                    'effect' => 'Tant que tu tiens une corde, un mât ou un bastingage, on ne peut pas te pousser, te renverser ni te jeter par-dessus bord sans magie. Tu as l’avantage pour ne pas lâcher ce que tu tiens.',
                ],
                [
                    'name' => 'Yeux de vigie',
                    'type' => 'Contextuelle (horizon / mer)',
                    'style' => 'timonier',
                    'effect' => 'Tu as l’avantage en Perception pour les voiles, les récifs, les silhouettes sur l’eau. En forêt dense, rien.',
                ],
                [
                    'name' => 'Premier à bord',
                    'type' => 'Contextuelle (abordage)',
                    'style' => 'corsaire',
                    'effect' => 'Au début d’un abordage ou d’un accostage, tu as l’avantage à l’initiative. Ton premier déplacement sur le pont adverse ne provoque pas d’attaque.',
                ],
                [
                    'name' => 'Œil sous la surface',
                    'type' => 'Contextuelle (eau)',
                    'style' => 'pecheur-euse',
                    'effect' => 'Dans une eau claire, tu vois jusqu’à 9 m de fond. Tu as l’avantage en Perception pour repérer un banc, une épave ou une créature immergée.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                $link('Contrôle de l\'eau'),
                [
                    'name' => 'Abordage calculé',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'casting_time' => '10 minutes',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, tu prépares une approche : les angles morts, les grappins, qui tient la barre. Le groupe a l’avantage au premier test de l’abordage, de l’accostage ou de l’intrusion par les toits. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Deux premiers tests',
                            'effect' => 'En 10 minutes, tu prépares une approche : les angles morts, les grappins, qui tient la barre. Le groupe a l’avantage aux deux premiers tests de l’abordage, de l’accostage ou de l’intrusion par les toits. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Serviteur invisible', 'choix', 'matelot'),
                $link('Grappin de fortune', 'choix', 'matelot'),
                [
                    'name' => 'Cap dans la brume',
                    'type' => $freeSlot,
                    'style' => 'timonier',
                    'pa' => '3',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Pendant une scène de brume, de nuit ou de houle, le navire que tu barres ne perd pas sa direction. Tu sais où est le cap, même sans étoile. Une fois par jour.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Le dernier port',
                            'effect' => 'Pendant une scène de brume, de nuit ou de houle, le navire que tu barres ne perd pas sa direction. Tu sais où est le cap, même sans étoile, et dans quelle direction est le dernier port où tu as accosté. Une fois par jour.',
                        ],
                    ],
                ],
                $link('Divination', 'choix', 'timonier'),
                [
                    'name' => 'Grappin de fortune',
                    'type' => $freeSlot,
                    'style' => 'corsaire',
                    'pa' => '2',
                    'po' => '9 m',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu lances un grappin à 9 m. Il accroche un rebord, un navire ou une créature de grande taille. Contre une créature, test d’Athlétisme opposé au sien. 2 PA depuis la réserve de Wakfu, une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => '18 m, tu te hisses',
                            'po' => '18 m',
                            'effect' => 'Tu lances un grappin à 18 m. Il accroche un rebord, un navire ou une créature de grande taille. Tu peux te hisser jusqu’au point accroché dans le même tour. Contre une créature, test d’Athlétisme opposé au sien. 2 PA depuis la réserve de Wakfu, une fois par scène.',
                        ],
                    ],
                ],
                $link('Apparence trompeuse', 'choix', 'corsaire'),
                [
                    'name' => 'Filet lancé',
                    'type' => $freeSlot,
                    'style' => 'pecheur-euse',
                    'pa' => '2',
                    'po' => '5 m',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu prends une créature dans un filet, à 5 m : elle est entravée jusqu’à ce qu’elle réussisse un test d’Athlétisme, DD 18. Hors combat, tu ramènes un colis à la surface. 2 PA depuis la réserve de Wakfu, une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Deux créatures',
                            'effect' => 'Tu prends jusqu’à deux créatures proches l’une de l’autre dans un filet, à 5 m : elles sont entravées jusqu’à ce qu’elles réussissent un test d’Athlétisme, DD 18. Hors combat, tu ramènes un colis à la surface. 2 PA depuis la réserve de Wakfu, une fois par scène.',
                        ],
                    ],
                ],
                $link('Localiser une créature', 'choix', 'pecheur-euse'),
                $link('Liberté de mouvement'),
            ],
        ],
        12 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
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
                    'matelot' => [
                        'outils de charpentier de marine',
                    ],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [
                        'ustensiles de cuisine',
                        'pour la criée',
                        'bord',
                    ],
                ],
                'style_instruments' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_games' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [
                        'dés de quart',
                        'cartes',
                    ],
                    'pecheur-euse' => [],
                ],
                'style_jobs' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
            ],
            'gains' => '4 points de maîtrise · 1 compétence · 1 capacité',
            'flavor' => 'La tempête n’est plus une fin. C’est une manœuvre. Le bateau encaisse.',
            'masteries' => [
                'Points' => 'Tu as 4 points. L’expertise en Athlétisme (2 points) si elle n’est pas prise, le métier de pêcheur ou de poissonnier (2 points) si tu ne l’as pas pris au niveau 6, et des kits, des langues ou des jeux de quart pour le reste, 1 point chacun (quatre au plus).',
            ],
            'style_masteries' => [
                'matelot' => [
                    'Compétence' => 'Tu en choisis une parmi Athlétisme, Acrobaties ou Intimidation.',
                    'Outil' => 'Ton style met en avant les outils de charpentier de marine.',
                ],
                'timonier' => [
                    'Compétence' => 'Tu en choisis une parmi Survie, Perception ou Histoire.',
                    'Langue' => 'Ton style met en avant une langue de plus, pour les ports lointains.',
                ],
                'corsaire' => [
                    'Compétence' => 'Tu en choisis une parmi Supercherie, Intimidation ou Perception.',
                    'Jeu' => 'Ton style met en avant les dés de quart ou les cartes.',
                ],
                'pecheur-euse' => [
                    'Compétence' => 'Tu en choisis une parmi Survie, Nature ou Médecine.',
                    'Outil' => 'Ton style met en avant les ustensiles de cuisine, pour la criée et le bord.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Tenir la barre',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'time_before_use_again' => '1×/traversée',
                    'is_magic' => false,
                    'effect' => 'Pendant une tempête ou une poursuite, tu changes un échec collectif en ceci : on encaisse, on ne chavire pas. Une fois par traversée. Le MJ pose le prix : de la casse sur le navire, un retard.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Deux fois',
                            'time_before_use_again' => '2×/traversée',
                            'effect' => 'Pendant une tempête ou une poursuite, tu changes un échec collectif en ceci : on encaisse, on ne chavire pas. Deux fois par traversée. Le MJ pose le prix : de la casse sur le navire, un retard.',
                        ],
                    ],
                ],
                [
                    'name' => 'Cale sèche improvisée',
                    'type' => $freeSlot,
                    'style' => 'matelot',
                    'pa' => '3',
                    'casting_time' => '8 heures',
                    'is_magic' => false,
                    'effect' => 'En 8 heures, avec des ressources, tu répares un navire ou un gros engin : une roue, un gouvernail, une pompe. Le bateau, pas l’épée.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => '4 heures',
                            'casting_time' => '4 heures',
                            'effect' => 'En 4 heures, avec des ressources, tu répares un navire ou un gros engin : une roue, un gouvernail, une pompe, un mât brisé. Le bateau, pas l’épée.',
                        ],
                    ],
                ],
                [
                    'name' => 'Quille qui tient',
                    'type' => $freeSlot,
                    'style' => 'matelot',
                    'pa' => '3',
                    'casting_time' => '10 minutes',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, tu improvises une réparation de coque, de rames ou de cordage. Elle tient jusqu’au prochain port. Ensuite elle lâche.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'En pleine tempête',
                            'effect' => 'En 10 minutes, tu improvises une réparation de coque, de rames, de voile ou de cordage, même en pleine tempête. Elle tient jusqu’au prochain port. Ensuite elle lâche.',
                        ],
                    ],
                ],
                $link('Lien télépathique', 'choix', 'timonier'),
                $link('Clairvoyance', 'choix', 'timonier'),
                $link('Terrain hallucinatoire', 'choix', 'corsaire'),
                $link('Non-détection', 'choix', 'corsaire'),
                $link('Création de nourriture et d\'eau', 'choix', 'pecheur-euse'),
                $link('Quille qui tient', 'choix', 'pecheur-euse'),
                $link('Petite hutte'),
            ],
        ],
        15 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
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
                    'matelot' => [],
                    'timonier' => [
                        'instruments de cartographe',
                    ],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_instruments' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_games' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_jobs' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 aptitude · 1 capacité',
            'flavor' => 'Tu connais une passe que les cartes n’ont pas. Tu prends la barre d’un équipage qui n’est pas le tien.',
            'masteries' => [
                'Points' => 'Tu as 2 points. L’expertise en Athlétisme (2 points) si elle n’est pas prise, ou une compétence de ta liste et un kit, une langue ou un jeu de quart, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'matelot' => [
                    'Compétence' => 'Une parmi Athlétisme, Acrobaties, Perception ou Intimidation.',
                    'Expertise' => 'Athlétisme, si tu le maîtrises et ne l’as pas encore en expertise.',
                ],
                'timonier' => [
                    'Compétence' => 'Une parmi Survie, Perception ou Histoire.',
                    'Outil' => 'Ton style met en avant les instruments de cartographe.',
                ],
                'corsaire' => [
                    'Compétence' => 'Une parmi Supercherie, Intimidation ou Persuasion.',
                    'Langue' => 'Ton style met en avant une langue, pour les équipages étrangers.',
                ],
                'pecheur-euse' => [
                    'Compétence' => 'Une parmi Survie, Athlétisme, Nature ou Médecine.',
                    'Expertise' => 'Athlétisme, si tu le maîtrises et ne l’as pas encore en expertise.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Veille de quart',
                    'type' => 'Contextuelle (nuit / brume)',
                    'effect' => 'Pendant ton quart, la nuit ou dans la brume, ni toi ni le groupe n’êtes surpris par ce qui monte de l’eau. Tu as l’avantage en Perception pour entendre une rame, une coque ou une nage.',
                ],
                [
                    'name' => 'Ancre vivante',
                    'type' => 'Réactive (un·e allié·e tombe)',
                    'style' => 'matelot',
                    'reuse' => '1×/scène',
                    'range' => '3 m',
                    'effect' => 'Une fois par scène, quand un·e allié·e à 3 m de toi glisse, tombe ou passe par-dessus bord, tu le rattrapes sans action. Il reste accroché à toi ou au bastingage.',
                ],
                [
                    'name' => 'Mémoire des passes',
                    'type' => 'Passive',
                    'style' => 'timonier',
                    'effect' => 'Une côte, un chenal ou un port que tu as traversé une fois, tu le retrouves sans carte, même de nuit. Tu as l’avantage en Survie pour naviguer sur une eau déjà vue.',
                ],
                [
                    'name' => 'Langue des quais',
                    'type' => 'Contextuelle (ports)',
                    'style' => 'corsaire',
                    'effect' => 'Marins, contrebandiers et pêcheurs te parlent comme à un pair. Tu as l’avantage aux tests sociaux dans un port. Pas dans un salon.',
                ],
                [
                    'name' => 'Souffle long',
                    'type' => 'Passive',
                    'style' => 'pecheur-euse',
                    'effect' => 'Tu retiens ton souffle 10 minutes. Nager ne te ralentit pas, et le froid de l’eau ne te fatigue pas.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Route secrète',
                    'type' => $freeSlot,
                    'pa' => '4',
                    'time_before_use_again' => '1×/arc',
                    'is_magic' => false,
                    'effect' => 'Tu connais une passe, un brouillard ou un horaire de douane qui raccourcit une traversée, ou qui la cache. Une fois par arc. Le MJ pose le prix : du temps, un bakchich, un risque.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Pour un autre navire',
                            'effect' => 'Tu connais une passe, un brouillard ou un horaire de douane qui raccourcit une traversée, ou qui la cache. Tu peux la confier à un autre navire, qui la suit sans toi. Une fois par arc. Le MJ pose le prix : du temps, un bakchich, un risque.',
                        ],
                    ],
                ],
                [
                    'name' => 'Capitaine d’occasion',
                    'type' => $freeSlot,
                    'pa' => '4',
                    'is_magic' => false,
                    'effect' => 'Tu prends le commandement d’un équipage le temps d’une traversée. Le MJ joue l’équipage. Toi, tu as les leviers : moral, mutinerie, manœuvre. Tu as l’avantage aux tests de Chance pour les faire tenir.',
                ],
                [
                    'name' => 'Moussaillon d’un jour',
                    'type' => $freeSlot,
                    'style' => 'matelot',
                    'pa' => '4',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Tu donnes un ordre de pont à jusqu’à six personnes. Elles ont l’avantage à leur prochain test d’Athlétisme ou d’Acrobaties lié au navire, pendant la scène. Une fois par jour. Si Cri de pont a déjà servi dans la scène, cet avantage le remplace.',
                ],
                $link('Lueur d\'espoir', 'choix', 'matelot'),
                $link('Trouver un chemin', 'choix', 'timonier'),
                $link('Vision suprême', 'choix', 'timonier'),
                [
                    'name' => 'Crique sans nom',
                    'type' => $freeSlot,
                    'style' => 'corsaire',
                    'pa' => '4',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Une fois par jour, sur une côte que tu longes, tu connais un quai, une crique ou une plage où accoster sans être annoncé·e. Le MJ dit qui d’autre la connaît.',
                ],
                $link('Suggestion de groupe', 'choix', 'corsaire'),
                $link('Communion avec la nature', 'choix', 'pecheur-euse'),
                [
                    'name' => 'Appel du banc',
                    'type' => $freeSlot,
                    'style' => 'pecheur-euse',
                    'pa' => '3',
                    'duration' => '1 scène',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu appelles un banc de poissons ou une grosse bête marine non hostile à moins de 300 m. Elle vient pour une scène : elle pousse une barque, guide vers une passe ou fait diversion. Elle ne se bat pas pour toi. 3 PA depuis la réserve de Wakfu, une fois par jour.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Elle te défend',
                            'effect' => 'Tu appelles un banc de poissons ou une grosse bête marine non hostile à moins de 300 m. Elle vient pour une scène : elle pousse une barque, guide vers une passe, fait diversion, ou se met entre toi et une menace dans l’eau. 3 PA depuis la réserve de Wakfu, une fois par jour.',
                        ],
                    ],
                ],
            ],
        ],
        20 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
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
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_instruments' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_games' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
                'style_jobs' => [
                    'matelot' => [],
                    'timonier' => [],
                    'corsaire' => [],
                    'pecheur-euse' => [],
                ],
            ],
            'gains' => '4 points : 2 achats parmi expertise, aptitude, capacité',
            'flavor' => 'Deux gestes de toujours, sans y penser. Le reste, la mer s’en souvient.',
            'masteries' => [
                'Points' => 'Tu as 4 points et tu achètes deux des trois, 2 points chacun : l’expertise en Athlétisme (si elle n’est pas prise), une aptitude, une capacité.',
            ],
            'style_masteries' => [
                'matelot' => ['Expertise' => 'Athlétisme, déjà maîtrisé, pas encore en expertise.'],
                'timonier' => ['Expertise' => 'Athlétisme, déjà maîtrisé, pas encore en expertise.'],
                'corsaire' => ['Expertise' => 'Athlétisme, déjà maîtrisé, pas encore en expertise.'],
                'pecheur-euse' => ['Expertise' => 'Athlétisme, déjà maîtrisé, pas encore en expertise.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Le port se souvient',
                    'type' => 'Contextuelle (port)',
                    'effect' => 'Une fois par jour, dans un port, un quai ou une marée qui te connaît, quelqu’un te répond sans test : une main et une corde, le chenal et la marée, un quai discret, une barque qui sort à l’aube. Pas une patrouille. Pas une audience.',
                ],
                [
                    'name' => 'Maître d’équipage',
                    'type' => 'Passive',
                    'style' => 'matelot',
                    'effect' => 'Quand tu aides un test d’Athlétisme lié à un navire, une corde ou une charge, jusqu’à six personnes qui travaillent avec toi ont l’avantage, pas une seule.',
                ],
                [
                    'name' => 'Sens du large',
                    'type' => 'Passive',
                    'style' => 'timonier',
                    'effect' => 'Sur une mer que tu as déjà traversée, tu sais où tu es à une demi-journée près, sans étoile ni carte. Une tempête naturelle ne te surprend jamais : tu la sens un jour avant.',
                ],
                [
                    'name' => 'Pavillon connu',
                    'type' => 'Contextuelle (équipage adverse)',
                    'style' => 'corsaire',
                    'effect' => 'Un équipage qui sait qui tu es hésite. Tu as l’avantage au premier test d’Intimidation ou de Supercherie de la scène contre lui. Un navire marchand préfère parlementer avant l’abordage.',
                ],
                [
                    'name' => 'Sens du banc',
                    'type' => 'Passive',
                    'style' => 'pecheur-euse',
                    'effect' => 'Sur l’eau, tu sais à 300 m où passe un banc, une grosse bête ou un remous qui n’est pas naturel. Une créature immergée ne te surprend jamais.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Légende des quais',
                    'type' => $freeSlot,
                    'pa' => '6',
                    'is_magic' => false,
                    'effect' => 'Un port, une flotte ou un vieux capitaine te doit une traversée qui ne devrait pas se faire : un blocus, une tempête, une île qu’on ne nomme pas. Une fois, avec le MJ. Tu ne commandes pas le ciel.',
                ],
                [
                    'name' => 'Chaloupe de poche',
                    'type' => $freeSlot,
                    'pa' => '6',
                    'duration' => '8 heures',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu déplies une embarcation pour six, pour huit heures, sur une eau calme. Elle n’affronte pas la tempête. Rien de ce qu’elle contient ne reste quand elle se replie. Une fois par jour.',
                ],
                [
                    'name' => 'Tous sur le pont',
                    'type' => $freeSlot,
                    'style' => 'matelot',
                    'pa' => '4',
                    'duration' => '1 minute',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Pendant une minute, jusqu’à six allié·e·s qui t’entendent ont l’avantage en Athlétisme et en Acrobaties. Sur un navire, on ne peut pas les jeter à terre ni par-dessus bord. 4 PA depuis la réserve de Wakfu, une fois par jour.',
                ],
                $link('Guérison de groupe', 'choix', 'matelot'),
                $link('Contrôle du climat', 'choix', 'timonier'),
                $link('Téléportation', 'choix', 'timonier'),
                $link('Image projetée', 'choix', 'corsaire'),
                $link('Arrêt du temps', 'choix', 'corsaire'),
                $link('Changement de forme', 'choix', 'pecheur-euse'),
                $link('Festin des héros', 'choix', 'pecheur-euse'),
            ],
        ],
    ],
];
