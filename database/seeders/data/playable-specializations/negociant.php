<?php

declare(strict_types=1);

/**
 * Fiche jouable de spécialisation : le Négociant·e, fiche au barème 2.4.6.
 *
 * Signature : Cote du jour, imposée au niveau 1 (capacity_pick 2 : Cote du jour + une au choix).
 * Dès le niveau 3, chaque style (comptoir, caravanier, courtier, marché gris) a ses maîtrises,
 * ses capacités et ses aptitudes ; les capacités montent par paliers (`degrees`).
 *
 * Écarts au barème, et ce qu'ils compensent :
 * - Pas de métier ni d'instrument : le comptoir n'est pas un établi. Le pot langues / jeux / kits les remplace
 *   au même coût (1 pt), et deux kits de plus sont ouverts au niveau 1.
 * - Pas de rituel : aucun style n'est magique.
 * - Expertise : Perspicacité seule aux niveaux 9 et 12, puis Perspicacité ou une compétence du style aux 15 et 20.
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
    'name' => 'Négociant·e',
    'importPageSlug' => 'import-specialization-negociant-e',
    'importPageTitle' => 'Spécialisation Négociant·e',
    'sectionSlugPrefix' => 'import-negociant-e',
    'shortDescription' => 'Spécialisation axée sur le commerce, la persuasion et les réseaux.',
    'description' => 'Les kamas, c’est de l’information et des faveurs. Tu sais ce que vaut un objet, qui le veut, et ce que l’autre peut vraiment payer. Comptoir d’Astrub, caravane, dettes de Brâkmar : tu échanges — parfois proprement, parfois moins.',
    'identity' => 'En tant que Négociant·e, tu n’es pas forcément riche. Tu transformes une conversation en accord, un accord en route. L’Artiste émeut, le Voleur prend, toi tu échanges. On te cherche pour le contrat, pas pour le spectacle.',
    'focus' => 'Commerce, persuasion, affaires, réseaux',
    'characteristics' => 'Chance (principale). Intelligence pour lire un registre et un mensonge chiffré.',
    'idealFor' => 'Enutrof, Ecaflip, Crâ, tout personnage social qui veut un métier hors des sorts de classe.',
    'difference' => 'Ce n’est pas la spécialisation « je suis riche ». Un Iop Négociant·e peut être fauché et redoutable en marchandage. Tu ne remplaces pas l’Artiste pour tenir une salle, ni le Voleur pour crocheter.',
    'synergies' => [
        'Enutrof' => 'Le classique : chasse au trésor et rachat au meilleur prix.',
        'Roublard' => 'Marché gris, dettes, chantage léger — sans fusionner avec Voleur·euse.',
        'Féca' => 'Logistique, convois, protections de caravane.',
        'Crâ' => 'Messager·ère, contrat de chasse, prime.',
    ],
    'progression' => [
        1 => ['6 points de maîtrise', '2 compétences', '1 kit (matériel de marchand)', '1 sauvegarde (Chance)', '1 aptitude', 'Cote du jour + 1 capacité'],
        3 => ['3 points de maîtrise', 'Style', '2ᵉ sauvegarde (style)', '1 capacité'],
        6 => ['2 points de maîtrise', '1 compétence', '1 aptitude', '2 capacités'],
        9 => ['2 points de maîtrise', 'Expertise possible', '1 aptitude', '1 capacité'],
        12 => ['4 points de maîtrise', '1 compétence', '1 capacité'],
        15 => ['2 points de maîtrise', '1 aptitude', '1 capacité'],
        20 => ['4 points : 2 achats parmi expertise, aptitude, capacité'],
    ],
    'styles_at' => 3,
    'styles' => [
        'comptoir' => [
            'name' => 'Comptoir',
            'blurb' => 'L’étal, la balance, le prix du jour. Tu sais ce que la pièce vaut vraiment.',
            'save' => 'l’Intelligence',
            'ritual' => null,
        ],
        'caravanier' => [
            'name' => 'Caravanier',
            'blurb' => 'La caisse part. Elle arrive. Tu sais si la ville d’après peut payer.',
            'save' => 'la Vitalité',
            'ritual' => null,
        ],
        'courtier' => [
            'name' => 'Courtier',
            'blurb' => 'Tu ne tiens pas l’étal. Tu trouves qui veut, qui paie, et tu prends la commission.',
            'save' => 'la Sagesse',
            'ritual' => null,
        ],
        'marche-gris' => [
            'name' => 'Marché gris',
            'blurb' => 'Le nom n’apparaît pas. Le prix non plus. Tu es déjà parti quand on demande qui a vendu.',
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
                    'investigation_mastery',
                    'persuasion_mastery',
                ],
                'save' => 'save_chance_mastery',
                'style_skills' => [],
                'style_saves' => [],
                'languages_open' => true,
                'tools' => [
                    'nécessaire à encre',
                    'coffret',
                    'trousse de pesée des métaux',
                ],
                'granted_tools' => [
                    'matériel de marchand (balance',
                    'carnet',
                    'sceau',
                ],
                'instruments' => [],
                'games' => [
                    'dés',
                    'cartes',
                    'jeu de mise',
                ],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [],
                'style_instruments' => [],
                'style_games' => [],
                'style_jobs' => [],
            ],
            'gains' => '6 points de maîtrise · 2 compétences · 1 kit (matériel de marchand) · 1 sauvegarde (Chance) · 1 aptitude · Cote du jour + 1 capacité',
            'flavor' => 'Tu as déjà un carnet, une réputation minuscule, et l’habitude de demander « et le prix ami·e ? ».',
            'masteries' => [
                'Points' => 'Tu as 6 points. Tu les dépenses en langues de commerce ou de capitale (jusqu’à deux), en jeux (jusqu’à deux) et en kits (jusqu’à deux de plus), 1 point chacun. Pas de métier ni d’instrument : ton atelier, c’est le marché.',
                'Langues' => 'Tu parles le commun, comme tout le monde. Tu peux apprendre une ou deux langues de commerce ou de capitale (section 4.1.4).',
                'Outils' => 'Le premier kit t’est offert : le matériel de marchand (balance, carnet, sceau). Tu peux en choisir d’autres parmi : un nécessaire à encre, un coffret, une trousse de pesée des métaux.',
                'Jeux' => 'Tu peux maîtriser un ou deux jeux parmi : les dés, les cartes, un jeu de mise.',
                'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Chance.',
                'Compétences' => 'Tu en choisis deux parmi : Persuasion, Supercherie, Perspicacité, Investigation, Histoire.',
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Parole de marchand',
                    'type' => 'Contextuelle (accord en face à face)',
                    'reuse' => '1×/scène',
                    'effect' => 'Quand tu donnes ta parole sur un prix ou une livraison, on te croit sur le moment : pas de gage, pas de témoin demandé. Si tu ne tiens pas, toute la place le sait d’ici le soir. Une fois par scène.',
                ],
                [
                    'name' => 'Langue du marché',
                    'type' => 'Contextuelle (marché, étal)',
                    'effect' => 'Sur un marché, tu te fais comprendre pour un prix, une quantité, un oui ou un non, même sans langue commune. Des gestes, des doigts, des chiffres. Pas une conversation.',
                ],
                [
                    'name' => 'Bourse bien tenue',
                    'type' => 'Passive',
                    'effect' => 'Tu sais ce que tu as sur toi, à la pièce près. Qui veut te prendre ta bourse le fait avec le désavantage en Escamotage. S’il réussit, tu t’en rends compte dans la minute.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Cote du jour',
                    'type' => $guaranteed,
                    'pa' => '1',
                    'effect' => 'Dans un marché, tu évalues le prix juste d’un objet courant sans jet. Pour une pièce Rare ou plus : avantage au test d’Intelligence. 10 minutes, ou 1 PA depuis la réserve de Wakfu en combat si l’objet est sous tes yeux.',
                ],
                $link('Ami·e·s'),
                $link('Compréhension des langues'),
                $link('Message'),
                $link('Assistance'),
            ],
        ],
        3 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'comptoir' => [
                        'history_mastery',
                        'insight_mastery',
                        'investigation_mastery',
                    ],
                    'caravanier' => [
                        'athletics_mastery',
                        'insight_mastery',
                        'perception_mastery',
                    ],
                    'courtier' => [
                        'history_mastery',
                        'insight_mastery',
                        'persuasion_mastery',
                    ],
                    'marche-gris' => [
                        'deception_mastery',
                        'insight_mastery',
                        'stealth_mastery',
                    ],
                ],
                'style_saves' => [
                    'comptoir' => 'save_intelligence_mastery',
                    'caravanier' => 'save_vitality_mastery',
                    'courtier' => 'save_wisdom_mastery',
                    'marche-gris' => 'save_agility_mastery',
                ],
                'languages_open' => true,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [
                    'comptoir' => [
                        'nécessaire à encre',
                        'coffret',
                    ],
                    'caravanier' => [
                        'conduite d’un attelage',
                    ],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_instruments' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_games' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [
                        'dés',
                        'jeu de mise',
                    ],
                ],
                'style_jobs' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
            ],
            'gains' => '3 points de maîtrise · Style · 2ᵉ sauvegarde (style) · 1 capacité',
            'flavor' => 'On te reçoit derrière le comptoir. Pas encore dans le bureau.',
            'unlock_style' => true,
            'masteries' => [
                'Points' => 'Tu as 3 points. Jusqu’à deux compétences (liste du niveau 1 et celle de ton style), 1 point chacune. Le reste en langues, jeux ou kits, 1 point chacun.',
                'Style' => 'Tu choisis Comptoir, Caravanier, Courtier ou Marché gris. C’est ta façon de conclure. Le choix est définitif.',
            ],
            'style_masteries' => [
                'comptoir' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Intelligence.',
                    'Compétences' => 'Ta liste ajoute Investigation, Perspicacité et Histoire.',
                    'Outil' => 'Ton style met en avant le nécessaire à encre et le coffret.',
                ],
                'caravanier' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Vitalité.',
                    'Compétences' => 'Ta liste ajoute Perception, Perspicacité et Athlétisme.',
                    'Outil' => 'Ton style met en avant la conduite d’un attelage.',
                ],
                'courtier' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Sagesse.',
                    'Compétences' => 'Ta liste ajoute Perspicacité, Persuasion et Histoire.',
                    'Langue' => 'Ton style met en avant une langue de commerce ou de capitale.',
                ],
                'marche-gris' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Agilité.',
                    'Compétences' => 'Ta liste ajoute Supercherie, Discrétion et Perspicacité.',
                    'Jeu' => 'Ton style met en avant les dés ou un jeu de mise.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Passe-droit mineur',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'time_before_use_again' => '1×/lieu et par jour',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes de palabre, tu obtiens un rendez-vous, une autorisation d’étal ou un laissez-passer de quartier. Pas une porte de donjon. Une fois par lieu et par jour.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Pour le groupe',
                            'effect' => 'En 10 minutes de palabre, tu obtiens un rendez-vous, une autorisation d’étal ou un laissez-passer de quartier, pour toi et jusqu’à cinq allié·e·s. Pas une porte de donjon. Une fois par lieu et par jour.',
                        ],
                    ],
                ],
                [
                    'name' => 'Balance honnête',
                    'type' => $freeSlot,
                    'style' => 'comptoir',
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'En une minute, tu détectes un faux poids, une fausse pièce ou une mesure truquée sur la marchandise courante, sans jet. Sur une fraude soignée, tu as l’avantage en Investigation.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Objet magique',
                            'effect' => 'En une minute, tu détectes un faux poids, une fausse pièce ou une mesure truquée, sans jet. Tu sais aussi si un objet magique vendu comme tel est un faux. Sur une fraude soignée, tu as l’avantage en Investigation.',
                        ],
                    ],
                ],
                [
                    'name' => 'Arrhes',
                    'type' => $freeSlot,
                    'style' => 'comptoir',
                    'pa' => '1',
                    'time_before_use_again' => '1×/boutique et par jour',
                    'is_magic' => false,
                    'effect' => 'Tu poses un acompte : un dixième du prix, au moins 10 kamas. Le marchand te réserve l’objet jusqu’au lendemain. Une fois par boutique et par jour.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Une semaine',
                            'effect' => 'Tu poses un acompte : un dixième du prix, au moins 10 kamas. Le marchand te réserve l’objet une semaine, et il ne le montre plus à personne. Une fois par boutique et par jour.',
                        ],
                    ],
                ],
                $link('Identification', 'choix', 'comptoir'),
                $link('Alarme', 'choix', 'caravanier'),
                $link('Trouver une monture', 'choix', 'caravanier'),
                $link('Purification de la nourriture et de l\'eau', 'choix', 'caravanier'),
                [
                    'name' => 'Carnet ouvert',
                    'type' => $freeSlot,
                    'style' => 'courtier',
                    'pa' => '1',
                    'time_before_use_again' => '1×/ville et par jour',
                    'is_magic' => false,
                    'effect' => 'Après 10 minutes en ville, tu sais qui achète ce que tu as dans les sacs, ou qui vend ce que tu cherches. Un nom, pas un inventaire. Une fois par ville et par jour.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Deux noms et un prix',
                            'effect' => 'Après 10 minutes en ville, tu sais qui achète ce que tu as dans les sacs, ou qui vend ce que tu cherches. Deux noms, et le prix que chacun peut payer. Pas un inventaire. Une fois par ville et par jour.',
                        ],
                    ],
                ],
                [
                    'name' => 'Le bon mot',
                    'type' => $freeSlot,
                    'style' => 'courtier',
                    'pa' => '1',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Une fois par jour, tu relances un test de Persuasion. Ou tu changes un échec en « pas encore, reviens demain » : la porte ne claque pas.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Pour un allié',
                            'effect' => 'Une fois par jour, tu relances un test de Persuasion, le tien ou celui d’un·e allié·e que tu entends. Ou tu changes un échec en « pas encore, reviens demain » : la porte ne claque pas.',
                        ],
                    ],
                ],
                $link('Charme personne', 'choix', 'courtier'),
                $link('Déguisement', 'choix', 'marche-gris'),
                $link('Texte illusoire', 'choix', 'marche-gris'),
                $link('Aura magique de l\'arcaniste', 'choix', 'marche-gris'),
                [
                    'name' => 'Réseau de la ville',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'time_before_use_again' => '1×/ville',
                    'is_magic' => false,
                    'effect' => 'En arrivant dans une ville du Monde des Douze, tu nommes un contact. Le MJ dit s’il n’a aucun sens. Une fois par ville. Selon ton style : comptoir, un étalier ; caravanier, un roulier ou une auberge de la route ; courtier, quelqu’un qui présente ; marché gris, quelqu’un qui ne donne pas son vrai nom.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Deux contacts',
                            'effect' => 'En arrivant dans une ville du Monde des Douze, tu nommes deux contacts. Le MJ dit si l’un n’a aucun sens. Une fois par ville. Selon ton style : comptoir, un étalier ; caravanier, un roulier ou une auberge de la route ; courtier, quelqu’un qui présente ; marché gris, quelqu’un qui ne donne pas son vrai nom.',
                        ],
                    ],
                ],
                $link('Connais ta cible'),
            ],
        ],
        6 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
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
                    'comptoir' => [],
                    'caravanier' => [
                        'outils de charron',
                        'pour une roue',
                        'essieu',
                    ],
                    'courtier' => [],
                    'marche-gris' => [
                        'kit de déguisement',
                    ],
                ],
                'style_instruments' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_games' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_jobs' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 compétence · 1 aptitude · 2 capacités',
            'flavor' => 'Un refus n’est plus une fin. Tu relances, tu lis qui décide vraiment.',
            'masteries' => [
                'Points' => 'Tu as 2 points : deux maîtrises parmi langues, jeux et kits, 1 point chacune. Pas de métier.',
            ],
            'style_masteries' => [
                'comptoir' => ['Compétence' => 'Tu en choisis une parmi Investigation, Histoire ou Perspicacité.'],
                'caravanier' => [
                    'Compétence' => 'Tu en choisis une parmi Perception, Athlétisme ou Survie.',
                    'Outil' => 'Ton style met en avant les outils de charron, pour une roue ou un essieu.',
                ],
                'courtier' => ['Compétence' => 'Tu en choisis une parmi Persuasion, Perspicacité ou Histoire.'],
                'marche-gris' => [
                    'Compétence' => 'Tu en choisis une parmi Supercherie, Discrétion ou Escamotage.',
                    'Outil' => 'Ton style met en avant le kit de déguisement.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Ballot bien ficelé',
                    'type' => 'Passive',
                    'effect' => 'Tu ranges comme un roulier. Tu portes un quart de charge de plus avant d’être encombré·e, et tu sors n’importe quel objet de ton sac sans fouiller.',
                ],
                [
                    'name' => 'Remise de comptoir',
                    'type' => 'Contextuelle (achat en ville)',
                    'style' => 'comptoir',
                    'reuse' => '1×/boutique et par jour',
                    'effect' => 'Chez un marchand qui te parle, le matériel courant (commun, peu commun) coûte un dixième de moins. Pas le légendaire, pas un personnage unique. Une fois par boutique et par jour.',
                ],
                [
                    'name' => 'Habitué des relais',
                    'type' => 'Passive',
                    'style' => 'caravanier',
                    'effect' => 'Après 10 minutes dans une auberge de route ou un relais, tu sais l’état du chemin : péage, pont coupé, brigands signalés. Tu as l’avantage aux jets de Vitalité contre la fatigue d’une marche forcée.',
                ],
                [
                    'name' => 'Mémoire des clients',
                    'type' => 'Passive',
                    'style' => 'courtier',
                    'effect' => 'Tu te souviens du nom, du visage et de ce qu’a voulu toute personne avec qui tu as traité. Quand tu la revois, tu as l’avantage en Perspicacité pour savoir si elle a changé d’avis.',
                ],
                [
                    'name' => 'Signes de la halle',
                    'type' => 'Contextuelle (en ville)',
                    'style' => 'marche-gris',
                    'effect' => 'Tu lis les signes du marché gris : craie sur un mur, nœud sur une enseigne, mot de passe. En une heure dans une ville, tu sais où et quand se tient la vente qui ne se déclare pas. Le MJ dit s’il n’y en a pas.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Contre-offre',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'time_before_use_again' => '1×/personne et par jour',
                    'is_magic' => false,
                    'effect' => 'Quand on te propose un prix ou un marché, tu forces un second tour, même après un refus. Une fois par personne et par jour. Le second jet n’a pas l’avantage. Il a le droit d’exister.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Second jet avec l’avantage',
                            'effect' => 'Quand on te propose un prix ou un marché, tu forces un second tour, même après un refus. Une fois par personne et par jour. Le second jet a l’avantage si tu changes au moins un terme de l’offre.',
                        ],
                    ],
                ],
                [
                    'name' => 'Échantillon',
                    'type' => $freeSlot,
                    'style' => 'comptoir',
                    'pa' => '2',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes de discussion, tu obtiens un échantillon, un prix écrit ou une adresse. Le MJ dit s’il n’y a rien à montrer.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Les trois',
                            'effect' => 'En 10 minutes de discussion, tu obtiens un échantillon, un prix écrit et l’adresse de l’atelier qui l’a fait. Le MJ dit s’il n’y a rien à montrer.',
                        ],
                    ],
                ],
                $link('Localiser un objet', 'choix', 'comptoir'),
                $link('Petite hutte', 'choix', 'caravanier'),
                $link('Monture fantôme', 'choix', 'caravanier'),
                [
                    'name' => 'Lire la salle',
                    'type' => $freeSlot,
                    'style' => 'courtier',
                    'pa' => '2',
                    'is_magic' => false,
                    'effect' => 'En une minute, tu vois une chose : qui a l’argent, qui ment sur le prix, ou qui n’est pas le vrai décideur. Test de Perspicacité, DD 15. DD 18 si la salle cache l’acheteur. Un fait, pas un dossier.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Deux faits',
                            'effect' => 'En une minute, tu vois deux choses : qui a l’argent, qui ment sur le prix, qui n’est pas le vrai décideur, ou qui veut partir. Test de Perspicacité, DD 15. DD 18 si la salle cache l’acheteur. Des faits, pas un dossier.',
                        ],
                    ],
                ],
                $link('Suggestion', 'choix', 'courtier'),
                $link('Non-détection', 'choix', 'marche-gris'),
                $link('Comédien·ne', 'choix', 'marche-gris'),
                $link('Envoi de message'),
                $link('Langues'),
            ],
        ],
        9 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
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
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_instruments' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_games' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_jobs' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · expertise possible · 1 aptitude · 1 capacité',
            'flavor' => 'Le papier commence à valoir plus que la poignée de main. Tu écris pour que ça tienne.',
            'masteries' => [
                'Points' => 'Tu as 2 points. L’expertise en Perspicacité (2 points), si tu la maîtrises déjà. Sinon une compétence de ta liste et une langue, un jeu ou un kit, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'comptoir' => [
                    'Compétence' => 'Une parmi Investigation, Histoire ou Perspicacité.',
                    'Expertise' => 'Perspicacité, si tu la maîtrises déjà.',
                ],
                'caravanier' => [
                    'Compétence' => 'Une parmi Perception, Survie ou Dressage.',
                    'Expertise' => 'Perspicacité, si tu la maîtrises déjà.',
                ],
                'courtier' => [
                    'Compétence' => 'Une parmi Persuasion, Histoire ou Perspicacité.',
                    'Expertise' => 'Perspicacité, si tu la maîtrises déjà.',
                ],
                'marche-gris' => [
                    'Compétence' => 'Une parmi Supercherie, Discrétion ou Intimidation.',
                    'Expertise' => 'Perspicacité, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Crédit ouvert',
                    'type' => 'Contextuelle (ville où tu as déjà traité)',
                    'effect' => 'Dans une ville où tu as déjà traité, un marchand te fait crédit sur un achat courant, jusqu’à la fin de la semaine. Tu paies à temps, ou plus personne ne te fait crédit dans cette ville.',
                ],
                [
                    'name' => 'Livre de comptes',
                    'type' => 'Passive',
                    'style' => 'comptoir',
                    'effect' => 'Tu retiens les prix, les dettes de marchandise et qui a payé qui, dans les villes où tu as déjà traité. Tu as l’avantage en Intelligence et en Histoire dès qu’il s’agit de ce que ça coûtait, ou de qui doit encore.',
                ],
                [
                    'name' => 'Routes connues',
                    'type' => 'Contextuelle (route déjà parcourue)',
                    'style' => 'caravanier',
                    'effect' => 'Sur une route que tu as déjà faite, le groupe voyage un quart plus vite. Tu as l’avantage en Survie et en Perception pour repérer une embuscade ou un détour.',
                ],
                [
                    'name' => 'Oreilles partout',
                    'type' => 'Passive',
                    'style' => 'courtier',
                    'effect' => 'Quand le groupe arrive en ville, une rumeur de marché te tombe dessus : un prix, une pénurie, une prime. Le MJ choisit laquelle. C’est le bruit du comptoir, pas une divination.',
                ],
                [
                    'name' => 'Douane aveugle',
                    'type' => 'Contextuelle (fouille, contrôle)',
                    'style' => 'marche-gris',
                    'effect' => 'Un objet de la taille d’un livre passe un contrôle banal de douane ou de garde sans test. Sur une fouille sérieuse, tu as l’avantage en Supercherie pour expliquer ce qu’il fait là.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Contrat clair',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'casting_time' => '10 minutes',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, tu rédiges un accord que les deux parties comprennent. Tricher ensuite laisse des traces : une réputation, une guilde, quelqu’un qui s’en souvient. Ce n’est pas un serment magique.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Tu sais qui triche',
                            'effect' => 'En 10 minutes, tu rédiges un accord que les deux parties comprennent. Tricher ensuite laisse des traces : une réputation, une guilde, quelqu’un qui s’en souvient. Si une partie rompt l’accord, tu le sais dans la journée, et tu sais laquelle. Ce n’est pas un serment magique.',
                        ],
                    ],
                ],
                $link('Zone de vérité', 'choix', 'comptoir'),
                $link('Coffre secret', 'choix', 'comptoir'),
                $link('Liberté de mouvement', 'choix', 'caravanier'),
                $link('Localiser une créature', 'choix', 'caravanier'),
                [
                    'name' => 'Caution',
                    'type' => $freeSlot,
                    'style' => 'courtier',
                    'pa' => '3',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu te portes garant·e pour un·e allié·e. Iel a l’avantage à son test social en cours. Si ça tourne mal, c’est toi qui dois. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Deux alliés',
                            'effect' => 'Tu te portes garant·e pour un ou deux allié·e·s. Chacun a l’avantage à son test social en cours. Si ça tourne mal, c’est toi qui dois. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Détection des pensées', 'choix', 'courtier'),
                [
                    'name' => 'Commission discrète',
                    'type' => $freeSlot,
                    'style' => 'marche-gris',
                    'pa' => '3',
                    'is_magic' => false,
                    'effect' => 'Tu achètes ou tu vends pour quelqu’un d’autre, le temps d’une scène de palabre. Ton nom n’apparaît pas. Si l’on cherche vraiment à te relier à l’affaire : Perspicacité ou Investigation, DD 18.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Sans le client non plus',
                            'effect' => 'Tu achètes ou tu vends pour quelqu’un d’autre, le temps d’une scène de palabre. Ni ton nom ni celui de ton client n’apparaissent. Si l’on cherche vraiment à relier l’un de vous à l’affaire : Perspicacité ou Investigation, DD 18, avec le désavantage.',
                        ],
                    ],
                ],
                $link('Modifier son apparence', 'choix', 'marche-gris'),
                $link('Scrutation'),
            ],
        ],
        12 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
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
                    'comptoir' => [
                        'nécessaire à encre',
                        'coffret',
                    ],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_instruments' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_games' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [
                        'jeu de plus',
                    ],
                ],
                'style_jobs' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
            ],
            'gains' => '4 points de maîtrise · 1 compétence · 1 capacité',
            'flavor' => 'Tu ne vends plus un objet. Tu vends un trajet, une faveur, une peur polie.',
            'masteries' => [
                'Points' => 'Tu as 4 points. L’expertise en Perspicacité (2 points) si tu ne l’as pas encore, et des langues, des jeux ou des kits pour le reste, 1 point chacun (quatre au plus). Pas de métier.',
            ],
            'style_masteries' => [
                'comptoir' => [
                    'Compétence' => 'Tu en choisis une parmi Investigation, Histoire ou Arcanes.',
                    'Outil' => 'Ton style met en avant le nécessaire à encre et le coffret.',
                ],
                'caravanier' => [
                    'Compétence' => 'Tu en choisis une parmi Perception, Survie ou Athlétisme.',
                    'Langue' => 'Ton style met en avant une langue de la route.',
                ],
                'courtier' => [
                    'Compétence' => 'Tu en choisis une parmi Persuasion, Histoire ou Perspicacité.',
                    'Langue' => 'Ton style met en avant une langue de capitale.',
                ],
                'marche-gris' => [
                    'Compétence' => 'Tu en choisis une parmi Supercherie, Intimidation ou Discrétion.',
                    'Jeu' => 'Ton style met en avant un jeu de plus.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Caravane',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'casting_time' => '1 jour',
                    'time_before_use_again' => '1×/semaine',
                    'is_magic' => false,
                    'effect' => 'Tu organises un transport entre deux villes : des biens, des personnes ou un message. Une journée de préparation. Le coût, le délai et le risque de route, c’est le MJ qui les pose. Une fois par semaine.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Trois villes, escorte',
                            'effect' => 'Tu organises un transport entre trois villes au plus : des biens, des personnes ou un message, avec une escorte. Une journée de préparation. Le coût et le délai, c’est le MJ qui les pose. Le risque de route baisse d’un cran. Une fois par semaine.',
                        ],
                    ],
                ],
                [
                    'name' => 'Offre qu’on n’ose pas refuser',
                    'type' => $freeSlot,
                    'style' => 'comptoir',
                    'pa' => '1',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Dans une négociation tendue, tu restes sur ton chiffre. Tu as l’avantage au test, et l’autre ne peut pas quitter la table sans perdre la face. Selon ton style : comptoir, sur un prix ; courtier, sur la commission ; marché gris, tu en fais une menace polie, en Intimidation. En combat, 1 PA depuis la réserve de Wakfu, si ça se joue à voix haute. Ce n’est pas un charme. Une fois par scène.',
                ],
                $link('Légende', 'choix', 'comptoir'),
                [
                    'name' => 'Entrepôt distant',
                    'type' => $freeSlot,
                    'style' => 'caravanier',
                    'pa' => '3',
                    'time_before_use_again' => '1×/semaine',
                    'is_magic' => false,
                    'effect' => 'Un objet commun, déjà payé, arrive en 24 heures dans une ville que tu as déjà visitée. Une fois par semaine. Pas un artefact.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Peu commun',
                            'effect' => 'Un objet commun ou peu commun, déjà payé, arrive en 24 heures dans une ville que tu as déjà visitée. Une fois par semaine. Pas un artefact.',
                        ],
                    ],
                ],
                $link('Zaap de poche', 'choix', 'caravanier'),
                $link('Offre qu’on n’ose pas refuser', 'choix', 'courtier'),
                $link('Lien télépathique', 'choix', 'courtier'),
                $link('Offre qu’on n’ose pas refuser', 'choix', 'marche-gris'),
                $link('Modification de mémoire', 'choix', 'marche-gris'),
                $link('Divination'),
            ],
        ],
        15 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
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
                    'comptoir' => [],
                    'caravanier' => [
                        'conduite d’un navire de rivière',
                    ],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_instruments' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_games' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_jobs' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 aptitude · 1 capacité',
            'flavor' => 'On te cherche pour l’impossible. Tu prends une commission. Tu ne promets pas l’Unique.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Une expertise (2 points) : Perspicacité si tu ne l’as pas encore, sinon une compétence de ton style déjà maîtrisée. Ou une compétence de ta liste et une langue, un jeu ou un kit, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'comptoir' => [
                    'Compétence' => 'Une parmi Investigation, Histoire, Perspicacité ou Arcanes.',
                    'Expertise' => 'Perspicacité si tu la maîtrises déjà, sinon une compétence de ton style.',
                ],
                'caravanier' => [
                    'Compétence' => 'Une parmi Perception, Survie, Athlétisme ou Dressage.',
                    'Expertise' => 'Perspicacité si tu la maîtrises déjà, sinon une compétence de ton style.',
                    'Outil' => 'Ton style met en avant la conduite d’un navire de rivière.',
                ],
                'courtier' => [
                    'Compétence' => 'Une parmi Persuasion, Histoire ou Perspicacité.',
                    'Expertise' => 'Perspicacité si tu la maîtrises déjà, sinon une compétence de ton style.',
                    'Langue' => 'Ton style met en avant une langue de plus.',
                ],
                'marche-gris' => [
                    'Compétence' => 'Une parmi Supercherie, Discrétion, Escamotage ou Intimidation.',
                    'Expertise' => 'Perspicacité si tu la maîtrises déjà, sinon une compétence de ton style.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Lettre de change',
                    'type' => 'Contextuelle (ville avec un comptoir)',
                    'effect' => 'Tu ne portes plus tes kamas. Tu les déposes dans un comptoir, et tu les retires dans une autre ville qui en a un, d’ici le lendemain. Un voleur sur la route ne trouve que du papier à ton nom.',
                ],
                [
                    'name' => 'Client de la maison',
                    'type' => 'Contextuelle (marchand qui te connaît)',
                    'style' => 'comptoir',
                    'reuse' => '1×/jour',
                    'effect' => 'Une fois par jour, un marchand qui te connaît te fait le prix ami sans test, sur de la marchandise courante. Il te garde aussi la pièce qu’il ne montre à personne.',
                ],
                [
                    'name' => 'Place sur la charrette',
                    'type' => 'Contextuelle (sur une route marchande)',
                    'style' => 'caravanier',
                    'reuse' => '1×/jour',
                    'effect' => 'Une fois par jour, une charrette, une barge ou une caravane que tu connais te prend, toi, un·e allié·e et une caisse, jusqu’à la prochaine ville de la route. Gratuitement.',
                ],
                [
                    'name' => 'Réputation de place',
                    'type' => 'Contextuelle (grande place marchande)',
                    'style' => 'courtier',
                    'effect' => 'À Bonta, Brâkmar, Sufokia ou Astrub, on te reçoit. Tu as l’avantage aux tests de Chance pour obtenir une entrevue. En face : des faveurs à rendre. Pas une remise au marché du village.',
                ],
                [
                    'name' => 'Registre muet',
                    'type' => 'Passive',
                    'style' => 'marche-gris',
                    'effect' => 'Une magie qui cherche à te relier à une vente (Divination, Scrutation, Zone de vérité sur la question) échoue, sauf si son lanceur réussit un test d’Intelligence, DD 18. Tu sais qu’on a essayé.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Courtier d’impossible',
                    'type' => $freeSlot,
                    'pa' => '4',
                    'time_before_use_again' => '1×/mois',
                    'is_magic' => false,
                    'effect' => 'Tu trouves un acheteur ou un vendeur pour un objet très rare, en 1d4 jours, avec une commission d’un dixième. Une fois par mois. Tu ne promets pas un objet unique.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Légendaire',
                            'effect' => 'Tu trouves un acheteur ou un vendeur pour un objet très rare en 1d4 jours, ou légendaire en 2d6 jours, avec une commission d’un dixième. Une fois par mois. Tu ne promets pas un objet unique.',
                        ],
                    ],
                ],
                [
                    'name' => 'Associé d’un jour',
                    'type' => $freeSlot,
                    'style' => 'comptoir',
                    'pa' => '4',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Un marchand parle à ta place le temps d’une scène. Tu as l’avantage au test. Une fois par jour. Iel n’est pas ton employé·e.',
                ],
                $link('Protections et sceaux', 'choix', 'comptoir'),
                $link('Trouver un chemin', 'choix', 'caravanier'),
                $link('Téléportation', 'choix', 'caravanier'),
                [
                    'name' => 'Conseil des kamas',
                    'type' => $freeSlot,
                    'style' => 'courtier',
                    'pa' => '4',
                    'time_before_use_again' => '1×/arc',
                    'is_magic' => false,
                    'effect' => 'Tu pèses sur une décision d’argent : une guilde, une taxe, un contrat. Une fois par arc, avec le MJ. L’échec est possible, et ça se sait. Ce n’est pas un décret de cour.',
                ],
                $link('Suggestion de groupe', 'choix', 'courtier'),
                [
                    'name' => 'Colis sans nom',
                    'type' => $freeSlot,
                    'style' => 'marche-gris',
                    'pa' => '4',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Un colis qu’on te doit, ou que tu envoies, est déposé où tu l’as dit dans la ville, d’ici le soir. Pas de nom dessus, pas de témoin qui se souvienne. Une fois par jour. La taille d’un coffre, au plus.',
                ],
                $link('Image projetée', 'choix', 'marche-gris'),
                $link('Vision suprême'),
            ],
        ],
        20 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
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
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_instruments' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_games' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
                'style_jobs' => [
                    'comptoir' => [],
                    'caravanier' => [],
                    'courtier' => [],
                    'marche-gris' => [],
                ],
            ],
            'gains' => '4 points : 2 achats parmi expertise, aptitude, capacité',
            'flavor' => 'Deux gestes de toujours, sans y penser. Le reste, tu l’as déjà signé.',
            'masteries' => [
                'Points' => 'Tu as 4 points et tu achètes deux des trois, 2 points chacun : une expertise (Perspicacité, ou une compétence de ton style), une aptitude, une capacité.',
            ],
            'style_masteries' => [
                'comptoir' => ['Expertise' => 'Perspicacité, Investigation ou Histoire, déjà maîtrisée, pas encore en expertise.'],
                'caravanier' => ['Expertise' => 'Perspicacité, Perception ou Survie, déjà maîtrisée, pas encore en expertise.'],
                'courtier' => ['Expertise' => 'Perspicacité, Persuasion ou Histoire, déjà maîtrisée, pas encore en expertise.'],
                'marche-gris' => ['Expertise' => 'Perspicacité, Supercherie ou Discrétion, déjà maîtrisée, pas encore en expertise.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Parole qui vaut contrat',
                    'type' => 'Passive',
                    'effect' => 'Un accord que tu conclus de vive voix vaut un écrit devant une guilde, un conseil ou un tribunal marchand. Qui le nie doit le prouver, et il a le désavantage pour le faire.',
                ],
                [
                    'name' => 'Prix juste',
                    'type' => 'Passive',
                    'style' => 'comptoir',
                    'effect' => 'Tu nommes la valeur de tout objet sous tes yeux, même rare, sans jet. Pour un objet très rare, tu as l’avantage au test d’Intelligence. Et tu sais quand on te ment sur un prix. Un objet unique, non.',
                ],
                [
                    'name' => 'Gens de la route',
                    'type' => 'Contextuelle (route marchande)',
                    'style' => 'caravanier',
                    'effect' => 'Sur une route marchande, tu es chez toi. Chaque soir, un relais, une caravane ou un roulier vous loge, toi et ton groupe, sans payer. Les brigands de la route te connaissent : ils envoient quelqu’un parler avant de sortir les lames. Pas un monstre, pas une armée.',
                ],
                [
                    'name' => 'Carnet d’or',
                    'type' => 'Contextuelle (grande ville)',
                    'style' => 'courtier',
                    'effect' => 'Dans une grande ville, tu connais quelqu’un qui connaît la personne que tu cherches. En une journée, on te la présente, si elle accepte d’être vue. Pas un souverain, pas un dieu.',
                ],
                [
                    'name' => 'Dette du milieu',
                    'type' => 'Contextuelle (en ville)',
                    'style' => 'marche-gris',
                    'reuse' => '1×/jour',
                    'effect' => 'Une fois par jour, en ville, un receleur, un passeur ou un faussaire te rend un service courant. Pas de prix, pas de question. Pas une évasion, pas un meurtre.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'La place te doit un service',
                    'type' => $freeSlot,
                    'pa' => '6',
                    'is_magic' => false,
                    'effect' => 'Un marché, une ville ou une compagnie te doit une faveur majeure. Une fois, avec le MJ. Pas un suicide politique. Ça change une campagne. Ça ne fait pas de dégâts.',
                ],
                [
                    'name' => 'Comptoir de poche',
                    'type' => $freeSlot,
                    'style' => 'comptoir',
                    'pa' => '6',
                    'duration' => '8 heures',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu déplies un comptoir pour 8 heures : une balance, un coffre, deux chaises, et le silence des curieux. On peut y conclure. Rien de ce qu’il contient ne reste quand il se referme. Une fois par jour.',
                ],
                $link('Esprit impénétrable', 'choix', 'comptoir'),
                $link('Manoir somptueux', 'choix', 'caravanier'),
                $link('Cercle de téléportation', 'choix', 'caravanier'),
                $link('Comptoir de poche', 'choix', 'courtier'),
                $link('Rêve', 'choix', 'courtier'),
                $link('Esprit impénétrable', 'choix', 'marche-gris'),
                $link('Apparence trompeuse', 'choix', 'marche-gris'),
                [
                    'name' => 'Compte soldé',
                    'type' => $freeSlot,
                    'pa' => '6',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Une fois par jour, sur une place où tu as déjà traité, une dette qu’on te doit est payée sans test : une caisse, une bourse ou un nom. Pas une clé, pas une grâce, pas une patrouille. Selon ton style : comptoir, la caisse t’attend à l’étal ; caravanier, sur la prochaine charrette ; courtier, un nom et une présentation ; marché gris, le colis là où tu l’as dit, sans ton nom dessus.',
                ],
            ],
        ],
    ],
];
