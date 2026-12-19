<?php

declare(strict_types=1);

/**
 * Fiche jouable de spécialisation : le Courtisan·e, fiche au barème 2.4.6.
 *
 * Signature : Le bon titre, imposée au niveau 1 (capacity_pick 2 : Le bon titre + une au choix).
 * Dès le niveau 3, chaque style (secrétaire, émissaire, favori·te, espion·ne) a ses maîtrises,
 * ses capacités et ses aptitudes ; les capacités montent par paliers (`degrees`).
 *
 * Écarts au barème, et ce qu'ils compensent :
 * - Pas de métier ni d'instrument : la cour n'est pas un établi. Le pot langues / jeux de cour / kits les remplace
 *   au même coût (1 pt), et la marge de trois kits du niveau 1 est ouverte en entier.
 * - Pas de rituel : aucun style n'est magique.
 * - Expertise : Persuasion seule aux niveaux 9 et 12, puis une compétence nommée par le style aux niveaux 15 et 20.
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
    'name' => 'Courtisan·e',
    'importPageSlug' => 'import-specialization-courtisan-e',
    'importPageTitle' => 'Spécialisation Courtisan·e',
    'sectionSlugPrefix' => 'import-courtisan-e',
    'shortDescription' => 'Spécialisation tournée vers les cours, l’étiquette et l’intrigue politique.',
    'description' => 'Le Négociant·e tient le comptoir ; toi, le salon. Bonta, Brâkmar, un couloir trop silencieux : tu vis de l’étiquette et des non-dits. Noble fauché·e, secrétaire, espion·ne en habit clair : le palais est ton donjon.',
    'identity' => 'En tant que Courtisan·e, tu sais qui saluer en premier, qui ne jamais contredire en public, et quelle rumeur faire circuler pour qu’elle arrive « toute seule ». Tes capacités servent à entrer, à lire, à faire perdre la face. On te cherche pour l’invitation, pas pour le crochetage.',
    'focus' => 'Cours, étiquette, intrigue, réputation',
    'characteristics' => 'Chance (principale). Intelligence pour retenir qui doit quoi à qui.',
    'idealFor' => 'Eniripsa, Sram, Féca, Ecaflip, Zobal ; personnages alignés Bonta ou Brâkmar, espions mondains.',
    'difference' => 'Le Négociant·e vend et achète. L’Artiste monte sur scène. Le Voleur·euse s’infiltre par les toits. Le Courtisan·e s’infiltre par l’invitation, tue par le protocole, et perd tout si on le·la démasque en public.',
    'synergies' => [
        'Sram' => 'Le poignard sous la cape, mais la cape est brodée.',
        'Eniripsa' => 'Soin, image, parole qui porte à la cour.',
        'Féca' => 'Garde du corps officiel, bouclier diplomatique.',
        'Ecaflip' => 'Paris sociaux, réputation qui bascule en une phrase.',
    ],
    'progression' => [
        1 => ['6 points de maîtrise', '2 compétences', '1 kit (carnet de protocole)', '1 sauvegarde (Chance)', '1 aptitude', 'Le bon titre + 1 capacité'],
        3 => ['3 points de maîtrise', 'Style', '2ᵉ sauvegarde (style)', '1 capacité'],
        6 => ['2 points de maîtrise', '1 compétence', '1 aptitude', '2 capacités'],
        9 => ['2 points de maîtrise', 'Expertise possible', '1 aptitude', '1 capacité'],
        12 => ['4 points de maîtrise', '1 compétence', '1 capacité'],
        15 => ['2 points de maîtrise', '1 aptitude', '1 capacité'],
        20 => ['4 points : 2 achats parmi expertise, aptitude, capacité'],
    ],
    'styles_at' => 3,
    'styles' => [
        'secretaire' => [
            'name' => 'Secrétaire',
            'blurb' => 'Le protocole est écrit. Tu sais l’ordre des salutations, et qui ne jamais contredire en public.',
            'save' => 'l’Intelligence',
            'ritual' => null,
        ],
        'emissaire' => [
            'name' => 'Émissaire',
            'blurb' => 'Tu parles pour quelqu’un. Refuser de t’entendre est déjà une offense.',
            'save' => 'la Force',
            'ritual' => null,
        ],
        'favori-te' => [
            'name' => 'Favori·te',
            'blurb' => 'Tu te tiens auprès du pouvoir. Tu vois qui ment avant la fin de la phrase.',
            'save' => 'la Sagesse',
            'ritual' => null,
        ],
        'espion-ne' => [
            'name' => 'Espion·ne',
            'blurb' => 'L’habit est clair, l’oreille est derrière le rideau. Tu es déjà dans le couloir d’à côté.',
            'save' => 'l’Agilité',
            'ritual' => null,
        ],
    ],
    'levels' => [
        1 => [
            'offers' => [
                'skills' => [
                    'deception_mastery',
                    'history_mastery',
                    'insight_mastery',
                    'persuasion_mastery',
                ],
                'save' => 'save_chance_mastery',
                'style_skills' => [],
                'style_saves' => [],
                'languages_open' => true,
                'tools' => [
                    'trousse de toilette',
                    'sceaux',
                    'nécessaire à correspondance',
                ],
                'granted_tools' => [
                    'carnet de protocole',
                ],
                'instruments' => [],
                'games' => [
                    'échecs',
                    'cartes de cour',
                    'jeu de mise',
                ],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [],
                'style_instruments' => [],
                'style_games' => [],
                'style_jobs' => [],
            ],
            'gains' => '6 points de maîtrise · 2 compétences · 1 kit (carnet de protocole) · 1 sauvegarde (Chance) · 1 aptitude · Le bon titre + 1 capacité',
            'flavor' => 'Tu as appris à sourire sans montrer les dents. Un salon, c’est un champ de bataille où l’on ne sort pas l’épée — pas tout de suite.',
            'masteries' => [
                'Points' => 'Tu as 6 points. Tu les dépenses en langues de cour (jusqu’à deux), en jeux de cour (jusqu’à deux) et en kits (jusqu’à trois de plus), 1 point chacun. Pas de métier ni d’instrument : la cour n’est pas un établi.',
                'Langues' => 'Tu parles le commun, comme tout le monde. Tu peux apprendre une ou deux langues de cour ou de capitale (section 4.1.4).',
                'Outils' => 'Le premier kit t’est offert : un carnet de protocole. Tu peux en choisir d’autres parmi : une trousse de toilette, des sceaux, un nécessaire à correspondance.',
                'Jeux' => 'Tu peux maîtriser un ou deux jeux de cour parmi : les échecs, les cartes de cour, un jeu de mise.',
                'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Chance.',
                'Compétences' => 'Tu en choisis deux parmi : Persuasion, Perspicacité, Supercherie, Histoire.',
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Sourire de façade',
                    'type' => 'Passive',
                    'effect' => 'Quand tu feins la politesse (un compliment, une excuse, un intérêt poli), ton visage ne trahit rien. Qui veut lire ce que tu penses vraiment fait son test de Perspicacité avec le désavantage. Un mensonge sur un fait, non.',
                ],
                [
                    'name' => 'Oreille aux rumeurs',
                    'type' => 'Contextuelle (ville)',
                    'effect' => 'Une heure dans un salon, une antichambre ou une taverne de standing, et tu sais la rumeur du jour : qui est en faveur, qui est tombé, quelle fête se prépare. Ce que les gens de rang savent déjà, pas un secret.',
                ],
                [
                    'name' => 'Mémoire des visages',
                    'type' => 'Passive',
                    'effect' => 'Tu retiens le nom, le titre et le visage de chaque personne qu’on te présente. Tu la reconnais plus tard sans test, même habillée autrement. Un vrai déguisement demande encore Perspicacité, DD 12.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Le bon titre',
                    'type' => $guaranteed,
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'Tu formules une adresse, un salut, une excuse de protocole. Tu as l’avantage pour entrer dans un lieu « sur invitation ». Un cas simple se passe de jet : un garde qui s’ennuie, une liste mal tenue. Ce n’est pas un laissez-passer de caserne. À partir du niveau 3, ton style change l’adresse : secrétaire, tu sais qui saluer en premier, et un salon sur liste compte comme un cas simple ; émissaire, refuser ton adresse est une offense, on te laisse entrer pour éviter l’histoire ; favori·te, tu nommes la personne auprès de qui tu te tiens, et la porte reconnaît le nom ; espion·ne, tu es l’invité·e de quelqu’un qui pourrait être là, dans une salle où personne n’a la liste entière.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Avec un allié',
                            'effect' => 'Tu formules une adresse, un salut, une excuse de protocole. Toi et un·e allié·e avez l’avantage pour entrer dans un lieu « sur invitation ». Un cas simple se passe de jet : un garde qui s’ennuie, une liste mal tenue. Ce n’est pas un laissez-passer de caserne. Ton style change l’adresse : secrétaire, tu sais qui saluer en premier, et un salon sur liste compte comme un cas simple ; émissaire, refuser ton adresse est une offense, on te laisse entrer pour éviter l’histoire ; favori·te, tu nommes la personne auprès de qui tu te tiens, et la porte reconnaît le nom ; espion·ne, tu es l’invité·e de quelqu’un qui pourrait être là, dans une salle où personne n’a la liste entière.',
                        ],
                        [
                            'required_level' => 15,
                            'note' => 'Sans test, une fois par jour',
                            'effect' => 'Tu formules une adresse, un salut, une excuse de protocole. Toi et un·e allié·e avez l’avantage pour entrer dans un lieu « sur invitation ». Un cas simple se passe de jet : un garde qui s’ennuie, une liste mal tenue. Une fois par jour, un salon qui aurait pu t’inviter te laisse entrer sans test. Une grille de milice, non. Ton style change l’adresse : secrétaire, tu sais qui saluer en premier, et un salon sur liste compte comme un cas simple ; émissaire, refuser ton adresse est une offense, on te laisse entrer pour éviter l’histoire ; favori·te, tu nommes la personne auprès de qui tu te tiens, et la porte reconnaît le nom ; espion·ne, tu es l’invité·e de quelqu’un qui pourrait être là, dans une salle où personne n’a la liste entière.',
                        ],
                    ],
                ],
                $link('Ami·e·s'),
                $link('Déguisement'),
                $link('Message'),
                [
                    'name' => 'Présentation soignée',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, tu habilles, tu coiffes, tu corriges une étiquette. Un·e allié·e a l’avantage à son prochain test social officiel. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Tout le groupe',
                            'effect' => 'En 10 minutes, tu habilles, tu coiffes, tu corriges les étiquettes du groupe. Jusqu’à quatre allié·e·s ont l’avantage à leur prochain test social officiel. Une fois par scène.',
                        ],
                    ],
                ],
            ],
        ],
        3 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'secretaire' => [
                        'history_mastery',
                        'insight_mastery',
                        'persuasion_mastery',
                    ],
                    'emissaire' => [
                        'history_mastery',
                        'intimidation_mastery',
                        'persuasion_mastery',
                    ],
                    'favori-te' => [
                        'deception_mastery',
                        'insight_mastery',
                        'persuasion_mastery',
                    ],
                    'espion-ne' => [
                        'deception_mastery',
                        'insight_mastery',
                        'stealth_mastery',
                    ],
                ],
                'style_saves' => [
                    'secretaire' => 'save_intelligence_mastery',
                    'emissaire' => 'save_strength_mastery',
                    'favori-te' => 'save_wisdom_mastery',
                    'espion-ne' => 'save_agility_mastery',
                ],
                'languages_open' => true,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [
                    'secretaire' => [
                        'nécessaire à correspondance',
                        'sceaux',
                    ],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [
                        'trousse de toilette',
                        'pour changer de tenue vite',
                    ],
                ],
                'style_instruments' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_games' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [
                        'jeu de cour (échecs',
                        'cartes de cour',
                        'jeu de mise',
                    ],
                    'espion-ne' => [],
                ],
                'style_jobs' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
            ],
            'gains' => '3 points de maîtrise · Style · 2ᵉ sauvegarde (style) · 1 capacité',
            'flavor' => 'Une rumeur part. Une invitation de rechange te sort d’un huis clos.',
            'unlock_style' => true,
            'masteries' => [
                'Points' => 'Tu as 3 points. Jusqu’à deux compétences (liste du niveau 1 et celle de ton style), 1 point chacune. Le reste en langues de cour, jeux de cour ou kits, 1 point chacun.',
                'Style' => 'Tu choisis Secrétaire, Émissaire, Favori·te ou Espion·ne. C’est le rôle que tu tiens dans un salon. Le choix est définitif.',
            ],
            'style_masteries' => [
                'secretaire' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Intelligence.',
                    'Compétences' => 'Ta liste ajoute Histoire, Persuasion et Perspicacité.',
                    'Outil' => 'Ton style met en avant le nécessaire à correspondance et les sceaux.',
                ],
                'emissaire' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Force.',
                    'Compétences' => 'Ta liste ajoute Intimidation, Persuasion et Histoire.',
                    'Langue' => 'Ton style met en avant une langue de cour ou de capitale.',
                ],
                'favori-te' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Sagesse.',
                    'Compétences' => 'Ta liste ajoute Persuasion, Perspicacité et Supercherie.',
                    'Jeu' => 'Ton style met en avant un jeu de cour (échecs, cartes de cour, jeu de mise).',
                ],
                'espion-ne' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Agilité.',
                    'Compétences' => 'Ta liste ajoute Supercherie, Discrétion et Perspicacité.',
                    'Outil' => 'Ton style met en avant la trousse de toilette, pour changer de tenue vite.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Rumeur légère',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Tu plantes une information anodine. Elle circule d’ici le soir. Pas une calomnie de fin de campagne. Le MJ décide qui l’entend. Une fois par jour. Selon ton style : secrétaire, elle voyage comme une anecdote en règle ; émissaire, comme un avertissement ; favori·te, comme une nouvelle du cercle proche ; espion·ne, elle part sans auteur.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Deux quartiers',
                            'effect' => 'Tu plantes une information anodine. Elle circule d’ici le soir dans deux quartiers ou deux salons que tu choisis. Pas une calomnie de fin de campagne. Le MJ décide qui l’entend. Une fois par jour. Selon ton style : secrétaire, elle voyage comme une anecdote en règle ; émissaire, comme un avertissement ; favori·te, comme une nouvelle du cercle proche ; espion·ne, elle part sans auteur.',
                        ],
                        [
                            'required_level' => 15,
                            'note' => 'Toute la ville',
                            'effect' => 'Tu plantes une information anodine. Elle fait le tour de la ville d’ici le lendemain, ou de deux salons que tu choisis d’ici le soir. Pas une calomnie de fin de campagne. Le MJ décide qui l’entend. Une fois par jour. Selon ton style : secrétaire, elle voyage comme une anecdote en règle ; émissaire, comme un avertissement ; favori·te, comme une nouvelle du cercle proche ; espion·ne, elle part sans auteur.',
                        ],
                    ],
                ],
                [
                    'name' => 'Carte de visite',
                    'type' => $freeSlot,
                    'style' => 'secretaire',
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'Tu laisses un nom, un sceau, une phrase. Le destinataire te doit une réponse polie dans la journée, ou il perd la face auprès de ceux qui ont vu le geste. Ce n’est pas un serment.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Réponse écrite',
                            'effect' => 'Tu laisses un nom, un sceau, une phrase. Le destinataire te doit une réponse polie et écrite dans la journée, ou il perd la face auprès de ceux qui ont vu le geste. La réponse dit au moins s’il te recevra, et quand. Ce n’est pas un serment.',
                        ],
                    ],
                ],
                $link('Bouche magique', 'choix', 'secretaire'),
                [
                    'name' => 'Salut qui range',
                    'type' => $freeSlot,
                    'style' => 'emissaire',
                    'pa' => '1',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu places quelqu’un : il s’assoit, s’écarte ou se tait le temps d’une phrase. Tu as l’avantage à ton prochain test social dans la pièce. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Deux personnes',
                            'effect' => 'Tu places une ou deux personnes : elles s’assoient, s’écartent ou se taisent le temps d’une phrase. Tu as l’avantage à ton prochain test social dans la pièce. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Injonction', 'choix', 'emissaire'),
                $link('Charme personne', 'choix', 'emissaire'),
                [
                    'name' => 'Lire le salon',
                    'type' => $freeSlot,
                    'style' => 'favori-te',
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'En une minute, tu repères une chose : qui s’ennuie, qui ment par politesse, ou qui a le vrai pouvoir. Test de Perspicacité, DD 12. DD 15 si la salle cache ce pouvoir. Un fait, pas un dossier.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Deux faits',
                            'effect' => 'En une minute, tu repères deux choses : qui s’ennuie, qui ment par politesse, qui a le vrai pouvoir, ou qui veut partir. Test de Perspicacité, DD 15. DD 18 si la salle cache ce pouvoir. Des faits, pas un dossier.',
                        ],
                    ],
                ],
                $link('Lire le salon', 'choix', 'espion-ne'),
                $link('Apaisement des émotions', 'choix', 'favori-te'),
                $link('Détection des pensées', 'choix', 'espion-ne'),
                $link('Illusion mineure', 'choix', 'espion-ne'),
                [
                    'name' => 'Invitation de rechange',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'Tu improvises une raison d’être là : cousin, secrétaire, invité·e d’un autre. Une fois par lieu et par jour. L’échec est une humiliation, pas une blessure. On te perce avec Perspicacité ou Investigation, DD 12. DD 15 si l’on se méfiait déjà.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Avec un allié',
                            'effect' => 'Tu improvises une raison d’être là, pour toi et un·e allié·e : cousin, secrétaire, invité·e d’un autre. Une fois par lieu et par jour. L’échec est une humiliation, pas une blessure. On te perce avec Perspicacité ou Investigation, DD 15. DD 18 si l’on se méfiait déjà.',
                        ],
                    ],
                ],
                $link('Compréhension des langues'),
            ],
        ],
        6 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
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
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [
                        'trousse de toilette',
                    ],
                    'espion-ne' => [
                        'kit de déguisement',
                    ],
                ],
                'style_instruments' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_games' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_jobs' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 compétence · 1 aptitude · 2 capacités',
            'flavor' => 'Tu forces un échange en public. L’autre doit répondre, ou perdre la face.',
            'masteries' => [
                'Points' => 'Tu as 2 points : deux maîtrises parmi langues de cour, jeux de cour et kits, 1 point chacune. Pas de métier.',
            ],
            'style_masteries' => [
                'secretaire' => [
                    'Compétence' => 'Tu en choisis une parmi Histoire, Investigation ou Persuasion.',
                    'Langue' => 'Ton style met en avant une langue de cour, écrite comme parlée.',
                ],
                'emissaire' => [
                    'Compétence' => 'Tu en choisis une parmi Intimidation, Persuasion ou Perspicacité.',
                    'Langue' => 'Ton style met en avant une langue de cour ou de capitale.',
                ],
                'favori-te' => [
                    'Compétence' => 'Tu en choisis une parmi Perspicacité, Persuasion ou Représentation.',
                    'Outil' => 'Ton style met en avant la trousse de toilette.',
                ],
                'espion-ne' => [
                    'Compétence' => 'Tu en choisis une parmi Discrétion, Perception ou Supercherie.',
                    'Outil' => 'Ton style met en avant le kit de déguisement.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Garder la face',
                    'type' => 'Réactive (on te prend en faute en public)',
                    'reuse' => '1×/scène',
                    'effect' => 'Quand on te surprend dans une gaffe, un faux pas ou un petit mensonge devant témoins, tu as l’avantage au premier test de Persuasion ou de Supercherie pour retomber sur tes pieds. La salle retient la reprise, pas la faute. Une fois par scène.',
                ],
                [
                    'name' => 'Ordre des préséances',
                    'type' => 'Passive',
                    'style' => 'secretaire',
                    'effect' => 'En entrant dans une pièce officielle, tu sais qui a le rang le plus haut et dans quel ordre saluer. Tu as l’avantage en Histoire sur le protocole, les titres et les usages d’une cour.',
                ],
                [
                    'name' => 'Parole mandatée',
                    'type' => 'Contextuelle (tu portes la lettre ou le sceau d’un mandant)',
                    'style' => 'emissaire',
                    'effect' => 'Tant que tu parles au nom de quelqu’un et que tu peux le prouver, on doit t’écouter jusqu’au bout. Tu as l’avantage aux tests de Persuasion et d’Intimidation pour obtenir d’être entendu·e. Te chasser sans t’entendre est une offense faite à ton mandant.',
                ],
                [
                    'name' => 'Tenue correcte exigée',
                    'type' => 'Contextuelle (cours, salons, temples riches)',
                    'style' => 'favori-te',
                    'effect' => 'Tant que tu es présentable, tu as l’avantage au premier test social officiel de la scène. En haillons, en donjon, en forêt : rien.',
                ],
                [
                    'name' => 'Visage oubliable',
                    'type' => 'Passive',
                    'style' => 'espion-ne',
                    'effect' => 'Après une scène où tu n’as pas attiré l’attention, on ne se souvient pas bien de ton visage. Qui doit te décrire ou te reconnaître plus tard a le désavantage. Un geste voyant, un nom donné ou un combat annulent l’effet.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Duel de mots',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu forces un échange en public. L’autre répond, ou il perd la face. Ça remplace un jet d’Intimidation maladroit. En combat, 1 PA depuis la réserve de Wakfu. Ce n’est pas un charme, et ce n’est pas un coup. Une fois par scène. Selon ton style, la salle retient : secrétaire, qu’il a brisé le protocole ; émissaire, qu’il a eu l’air faible ; favori·te, qu’il a manqué à la personne auprès de qui tu te tiens ; espion·ne, rien de toi, mais l’histoire voyage.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Désavantage social',
                            'effect' => 'Tu forces un échange en public. L’autre répond, ou il perd la face : il a le désavantage à ses tests sociaux dans cette salle jusqu’à la fin de la scène. Ça remplace un jet d’Intimidation maladroit. En combat, 1 PA depuis la réserve de Wakfu. Ce n’est pas un charme, et ce n’est pas un coup. Une fois par scène. Selon ton style, la salle retient : secrétaire, qu’il a brisé le protocole ; émissaire, qu’il a eu l’air faible ; favori·te, qu’il a manqué à la personne auprès de qui tu te tiens ; espion·ne, rien de toi, mais l’histoire voyage.',
                        ],
                    ],
                ],
                $link('Langues', 'choix', 'secretaire'),
                $link('Verrou magique', 'choix', 'secretaire'),
                $link('Suggestion', 'choix', 'emissaire'),
                $link('Zone de vérité', 'choix', 'emissaire'),
                [
                    'name' => 'Place à table',
                    'type' => $freeSlot,
                    'style' => 'favori-te',
                    'pa' => '2',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, dans un salon, un temple riche ou une auberge de standing, tu obtiens deux couverts et qu’on te présente. Le MJ dit si la maison est fermée.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Quatre couverts, près de l’hôte',
                            'effect' => 'En 10 minutes, dans un salon, un temple riche ou une auberge de standing, tu obtiens quatre couverts, près de l’hôte, et qu’on te présente. Le MJ dit si la maison est fermée.',
                        ],
                    ],
                ],
                $link('Zone de vérité', 'choix', 'favori-te'),
                $link('Invisibilité', 'choix', 'espion-ne'),
                $link('Comédien·ne', 'choix', 'espion-ne'),
                [
                    'name' => 'Faveur mineure',
                    'type' => $freeSlot,
                    'pa' => '2',
                    'time_before_use_again' => '1×/ville et par séjour',
                    'is_magic' => false,
                    'effect' => 'Tu obtiens un rendez-vous, un sauf-conduit mondain ou une place à une table. Pas les clés de la milice. Une fois par ville et par séjour.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Deux faveurs',
                            'effect' => 'Tu obtiens un rendez-vous, un sauf-conduit mondain ou une place à une table. Pas les clés de la milice. Deux fois par ville et par séjour.',
                        ],
                    ],
                ],
                $link('Envoi de message'),
            ],
        ],
        9 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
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
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_instruments' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_games' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_jobs' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · expertise possible · 1 aptitude · 1 capacité',
            'flavor' => 'Tu joues un rôle. Les blasons, tu les as déjà dans la tête.',
            'masteries' => [
                'Points' => 'Tu as 2 points. L’expertise en Persuasion (2 points), si tu la maîtrises déjà. Sinon une compétence de ta liste et une langue, un jeu ou un kit, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'secretaire' => [
                    'Compétence' => 'Une parmi Histoire, Investigation ou Perspicacité.',
                    'Expertise' => 'Persuasion, si tu la maîtrises déjà.',
                ],
                'emissaire' => [
                    'Compétence' => 'Une parmi Intimidation, Histoire ou Perspicacité.',
                    'Expertise' => 'Persuasion, si tu la maîtrises déjà.',
                ],
                'favori-te' => [
                    'Compétence' => 'Une parmi Perspicacité, Supercherie ou Représentation.',
                    'Expertise' => 'Persuasion, si tu la maîtrises déjà.',
                ],
                'espion-ne' => [
                    'Compétence' => 'Une parmi Discrétion, Perception ou Investigation.',
                    'Expertise' => 'Persuasion, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Carnet d’adresses',
                    'type' => 'Contextuelle (une cité où tu as séjourné)',
                    'effect' => 'Dans une cité où tu as déjà séjourné, tu connais au moins une personne de rang qui te reçoit pour un thé. Elle te dit ce qui se dit, sans se compromettre. Le MJ choisit qui.',
                ],
                [
                    'name' => 'Mémoire des blasons',
                    'type' => 'Passive',
                    'style' => 'secretaire',
                    'effect' => 'Tu retiens les maisons, les dettes d’honneur, les alliances récentes. Tu as l’avantage en Histoire et en Perspicacité dès qu’il s’agit de qui doit quoi à qui.',
                ],
                [
                    'name' => 'Offense au mandant',
                    'type' => 'Réactive (on te menace ou on t’insulte en public)',
                    'style' => 'emissaire',
                    'reuse' => '1×/scène',
                    'effect' => 'Quand on te menace ou qu’on t’insulte devant témoins, tu as l’avantage à ton prochain test d’Intimidation ou de Persuasion contre cette personne. La salle a vu l’affront. Une fois par scène.',
                ],
                [
                    'name' => 'Œil du confident',
                    'type' => 'Contextuelle (haute société)',
                    'style' => 'favori-te',
                    'effect' => 'Tu as l’avantage en Perspicacité pour savoir si une politesse est un mensonge. Tu sais aussi qui, dans la pièce, cherche à plaire à la personne auprès de qui tu te tiens.',
                ],
                [
                    'name' => 'Écoute flottante',
                    'type' => 'Passive',
                    'style' => 'espion-ne',
                    'effect' => 'Dans une salle bruyante, tu suis deux conversations à la fois, jusqu’à 9 m. Le bruit d’une fête ou d’un marché ne te donne pas le désavantage en Perception pour écouter.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Masque de cour',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'duration' => '1 scène',
                    'is_magic' => false,
                    'effect' => 'Pendant une scène, tu joues un rôle : allié·e d’une maison, neutre, envoyé·e. Les gens de rang croient le masque tant que personne ne te démasque avec des faits. On te perce avec Perspicacité ou Investigation, DD 18. 3 PA depuis la réserve de Wakfu.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Une journée',
                            'duration' => '1 jour',
                            'effect' => 'Pendant une journée, tu joues un rôle : allié·e d’une maison, neutre, envoyé·e. Les gens de rang croient le masque tant que personne ne te démasque avec des faits. On te perce avec Perspicacité ou Investigation, DD 18, et le premier qui échoue ne peut plus réessayer avant le lendemain. 3 PA depuis la réserve de Wakfu.',
                        ],
                    ],
                ],
                [
                    'name' => 'Mot qui ferme',
                    'type' => $freeSlot,
                    'style' => 'secretaire',
                    'pa' => '2',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu coupes une rumeur ou une dispute d’un mot juste. La salle se tait une minute. Elle peut recommencer ensuite. Une fois par scène.',
                ],
                $link('Mot qui ferme', 'choix', 'emissaire'),
                [
                    'name' => 'Procès-verbal',
                    'type' => $freeSlot,
                    'style' => 'secretaire',
                    'pa' => '3',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu lis à voix haute une phrase d’accord. Les deux parties la comprennent de la même façon. Qui triche ensuite, la salle le sait. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Écrit et scellé',
                            'effect' => 'Tu lis à voix haute une phrase d’accord, puis tu l’écris et la scelles. Les deux parties la comprennent de la même façon. Qui triche ensuite, la salle le sait, et l’écrit le prouve devant un tribunal ou un conseil. Une fois par scène.',
                        ],
                    ],
                ],
                [
                    'name' => 'Voix du mandant',
                    'type' => $freeSlot,
                    'style' => 'emissaire',
                    'pa' => '3',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Pendant un test social, la salle traite tes mots comme ceux de la personne que tu représentes. Tu utilises son rang pour savoir qui doit céder. Une fois par scène. Si tu mens sur ce mandat, il le saura.',
                ],
                [
                    'name' => 'Place à côté',
                    'type' => $freeSlot,
                    'style' => 'favori-te',
                    'pa' => '2',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Si une personne de rang te connaît, tu obtiens la place à côté d’elle, sans test : à table, en loge, dans le cortège. Une fois par jour.',
                ],
                $link('Scrutation', 'choix', 'favori-te'),
                $link('Non-détection', 'choix', 'espion-ne'),
                $link('Œil magique', 'choix', 'espion-ne'),
                [
                    'name' => 'Silence de salon',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu fais taire un sujet pour le reste de la scène. On change de conversation, on ne le relance pas. Test de Persuasion contre la Perspicacité la plus haute de la pièce. Une fois par scène.',
                ],
                $link('Localiser une créature'),
            ],
        ],
        12 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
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
                    'secretaire' => [
                        'sceaux',
                        'nécessaire à correspondance',
                    ],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_instruments' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_games' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [
                        'jeu de cour de plus',
                    ],
                    'espion-ne' => [],
                ],
                'style_jobs' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
            ],
            'gains' => '4 points de maîtrise · 1 compétence · 1 capacité',
            'flavor' => 'Le blâme glisse. L’oreille derrière le rideau, c’est encore de la présence, pas un crochet.',
            'masteries' => [
                'Points' => 'Tu as 4 points. L’expertise en Persuasion (2 points) si tu ne l’as pas encore, et des langues, des jeux de cour ou des kits pour le reste, 1 point chacun (quatre au plus). Pas de métier.',
            ],
            'style_masteries' => [
                'secretaire' => [
                    'Compétence' => 'Tu en choisis une parmi Histoire, Investigation ou Arcanes.',
                    'Outil' => 'Ton style met en avant les sceaux et le nécessaire à correspondance.',
                ],
                'emissaire' => [
                    'Compétence' => 'Tu en choisis une parmi Persuasion, Intimidation ou Histoire.',
                    'Langue' => 'Ton style met en avant une langue de cour ou de capitale.',
                ],
                'favori-te' => [
                    'Compétence' => 'Tu en choisis une parmi Perspicacité, Supercherie ou Persuasion.',
                    'Jeu' => 'Ton style met en avant un jeu de cour de plus.',
                ],
                'espion-ne' => [
                    'Compétence' => 'Tu en choisis une parmi Discrétion, Supercherie ou Perception.',
                    'Langue' => 'Ton style met en avant une langue de plus, pour écouter sans qu’on se méfie.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Scandale dirigé',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'time_before_use_again' => '1×/arc',
                    'is_magic' => false,
                    'effect' => 'Tu fais porter le blâme sur quelqu’un d’autre, ou tu l’évites de justesse. Ça se joue sur un arc, pas en combat. Une fois par arc. Si tu en abuses, la cour se ferme. Selon ton style, le blâme prend la forme : secrétaire, d’une entorse au protocole ; émissaire, d’une faiblesse ; favori·te, d’une affaire du cercle proche ; espion·ne, chaque oreille entend un coupable différent.',
                ],
                $link('Décryptage', 'choix', 'secretaire'),
                $link('Lien télépathique', 'choix', 'secretaire'),
                [
                    'name' => 'Lettre de créance',
                    'type' => $freeSlot,
                    'style' => 'emissaire',
                    'pa' => '3',
                    'duration' => '1 semaine',
                    'is_magic' => false,
                    'effect' => 'Tu présentes une lettre de créance au pouvoir d’une cité. Pendant une semaine, sa garde ne t’arrête pas sans un ordre écrit d’un rang supérieur, et tes bagages ne sont pas fouillés sans témoin. Ça tient tant que tu ne tires pas l’arme le premier. Une lettre par cité.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Toute ta délégation',
                            'effect' => 'Tu présentes une lettre de créance au pouvoir d’une cité. Pendant une semaine, sa garde ne t’arrête pas, ni ta délégation (jusqu’à six personnes), sans un ordre écrit d’un rang supérieur, et vos bagages ne sont pas fouillés sans témoin. Ça tient tant que personne ne tire l’arme le premier. Une lettre par cité.',
                        ],
                    ],
                ],
                $link('Rêve', 'choix', 'emissaire'),
                [
                    'name' => 'Murmure à l’oreille',
                    'type' => $freeSlot,
                    'style' => 'favori-te',
                    'pa' => '3',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Tu glisses une idée à une personne de rang qui t’écoute en privé. Test de Persuasion contre sa Perspicacité. Si tu réussis, elle croit que l’idée vient d’elle jusqu’au soir. Une idée qu’elle refuserait d’emblée, non. Une fois par jour.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Une semaine',
                            'effect' => 'Tu glisses une idée à une personne de rang qui t’écoute en privé. Test de Persuasion contre sa Perspicacité. Si tu réussis, elle croit que l’idée vient d’elle pendant une semaine, et elle la défend devant les autres. Une idée qu’elle refuserait d’emblée, non. Une fois par jour.',
                        ],
                    ],
                ],
                $link('Dominer un humanoïde', 'choix', 'favori-te'),
                [
                    'name' => 'Oreille derrière le rideau',
                    'type' => $freeSlot,
                    'style' => 'espion-ne',
                    'pa' => '3',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu es l’écoute, ou tu places un serviteur, un musicien, un garde. Tu apprends un secret de salon. Pas de crochetage. Une fois par scène. On te repère avec Perception, DD 18.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Deux secrets',
                            'effect' => 'Tu es l’écoute, ou tu places un serviteur, un musicien, un garde. Tu apprends deux secrets de salon, ou un secret et le nom de qui le garde. Pas de crochetage. Une fois par scène. On te repère avec Perception, DD 18.',
                        ],
                    ],
                ],
                $link('Modification de mémoire', 'choix', 'espion-ne'),
                $link('Modifier son apparence', 'choix', 'espion-ne'),
                [
                    'name' => 'Danse des couloirs',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'duration' => '1 scène',
                    'is_magic' => false,
                    'effect' => 'Tu passes d’une pièce à l’autre d’un bâtiment officiel sans qu’on t’arrête, tant que tu es présentable. Une scène. Les portes gardées restent gardées.',
                ],
                $link('Légende'),
            ],
        ],
        15 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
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
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_instruments' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_games' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_jobs' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 aptitude · 1 capacité',
            'flavor' => 'Tu pèses sur une décision de rang. Tu survis à une purge en te recasant.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Une expertise nommée par ton style (2 points), ou une compétence de ta liste et une langue, un jeu ou un kit, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'secretaire' => [
                    'Compétence' => 'Une parmi Histoire, Investigation, Perspicacité ou Arcanes.',
                    'Expertise' => 'Persuasion, Histoire ou Investigation, si tu la maîtrises déjà.',
                    'Langue' => 'Ton style met en avant une langue de plus.',
                ],
                'emissaire' => [
                    'Compétence' => 'Une parmi Intimidation, Persuasion, Histoire ou Perspicacité.',
                    'Expertise' => 'Persuasion ou Intimidation, si tu la maîtrises déjà.',
                ],
                'favori-te' => [
                    'Compétence' => 'Une parmi Perspicacité, Persuasion, Supercherie ou Représentation.',
                    'Expertise' => 'Persuasion ou Perspicacité, si tu la maîtrises déjà.',
                ],
                'espion-ne' => [
                    'Compétence' => 'Une parmi Discrétion, Supercherie, Perception ou Investigation.',
                    'Expertise' => 'Persuasion, Supercherie ou Discrétion, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Intouchable en public',
                    'type' => 'Contextuelle (devant des témoins de rang)',
                    'effect' => 'Tant que des gens de rang te regardent, personne de la maison ne lève la main sur toi sans un ordre clair. On attend que tu sortes. Ça n’arrête ni un assassin, ni une rixe déjà lancée.',
                ],
                [
                    'name' => 'Précédent cité',
                    'type' => 'Contextuelle (cour, tribunal, conseil)',
                    'style' => 'secretaire',
                    'reuse' => '1×/scène',
                    'effect' => 'Tu cites un précédent, une règle, un usage écrit. Une personne de rang qui veut passer outre doit réussir un test de Sagesse, DD 18, ou céder sur la forme. Le fond peut encore se discuter. Une fois par scène.',
                ],
                [
                    'name' => 'Nom qui ouvre',
                    'type' => 'Contextuelle (Bonta, Brâkmar, capitales)',
                    'style' => 'emissaire',
                    'effect' => 'On te reçoit. Tu as l’avantage aux tests de Chance pour obtenir une audience, dans une cour ou une capitale. En face : des politesses, des cadeaux, des silences. Pas un bonus au marché.',
                ],
                [
                    'name' => 'Confidence du puissant',
                    'type' => 'Passive',
                    'style' => 'favori-te',
                    'reuse' => '1×/jour',
                    'effect' => 'Une fois par jour, la personne de rang auprès de qui tu te tiens te confie une chose qu’elle sait et que la salle ignore. Le MJ choisit quoi. Tu peux t’en servir, mais elle saura d’où ça vient.',
                ],
                [
                    'name' => 'Couverture de rechange',
                    'type' => 'Réactive (on te perce à jour)',
                    'style' => 'espion-ne',
                    'reuse' => '1×/jour',
                    'effect' => 'Quand un test te démasque, tu as déjà une explication prête. La personne refait son test avec le désavantage. Une fois par jour. Une preuve écrite ou magique tient quand même.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Conseil du prince',
                    'type' => $freeSlot,
                    'pa' => '4',
                    'time_before_use_again' => '1×/arc',
                    'is_magic' => false,
                    'effect' => 'Tu pèses sur une décision d’une maison, d’un temple ou d’un office. Une fois par arc, avec le MJ. L’échec est possible, et ça se sait.',
                ],
                [
                    'name' => 'Ordre du jour',
                    'type' => $freeSlot,
                    'style' => 'secretaire',
                    'pa' => '4',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Dans un conseil, une audience ou une assemblée, tu fixes l’ordre des sujets. Celui que tu places en dernier n’est pas traité aujourd’hui, sauf si une personne de rang réussit un test de Persuasion, DD 18. Une fois par jour.',
                ],
                $link('Protections et sceaux', 'choix', 'secretaire'),
                [
                    'name' => 'Affront retenu',
                    'type' => $freeSlot,
                    'style' => 'emissaire',
                    'pa' => '4',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Celui qui a refusé ton adresse ou ton message a le désavantage à son prochain test social contre toi, et la salle le sait. Une fois par jour.',
                ],
                $link('Téléportation', 'choix', 'emissaire'),
                [
                    'name' => 'Changer de camp sans bouger',
                    'type' => $freeSlot,
                    'style' => 'favori-te',
                    'pa' => '4',
                    'time_before_use_again' => '1×/arc',
                    'is_magic' => false,
                    'effect' => 'Tu survis à un retournement : une purge, une cité qui change de côté. Tu te recases auprès du nouveau pouvoir. Ça se joue en fin d’arc. Tu ne changes pas de lieu par magie.',
                ],
                [
                    'name' => 'Phrase due',
                    'type' => $freeSlot,
                    'style' => 'favori-te',
                    'pa' => '4',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'La personne de rang auprès de qui tu te tiens te doit une phrase en public : un compliment, un soutien, un « elle parle pour moi ». Elle la dit, sauf si ça la met en danger. Une fois par jour.',
                ],
                [
                    'name' => 'Sortie de salon',
                    'type' => $freeSlot,
                    'style' => 'espion-ne',
                    'pa' => '4',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Tu quittes un salon avant qu’on te demande ton nom. Tu es déjà dans le couloir, et personne ne t’a vu·e partir. Une porte gardée reste gardée. Une fois par jour.',
                ],
                $link('Image projetée', 'choix', 'espion-ne'),
                [
                    'name' => 'Grâce du souverain',
                    'type' => $freeSlot,
                    'pa' => '4',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Dans une cour ou une capitale, tu relances un test social raté, sauf un 1. Ça se voit : on saura que tu as forcé. Une fois par jour.',
                ],
                $link('Suggestion de groupe'),
            ],
        ],
        20 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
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
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_instruments' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_games' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
                'style_jobs' => [
                    'secretaire' => [],
                    'emissaire' => [],
                    'favori-te' => [],
                    'espion-ne' => [],
                ],
            ],
            'gains' => '4 points : 2 achats parmi expertise, aptitude, capacité',
            'flavor' => 'Deux gestes de toujours, sans y penser. Le reste, la ville s’en souvient.',
            'masteries' => [
                'Points' => 'Tu as 4 points et tu achètes deux des trois, 2 points chacun : une expertise nommée par ton style, une aptitude, une capacité.',
            ],
            'style_masteries' => [
                'secretaire' => ['Expertise' => 'Persuasion, Histoire ou Investigation, déjà maîtrisée, pas encore en expertise.'],
                'emissaire' => ['Expertise' => 'Persuasion ou Intimidation, déjà maîtrisée, pas encore en expertise.'],
                'favori-te' => ['Expertise' => 'Persuasion ou Perspicacité, déjà maîtrisée, pas encore en expertise.'],
                'espion-ne' => ['Expertise' => 'Persuasion, Supercherie ou Discrétion, déjà maîtrisée, pas encore en expertise.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Dette d’honneur',
                    'type' => 'Contextuelle (là où ton rôle est reconnu)',
                    'reuse' => '1×/jour',
                    'effect' => 'Une fois par jour, là où ton rôle est reconnu, une politesse qu’on te doit déjà est payée sans test : une place, un nom dit à voix haute, un sujet qu’on laisse tomber. Pas une clé, pas une grâce, pas une patrouille. Selon ton style : secrétaire, ton nom est dit dans le bon ordre ; émissaire, on laisse tomber le sujet parce que tu parles pour quelqu’un ; favori·te, tu as la place à côté ; espion·ne, une porte qui n’était pas sur la liste s’ouvre.',
                ],
                [
                    'name' => 'Archive vivante',
                    'type' => 'Passive',
                    'style' => 'secretaire',
                    'effect' => 'Tu te souviens mot pour mot de chaque accord, traité ou promesse dont tu as été témoin. Quand quelqu’un s’en écarte devant toi, tu le sais, et tu as l’avantage en Histoire ou en Persuasion pour le prouver.',
                ],
                [
                    'name' => 'Parole engagée',
                    'type' => 'Contextuelle (tu parles au nom d’un mandant)',
                    'style' => 'emissaire',
                    'effect' => 'Ce qu’on te promet en face, on le promet à ton mandant. Qui se dédit a le désavantage à ses tests sociaux dans cette cour, jusqu’à ce qu’il répare. Tu sais toujours qui t’a promis quoi.',
                ],
                [
                    'name' => 'Ombre du trône',
                    'type' => 'Contextuelle (la cour de la personne auprès de qui tu te tiens)',
                    'style' => 'favori-te',
                    'effect' => 'Tout le monde sait que tu as l’oreille du pouvoir. Personne de cette cour ne te refuse cinq minutes d’audience. Qui veut te nuire doit le faire en secret : en public, il a le désavantage à ses tests sociaux contre toi.',
                ],
                [
                    'name' => 'Jamais là',
                    'type' => 'Passive',
                    'style' => 'espion-ne',
                    'effect' => 'Après une scène, les témoins se contredisent sur ta présence : l’un t’a vu·e, l’autre jure que non. Pour prouver que tu étais là, il faut un écrit, un objet ou la magie. Un nom donné ou un combat annulent l’effet.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Une parole pour la ville',
                    'type' => $freeSlot,
                    'pa' => '6',
                    'is_magic' => false,
                    'effect' => 'Tu fais basculer une décision publique : une trêve, un décret, un mariage politique, un embargo. Une fois, avec le MJ. Ça change la campagne. Ça ne fait pas de dégâts.',
                ],
                [
                    'name' => 'Sceau d’État',
                    'type' => $freeSlot,
                    'style' => 'secretaire',
                    'pa' => '6',
                    'casting_time' => '1 heure',
                    'time_before_use_again' => '1×/mois',
                    'is_magic' => false,
                    'effect' => 'En une heure, tu rédiges un acte au sceau d’une maison ou d’une cité que tu sers. Partout où elle est reconnue, l’acte est tenu pour vrai jusqu’à ce qu’elle le désavoue en public. Une fois par mois. Le MJ pose le prix si tu mens.',
                ],
                $link('Demi-plan', 'choix', 'secretaire'),
                $link('Mot de pouvoir étourdissant', 'choix', 'emissaire'),
                $link('Portail', 'choix', 'emissaire'),
                [
                    'name' => 'Bras droit',
                    'type' => $freeSlot,
                    'style' => 'favori-te',
                    'pa' => '6',
                    'duration' => '1 semaine',
                    'time_before_use_again' => '1×/arc',
                    'is_magic' => false,
                    'effect' => 'La personne de rang auprès de qui tu te tiens te confie une charge pour une semaine : un titre, un sceau, deux gardes. On t’obéit comme à elle, dans les limites de cette charge. Une fois par arc. Tout faux pas retombe sur elle, puis sur toi.',
                ],
                $link('Esprit impénétrable', 'choix', 'favori-te'),
                $link('Esprit impénétrable', 'choix', 'espion-ne'),
                $link('Arrêt du temps', 'choix', 'espion-ne'),
                [
                    'name' => 'Antichambre',
                    'type' => $freeSlot,
                    'pa' => '6',
                    'duration' => '8 heures',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu déplies un salon pour huit heures : des sièges, du thé, des portes qui ferment. On peut y recevoir. Rien de ce qui y est créé ne reste. Une fois par jour.',
                ],
            ],
        ],
    ],
];
