<?php

declare(strict_types=1);

/**
 * Fiche jouable de spécialisation : le Voleur·euse, fiche au barème 2.4.6.
 *
 * Signature : Crochetage, imposée au niveau 1 (capacity_pick 2 : Crochetage + une au choix).
 * Dès le niveau 3, chaque style (tire-laine, cambrioleur·euse, ombre, gouttière) a ses maîtrises,
 * ses capacités et ses aptitudes ; les capacités montent par paliers (`degrees`).
 *
 * Écarts au barème, et ce qu'ils compensent :
 * - Pas de métier ni d'instrument : ces lignes sont fermées. Le pot kits / langues / jeux de ruelle les remplace
 *   au même coût (1 pt), et la marge de trois kits du niveau 1 est ouverte en entier.
 * - Pas de rituel : aucun style n'est magique.
 * - Expertises nommées par style (Discrétion pour tous, plus une compétence du style).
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
    'name' => 'Voleur·euse',
    'importPageSlug' => 'import-specialization-voleur-euse',
    'importPageTitle' => 'Spécialisation Voleur·euse',
    'sectionSlugPrefix' => 'import-voleur-euse',
    'shortDescription' => 'Spécialisation tournée vers la discrétion, la ruse et la finesse.',
    'description' => 'Tu vis de ce que les autres ne regardent pas : une poche, une serrure, une ruelle. Astrub, égouts de Bonta, toits de Brâkmar : tu passes, tu prends, tu n’es déjà plus là.',
    'identity' => 'En tant que Voleur·euse, tu n’es pas un Sram de plus. Tes capacités servent à ouvrir, à filer, à mentir juste assez. On vient te chercher pour la porte close et la sortie, pas pour un piège de classe.',
    'focus' => 'Discrétion, ruse, crochetage, toits et poches',
    'characteristics' => 'Agilité (principale). Chance pour le bluff et les mains.',
    'idealFor' => 'Sram, Roublard, Ecaflip, Crâ ; tout personnage qui veut un métier de ruelle hors des sorts de classe.',
    'difference' => 'Le Voleur·euse n’est pas un assassin automatique, ni un Négociant. Tes capacités tiennent sur une serrure, une ombre, un mensonge court. Tu ne commandes pas une salle (Artiste), tu ne signes pas un contrat (Négociant).',
    'synergies' => [
        'Sram' => 'L’ombre et la main : tu ouvres, le piège attend.',
        'Roublard' => 'Poudre, détour, sortie : le plan B est déjà un plan A.',
        'Ecaflip' => 'Le bluff et la poche : tu joues, tu ramasses.',
        'Crâ' => 'Toits et distance : tu entres sans bruit, tu sors plus haut.',
    ],
    'progression' => [
        1 => ['6 points de maîtrise', '2 compétences', '1 kit (crochets)', '1 sauvegarde (Agilité)', '1 aptitude', 'Crochetage + 1 capacité'],
        3 => ['3 points de maîtrise', 'Style', '2ᵉ sauvegarde (style)', '1 capacité'],
        6 => ['2 points de maîtrise', '1 compétence', '1 aptitude', '2 capacités'],
        9 => ['2 points de maîtrise', 'Expertise possible', '1 aptitude', '1 capacité'],
        12 => ['4 points de maîtrise', '1 compétence', '1 capacité'],
        15 => ['2 points de maîtrise', '1 aptitude', '1 capacité'],
        20 => ['4 points : 2 achats parmi expertise, aptitude, capacité'],
    ],
    'styles_at' => 3,
    'styles' => [
        'tire-laine' => [
            'name' => 'Tire-laine',
            'blurb' => 'La poche, le cordon, la boucle. Tu prends pendant qu’on parle.',
            'save' => 'la Chance',
            'ritual' => null,
        ],
        'cambrioleur-euse' => [
            'name' => 'Cambrioleur·euse',
            'blurb' => 'La serrure, le plan de la porte, le moment où la maison est vide.',
            'save' => 'l’Intelligence',
            'ritual' => null,
        ],
        'ombre' => [
            'name' => 'Ombre',
            'blurb' => 'On se retourne. Tu es déjà ailleurs. Tu sais quand un regard se pose.',
            'save' => 'la Sagesse',
            'ritual' => null,
        ],
        'gouttiere' => [
            'name' => 'Gouttière',
            'blurb' => 'Tu entres par le haut. Tu sors plus haut. Le toit est une rue.',
            'save' => 'la Force',
            'ritual' => null,
        ],
    ],
    'levels' => [
        1 => [
            'offers' => [
                'skills' => [
                    'acrobatics_mastery',
                    'deception_mastery',
                    'investigation_mastery',
                    'sleight_of_hand_mastery',
                    'stealth_mastery',
                ],
                'save' => 'save_agility_mastery',
                'style_skills' => [],
                'style_saves' => [],
                'languages_open' => true,
                'tools' => [
                    'cape sombre',
                    'sac souple',
                    'craie',
                    'semelles feutrées',
                    'nécessaire à fausse clé',
                ],
                'granted_tools' => [
                    'crochets',
                ],
                'instruments' => [],
                'games' => [
                    'dés',
                    'cartes de ruelle',
                ],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [],
                'style_instruments' => [],
                'style_games' => [],
                'style_jobs' => [],
            ],
            'gains' => '6 points de maîtrise · 2 compétences · 1 kit (crochets) · 1 sauvegarde (Agilité) · 1 aptitude · Crochetage + 1 capacité',
            'flavor' => 'Tu poses un crochet, une cape, une seconde paire de semelles. Le premier geste, c’est d’ouvrir ce qui ne t’est pas destiné.',
            'masteries' => [
                'Points' => 'Tu as 6 points. Tu les dépenses en kits (jusqu’à trois de plus), en langues (jusqu’à deux) et en jeux de ruelle (jusqu’à deux), 1 point chacun. Pas de métier ni d’instrument.',
                'Langues' => 'Tu parles le commun, comme tout le monde.',
                'Outils' => 'Le premier kit t’est offert : des crochets. Tu peux en choisir d’autres parmi : une cape sombre, un sac souple, de la craie, des semelles feutrées, un nécessaire à fausse clé.',
                'Jeux' => 'Tu peux maîtriser les dés ou les cartes de ruelle.',
                'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Agilité.',
                'Compétences' => 'Tu en choisis deux parmi : Discrétion, Escamotage, Supercherie, Acrobaties, Investigation.',
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Flair du butin',
                    'type' => 'Passive',
                    'effect' => 'Une minute à regarder une personne ou une pièce, et tu sais où est la bourse et quel objet visible vaut le plus. Un objet caché ou magique demande encore Investigation, DD 12.',
                ],
                [
                    'name' => 'Habitué des bas-fonds',
                    'type' => 'Contextuelle (ville)',
                    'effect' => 'En ville, tu sais où dormir sans qu’on pose de questions, et où traîne la rumeur. Tu as l’avantage aux tests de Chance ou d’Investigation pour trouver un abri discret ou un bruit de rue. Pas un nom précis.',
                ],
                [
                    'name' => 'Tête de foule',
                    'type' => 'Passive',
                    'effect' => 'Les passant·e·s qui t’ont croisé·e ne retiennent qu’un détail vague, sauf si tu as attiré l’attention. Pour te décrire ensuite, un témoin doit réussir un test d’Intelligence, DD 12.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Crochetage',
                    'type' => $guaranteed,
                    'pa' => '2',
                    'effect' => 'Tu ouvres une serrure non magique en 1 minute (hors combat) ou 2 PA depuis la réserve de Wakfu (en combat, une tentative). Test d’Escamotage. Un échec ne casse pas l’outil, mais fait du bruit.',
                ],
                $link('Déguisement'),
                $link('Illusion mineure'),
                $link('Texte illusoire'),
            ],
        ],
        3 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'tire-laine' => [
                        'acrobatics_mastery',
                        'deception_mastery',
                        'sleight_of_hand_mastery',
                    ],
                    'cambrioleur-euse' => [
                        'investigation_mastery',
                        'sleight_of_hand_mastery',
                        'stealth_mastery',
                    ],
                    'ombre' => [
                        'acrobatics_mastery',
                        'perception_mastery',
                        'stealth_mastery',
                    ],
                    'gouttiere' => [
                        'acrobatics_mastery',
                        'athletics_mastery',
                        'stealth_mastery',
                    ],
                ],
                'style_saves' => [
                    'tire-laine' => 'save_chance_mastery',
                    'cambrioleur-euse' => 'save_intelligence_mastery',
                    'ombre' => 'save_wisdom_mastery',
                    'gouttiere' => 'save_strength_mastery',
                ],
                'languages_open' => true,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [
                        'nécessaire à fausse clé',
                    ],
                    'ombre' => [
                        'cape sombre',
                    ],
                    'gouttiere' => [
                        'corde',
                        'grappin',
                    ],
                ],
                'style_instruments' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_games' => [
                    'tire-laine' => [
                        'dés',
                        'cartes de ruelle',
                    ],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_jobs' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
            ],
            'gains' => '3 points de maîtrise · Style · 2ᵉ sauvegarde (style) · 1 capacité',
            'flavor' => 'On te parle comme à un des leurs. Même si tu ne l’es pas encore.',
            'unlock_style' => true,
            'masteries' => [
                'Points' => 'Tu as 3 points. Jusqu’à deux compétences (liste du niveau 1 et celle de ton style), 1 point chacune. Le reste en kits, langues ou jeux de ruelle, 1 point chacun.',
                'Style' => 'Tu choisis Tire-laine, Cambrioleur·euse, Ombre ou Gouttière. C’est ta façon de prendre. Le choix est définitif.',
            ],
            'style_masteries' => [
                'tire-laine' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Chance.',
                    'Compétences' => 'Ta liste ajoute Escamotage, Supercherie et Acrobaties.',
                    'Jeu' => 'Ton style met en avant les dés et les cartes de ruelle.',
                ],
                'cambrioleur-euse' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Intelligence.',
                    'Compétences' => 'Ta liste ajoute Investigation, Escamotage et Discrétion.',
                    'Outil' => 'Ton style met en avant le nécessaire à fausse clé.',
                ],
                'ombre' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Sagesse.',
                    'Compétences' => 'Ta liste ajoute Discrétion, Perception et Acrobaties.',
                    'Outil' => 'Ton style met en avant la cape sombre.',
                ],
                'gouttiere' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Force.',
                    'Compétences' => 'Ta liste ajoute Acrobaties, Athlétisme et Discrétion.',
                    'Outil' => 'Ton style met en avant la corde et le grappin.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Ombre collée',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'Tu suis une créature en ville sans qu’elle te remarque, tant que tu restes à 9 m d’elle, dans la foule ou l’ombre. Si elle se retourne vraiment, test de Discrétion contre sa Perception. Une scène.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => '18 m, hors de la ville',
                            'effect' => 'Tu suis une créature sans qu’elle te remarque, tant que tu restes à 18 m d’elle, dans la foule, l’ombre ou un décor chargé (ville, sous-bois, port). Si elle se retourne vraiment, test de Discrétion contre sa Perception. Une scène.',
                        ],
                    ],
                ],
                [
                    'name' => 'Vol à la tire',
                    'type' => $freeSlot,
                    'style' => 'tire-laine',
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'Tu prends un objet à portée de main (poche, table, ceinture) sans qu’on te voie le faire. Test d’Escamotage contre la Perception. En combat, 1 PA depuis la réserve de Wakfu, et seulement si la cible ne te voit pas ou est occupée.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Objet attaché',
                            'effect' => 'Tu prends un objet à portée de main (poche, table, ceinture), même attaché par un cordon ou une boucle, sans qu’on te voie le faire. Test d’Escamotage contre la Perception. En combat, 1 PA depuis la réserve de Wakfu, et seulement si la cible ne te voit pas ou est occupée.',
                        ],
                        [
                            'required_level' => 15,
                            'note' => 'Cible qui te regarde',
                            'effect' => 'Tu prends un objet à portée de main (poche, table, ceinture), même attaché par un cordon ou une boucle, sans qu’on te voie le faire. Test d’Escamotage contre la Perception. Une cible qui te regarde peut être volée : tu as alors le désavantage. En combat, 1 PA depuis la réserve de Wakfu.',
                        ],
                    ],
                ],
                [
                    'name' => 'Poche profonde',
                    'type' => $freeSlot,
                    'style' => 'tire-laine',
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'Un objet qui tient dans la main devient introuvable sur toi, sauf fouille magique ou si l’on te déshabille. Une scène, ou jusqu’à ce que tu le sortes.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Deux objets',
                            'effect' => 'Deux objets qui tiennent dans la main deviennent introuvables sur toi, sauf fouille magique ou si l’on te déshabille. Une scène, ou jusqu’à ce que tu les sortes.',
                        ],
                    ],
                ],
                [
                    'name' => 'Fausse clé',
                    'type' => $freeSlot,
                    'style' => 'cambrioleur-euse',
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, tu copies une clé que tu as en main. Elle ouvre cette serrure-là, pas la porte d’à côté. Une copie à la fois.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Sur empreinte',
                            'effect' => 'En 10 minutes, tu copies une clé que tu as en main, ou dont tu as pris l’empreinte (cire, mie de pain). Elle ouvre cette serrure-là, pas la porte d’à côté. Une copie à la fois.',
                        ],
                        [
                            'required_level' => 15,
                            'note' => 'Trois copies',
                            'effect' => 'En 10 minutes, tu copies une clé que tu as en main, ou dont tu as pris l’empreinte (cire, mie de pain). Elle ouvre cette serrure-là, pas la porte d’à côté. Jusqu’à trois copies à la fois.',
                        ],
                    ],
                ],
                $link('Silence', 'choix', 'cambrioleur-euse'),
                [
                    'name' => 'Ombre de ruelle',
                    'type' => $freeSlot,
                    'style' => 'ombre',
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'Tant que tu es dans une ombre, une foule ou un décor chargé, tu as l’avantage en Discrétion pour te faufiler. Pas pour rester caché·e au milieu d’une place vide. Une scène.',
                ],
                [
                    'name' => 'Regard dans le dos',
                    'type' => $freeSlot,
                    'style' => 'ombre',
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'Tu sais si on t’observe dans un rayon de 18 m. Tu ne sais pas qui. Une scène. Ça ne perce pas une invisibilité magique.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Direction',
                            'effect' => 'Tu sais si on t’observe dans un rayon de 18 m, et de quelle direction vient le regard. Tu ne sais pas qui. Une scène. Ça ne perce pas une invisibilité magique.',
                        ],
                        [
                            'required_level' => 15,
                            'note' => 'Qui te regarde',
                            'effect' => 'Tu sais si on t’observe dans un rayon de 18 m, et de quelle direction vient le regard. Si l’observateur est en vue, tu sais lequel c’est. Une scène. Ça ne perce pas une invisibilité magique.',
                        ],
                    ],
                ],
                $link('Pattes d\'araignée', 'choix', 'gouttiere'),
                $link('Saut', 'choix', 'gouttiere'),
                $link('Détection de la magie'),
            ],
        ],
        6 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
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
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_instruments' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_games' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_jobs' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 compétence · 1 aptitude · 2 capacités',
            'flavor' => 'Le papier ment aussi bien que la bouche. Parfois mieux.',
            'masteries' => [
                'Points' => 'Tu as 2 points : deux maîtrises parmi kits, langues et jeux de ruelle, 1 point chacune. Pas de métier.',
            ],
            'style_masteries' => [
                'tire-laine' => ['Compétence' => 'Tu en choisis une parmi Persuasion, Perspicacité ou Escamotage.'],
                'cambrioleur-euse' => ['Compétence' => 'Tu en choisis une parmi Investigation, Histoire ou Perception.'],
                'ombre' => ['Compétence' => 'Tu en choisis une parmi Perception, Perspicacité ou Discrétion.'],
                'gouttiere' => ['Compétence' => 'Tu en choisis une parmi Athlétisme, Acrobaties ou Perception.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Main dans le sac',
                    'type' => 'Réactive (on te surprend)',
                    'effect' => 'Quand on te surprend la main dans une poche, une serrure ou un tiroir, tu as l’avantage au premier test de Supercherie pour expliquer ce que tu faisais. Une fois par scène.',
                ],
                [
                    'name' => 'Argot des voleurs',
                    'type' => 'Contextuelle (milieu)',
                    'style' => 'tire-laine',
                    'effect' => 'Dans une ruelle, une prison ou un marché gris, tu parles et tu entends l’argot. Tu as l’avantage en Supercherie et en Persuasion pour qu’on te prenne pour un des leurs. Pas pour qu’on te fasse confiance.',
                ],
                [
                    'name' => 'Coup d’œil du casseur',
                    'type' => 'Passive',
                    'style' => 'cambrioleur-euse',
                    'effect' => 'Après une minute à regarder un bâtiment du dehors, tu sais combien il a d’entrées visibles, quel genre de serrure les ferme (simple, de qualité, magique) et s’il y a un chien ou un garde en vue. Une alarme cachée demande encore Investigation, DD 15.',
                ],
                [
                    'name' => 'Pas feutré',
                    'type' => 'Passive',
                    'style' => 'ombre',
                    'effect' => 'Tu te déplaces à vitesse normale en restant discret·e. Un sol bruyant (gravier, parquet, feuilles) ne te donne pas le désavantage en Discrétion.',
                ],
                [
                    'name' => 'Pied de chat',
                    'type' => 'Passive',
                    'style' => 'gouttiere',
                    'effect' => 'Grimper ne te ralentit pas sur un mur de ville : pierre, bois, gouttière, treillis. Sans prise évidente, test d’Athlétisme, DD 12.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Contrefaçon',
                    'type' => $freeSlot,
                    'pa' => '2',
                    'is_magic' => false,
                    'effect' => 'En une heure, tu imites un sceau, une signature ou un laissez-passer que tu as vu. Une pièce, pas un livre. Celui qui l’examine fait un test d’Investigation opposé à ton test d’Escamotage ou de Supercherie.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Document complet',
                            'effect' => 'En une heure, tu imites un sceau, une signature ou un laissez-passer que tu as vu. En une journée, un document complet : un registre, un ordre de mission, un acte de propriété. Celui qui l’examine fait un test d’Investigation opposé à ton test d’Escamotage ou de Supercherie.',
                        ],
                    ],
                ],
                $link('Comédien·ne', 'choix', 'tire-laine'),
                $link('Charme personne', 'choix', 'tire-laine'),
                $link('Déblocage', 'choix', 'cambrioleur-euse'),
                $link('Trouver les pièges', 'choix', 'cambrioleur-euse'),
                $link('Passage sans trace', 'choix', 'ombre'),
                $link('Ténèbres', 'choix', 'ombre'),
                $link('Invisibilité'),
                [
                    'name' => 'Fuite par les toits',
                    'type' => $freeSlot,
                    'style' => 'gouttiere',
                    'pa' => '1',
                    'is_magic' => false,
                    'effect' => 'En ville, tu ouvres une sortie par le haut : un toit, une corniche, une gouttière. En combat, 1 PA depuis la réserve de Wakfu pour toi seul·e. Hors combat, 10 minutes pour faire passer le groupe. Test d’Acrobaties si c’est vilain.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Groupe sans test',
                            'effect' => 'En ville, tu ouvres une sortie par le haut : un toit, une corniche, une gouttière. En combat, 1 PA depuis la réserve de Wakfu pour toi seul·e. Hors combat, 1 minute pour faire passer le groupe, sans test.',
                        ],
                    ],
                ],
                $link('Léger comme une plume', 'choix', 'gouttiere'),
                [
                    'name' => 'Bruit ailleurs',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu fais un bruit à 9 m de toi : une voix, une chute, un verre. Les regards partent de ce côté. En combat, 1 PA depuis la réserve de Wakfu.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => '18 m, deux bruits',
                            'effect' => 'Tu fais un ou deux bruits jusqu’à 18 m de toi : une voix, une chute, un verre. Les regards partent de ce côté. En combat, 1 PA depuis la réserve de Wakfu.',
                        ],
                    ],
                ],
            ],
        ],
        9 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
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
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_instruments' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_games' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_jobs' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · expertise possible · 1 aptitude · 1 capacité',
            'flavor' => 'On te cherche. On te rate. C’est presque la même chose.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Une expertise nommée par ton style (2 points), ou une compétence de ta liste et un kit, une langue ou un jeu, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'tire-laine' => [
                    'Compétence' => 'Une parmi Supercherie, Persuasion ou Escamotage.',
                    'Expertise' => 'Escamotage ou Discrétion, si tu la maîtrises déjà.',
                ],
                'cambrioleur-euse' => [
                    'Compétence' => 'Une parmi Investigation, Escamotage ou Perception.',
                    'Expertise' => 'Investigation ou Discrétion, si tu la maîtrises déjà.',
                ],
                'ombre' => [
                    'Compétence' => 'Une parmi Perception, Perspicacité ou Survie.',
                    'Expertise' => 'Discrétion, si tu la maîtrises déjà.',
                ],
                'gouttiere' => [
                    'Compétence' => 'Une parmi Athlétisme, Acrobaties ou Perception.',
                    'Expertise' => 'Acrobaties ou Discrétion, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Mauvaise piste',
                    'type' => 'Contextuelle (on te cherche)',
                    'effect' => 'Quand on te poursuit ou qu’on te cherche, tu laisses une fausse piste. Le premier test pour te suivre (Survie ou Investigation) se fait avec le désavantage. Une fois par scène.',
                ],
                [
                    'name' => 'Doigts de velours',
                    'type' => 'Passive',
                    'style' => 'tire-laine',
                    'effect' => 'Quand tu rates un test d’Escamotage de moins de 5, la cible ne remarque rien. Tu n’as rien pris, c’est tout.',
                ],
                [
                    'name' => 'Plan en tête',
                    'type' => 'Passive',
                    'style' => 'cambrioleur-euse',
                    'effect' => 'Un bâtiment que tu as visité, ou dont tu as vu le plan, tu t’y repères dans le noir : portes, escaliers, coffres déjà vus. Tu as l’avantage en Investigation pour y trouver une pièce cachée.',
                ],
                [
                    'name' => 'Furtivité suprême',
                    'type' => 'Passive',
                    'style' => 'ombre',
                    'effect' => 'Tu peux te cacher même quand on t’a déjà vu·e, dès qu’il y a une ombre, une foule ou un décor. Tu n’es pas invisible. Tu es déjà ailleurs quand on se retourne.',
                ],
                [
                    'name' => 'Retombée féline',
                    'type' => 'Réactive (tu tombes)',
                    'style' => 'gouttiere',
                    'effect' => 'Quand tu tombes, tu ignores les 9 premiers mètres de chute et tu retombes debout, si tu n’es pas entravé·e.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Serrure impossible',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, tu ouvres une serrure magique ou un verrou de qualité. Test d’Escamotage, DD 18. Un échec alerte, il ne te cloue pas. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Serrure déjà ouverte',
                            'effect' => 'En 10 minutes, tu ouvres une serrure magique ou un verrou de qualité. Test d’Escamotage, DD 18. Un échec alerte, il ne te cloue pas. Une fois par scène. Une fois par jour, une serrure que tu as déjà ouverte s’ouvre pour toi sans test, jusqu’à l’aube. Une chambre forte de légende, non.',
                        ],
                    ],
                ],
                [
                    'name' => 'Dérobade urbaine',
                    'type' => $freeSlot,
                    'style' => 'tire-laine',
                    'pa' => '3',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Réaction, quand on te voit : tu disparais dans la foule ou l’ombre à côté de toi. Tu te retrouves à 5 m, hors d’une vue banale. Une fois par scène. Un regard magique te tient encore.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => '9 m, deux fois',
                            'effect' => 'Réaction, quand on te voit : tu disparais dans la foule ou l’ombre à côté de toi. Tu te retrouves à 9 m, hors d’une vue banale. Deux fois par scène. Un regard magique te tient encore.',
                        ],
                    ],
                ],
                $link('Suggestion', 'choix', 'tire-laine'),
                $link('Œil magique', 'choix', 'cambrioleur-euse'),
                $link('Clairvoyance', 'choix', 'cambrioleur-euse'),
                $link('Dérobade urbaine', 'choix', 'ombre'),
                $link('Non-détection', 'choix', 'ombre'),
                [
                    'name' => 'Toit voisin',
                    'type' => $freeSlot,
                    'style' => 'gouttiere',
                    'pa' => '2',
                    'is_magic' => false,
                    'effect' => 'En une minute, tu trouves un accès évident pour quitter un bâtiment : une corniche, une gouttière, une fenêtre mal close. Le MJ dit s’il n’y a vraiment rien.',
                ],
                $link('Lévitation', 'choix', 'gouttiere'),
                $link('Voir l\'invisible'),
            ],
        ],
        12 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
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
                    'tire-laine' => [],
                    'cambrioleur-euse' => [
                        'outils de bricoleur',
                        'pour les mécanismes',
                    ],
                    'ombre' => [
                        'kit de déguisement',
                    ],
                    'gouttiere' => [
                        'crampons',
                        'pitons',
                    ],
                ],
                'style_instruments' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_games' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_jobs' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
            ],
            'gains' => '4 points de maîtrise · 1 compétence · 1 capacité',
            'flavor' => 'Un nom, un visage, une porte. Ce n’est plus tout à fait toi.',
            'masteries' => [
                'Points' => 'Tu as 4 points. Une expertise nommée par ton style (2 points) si tu la veux, et des kits, des langues ou des jeux de ruelle pour le reste, 1 point chacun (quatre au plus). Pas de métier.',
            ],
            'style_masteries' => [
                'tire-laine' => [
                    'Compétence' => 'Tu en choisis une parmi Supercherie, Persuasion ou Perspicacité.',
                    'Langue' => 'Ton style met en avant une langue de plus, pour les marchés étrangers.',
                    'Expertise' => 'Escamotage ou Discrétion, si tu la maîtrises déjà.',
                ],
                'cambrioleur-euse' => [
                    'Compétence' => 'Tu en choisis une parmi Investigation, Arcanes ou Histoire.',
                    'Outil' => 'Ton style met en avant les outils de bricoleur, pour les mécanismes.',
                    'Expertise' => 'Investigation ou Discrétion, si tu la maîtrises déjà.',
                ],
                'ombre' => [
                    'Compétence' => 'Tu en choisis une parmi Discrétion, Perception ou Supercherie.',
                    'Outil' => 'Ton style met en avant le kit de déguisement.',
                    'Expertise' => 'Discrétion, si tu la maîtrises déjà.',
                ],
                'gouttiere' => [
                    'Compétence' => 'Tu en choisis une parmi Athlétisme, Acrobaties ou Survie.',
                    'Outil' => 'Ton style met en avant les crampons et les pitons.',
                    'Expertise' => 'Acrobaties ou Discrétion, si tu la maîtrises déjà.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Identité volée',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'duration' => '1 jour',
                    'is_magic' => false,
                    'effect' => 'Tu portes le nom et les papiers d’une personne que tu as vue. Une journée en ville. Tu as l’avantage en Supercherie contre qui ne la connaît pas vraiment. Quelqu’un qui connaît le visage a l’avantage pour te percer. Des papiers examinés de près : Investigation, DD 18. 3 PA depuis la réserve de Wakfu.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Une semaine',
                            'duration' => '1 semaine',
                            'effect' => 'Tu portes le nom et les papiers d’une personne que tu as vue. Une semaine en ville. Tu as l’avantage en Supercherie contre qui ne la connaît pas vraiment. Quelqu’un qui connaît le visage a l’avantage pour te percer. Des papiers examinés de près : Investigation, DD 18. 3 PA depuis la réserve de Wakfu.',
                        ],
                    ],
                ],
                [
                    'name' => 'Double fond',
                    'type' => $freeSlot,
                    'style' => 'tire-laine',
                    'pa' => '2',
                    'is_magic' => false,
                    'effect' => 'Tu caches un objet de la taille d’un livre sur toi ou dans un meuble. Une fouille banale le rate. Une fouille méthodique est un test d’Investigation opposé à ton Escamotage. Ça tient jusqu’à ce qu’on le trouve.',
                ],
                $link('Tromperie', 'choix', 'tire-laine'),
                [
                    'name' => 'Cache d’équipe',
                    'type' => $freeSlot,
                    'style' => 'cambrioleur-euse',
                    'pa' => '3',
                    'is_magic' => false,
                    'effect' => 'Tu poses une planque (un coffre, un trou, un grenier) que le groupe retrouve sans toi. Elle tient une semaine. Une magie qui cherche la trouve encore. Une à la fois.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Deux planques',
                            'effect' => 'Tu poses une planque (un coffre, un trou, un grenier) que le groupe retrouve sans toi. Elle tient une semaine. Une magie qui cherche la trouve encore. Deux à la fois, dans deux villes différentes si tu veux.',
                        ],
                    ],
                ],
                $link('Coffre secret', 'choix', 'cambrioleur-euse'),
                $link('Image majeure', 'choix', 'ombre'),
                $link('Modification de mémoire', 'choix', 'ombre'),
                $link('Vol', 'choix', 'gouttiere'),
                $link('Liberté de mouvement', 'choix', 'gouttiere'),
                $link('Modifier son apparence'),
            ],
        ],
        15 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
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
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_instruments' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_games' => [
                    'tire-laine' => [
                        'jeu de plus (dés',
                        'cartes',
                        'krosmaster',
                    ],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_jobs' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 aptitude · 1 capacité',
            'flavor' => 'On ferme la main. Il n’y a plus rien. Toi non plus.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Une expertise nommée par ton style (2 points), ou une compétence de ta liste et un kit, une langue ou un jeu, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'tire-laine' => [
                    'Compétence' => 'Une parmi Escamotage, Supercherie, Persuasion ou Perspicacité.',
                    'Expertise' => 'Escamotage, Supercherie ou Discrétion, si tu la maîtrises déjà.',
                    'Jeu' => 'Ton style met en avant un jeu de plus (dés, cartes, krosmaster).',
                ],
                'cambrioleur-euse' => [
                    'Compétence' => 'Une parmi Investigation, Escamotage, Perception ou Histoire.',
                    'Expertise' => 'Investigation, Escamotage ou Discrétion, si tu la maîtrises déjà.',
                ],
                'ombre' => [
                    'Compétence' => 'Une parmi Discrétion, Perception, Perspicacité ou Survie.',
                    'Expertise' => 'Discrétion ou Perception, si tu la maîtrises déjà.',
                ],
                'gouttiere' => [
                    'Compétence' => 'Une parmi Acrobaties, Athlétisme, Perception ou Survie.',
                    'Expertise' => 'Acrobaties, Athlétisme ou Discrétion, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Nom de guerre',
                    'type' => 'Contextuelle (milieu)',
                    'effect' => 'Dans les bas-fonds, on connaît ton surnom. Tu as l’avantage au premier test de Chance de la scène avec un·e receleur·euse, un passeur ou une bande. Hors de ce milieu, ton nom ne vaut rien.',
                ],
                [
                    'name' => 'Insaisissable',
                    'type' => 'Réactive (on t’attrape)',
                    'style' => 'tire-laine',
                    'effect' => 'La première fois dans la scène qu’on te saisit, qu’on t’entrave ou qu’on te coince, tu te libères sans action. Ça ne marche pas contre une magie qui t’immobilise vraiment, ni contre une cellule déjà fermée.',
                ],
                [
                    'name' => 'Patience du casseur',
                    'type' => 'Passive',
                    'style' => 'cambrioleur-euse',
                    'effect' => 'Quand tu prends dix fois le temps prévu sur une serrure, un piège ou un coffre, et que personne ne te presse, tu réussis sans test si c’est possible. Une serrure magique demande encore son test.',
                ],
                [
                    'name' => 'Nuque en alerte',
                    'type' => 'Passive',
                    'style' => 'ombre',
                    'effect' => 'Tu n’es jamais surpris·e tant que tu es conscient·e. Tu as l’avantage à l’initiative quand quelqu’un te veut du mal dans un rayon de 18 m, même caché.',
                ],
                [
                    'name' => 'Maître des toits',
                    'type' => 'Passive',
                    'style' => 'gouttiere',
                    'effect' => 'Sur les toits et les murs, tu te déplaces à vitesse normale et tu sautes deux fois plus loin. Dans une poursuite en hauteur, tu as l’avantage en Acrobaties et en Athlétisme.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Disparition',
                    'type' => $freeSlot,
                    'pa' => '4',
                    'duration' => '1 minute',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Pendant une minute, dans une ombre, une foule ou un décor chargé, tu ne laisses ni odeur, ni trace, ni bruit. En pleine lumière, sans rien autour, ça ne prend pas. On peut encore te percuter. Un regard magique qui voit à travers l’ombre te trouve. 4 PA depuis la réserve de Wakfu, une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Avec un allié',
                            'effect' => 'Pendant une minute, dans une ombre, une foule ou un décor chargé, toi et un allié qui te touche ne laissez ni odeur, ni trace, ni bruit. En pleine lumière, sans rien autour, ça ne prend pas. On peut encore vous percuter. Un regard magique qui voit à travers l’ombre vous trouve. 4 PA depuis la réserve de Wakfu, une fois par scène.',
                        ],
                    ],
                ],
                [
                    'name' => 'Réseau de receleurs',
                    'type' => $freeSlot,
                    'style' => 'tire-laine',
                    'pa' => '2',
                    'is_magic' => false,
                    'effect' => 'En ville, en une heure, tu trouves quelqu’un qui achète, cache ou échange un objet trop chaud. Tu as l’avantage au test de Chance. Le MJ fixe le prix et le risque. Ce n’est pas une boutique.',
                ],
                [
                    'name' => 'Alibi prêt',
                    'type' => $freeSlot,
                    'style' => 'tire-laine',
                    'pa' => '2',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Tu poses un alibi simple : j’étais là, on m’a vu. Tu as l’avantage en Supercherie pour cette version des faits. Une fois par jour.',
                ],
                $link('Réseau de receleurs', 'choix', 'cambrioleur-euse'),
                $link('Illusion programmée', 'choix', 'cambrioleur-euse'),
                $link('Alibi prêt', 'choix', 'ombre'),
                $link('Image projetée', 'choix', 'ombre'),
                $link('Trouver un chemin', 'choix', 'gouttiere'),
                $link('Fusion dans la pierre', 'choix', 'gouttiere'),
                $link('Vision suprême'),
            ],
        ],
        20 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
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
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_instruments' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_games' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
                'style_jobs' => [
                    'tire-laine' => [],
                    'cambrioleur-euse' => [],
                    'ombre' => [],
                    'gouttiere' => [],
                ],
            ],
            'gains' => '4 points : 2 achats parmi expertise, aptitude, capacité',
            'flavor' => 'Deux gestes de toujours, sans y penser. Le reste, tu l’as déjà volé.',
            'masteries' => [
                'Points' => 'Tu as 4 points et tu achètes deux des trois, 2 points chacun : une expertise nommée par ton style, une aptitude, une capacité.',
            ],
            'style_masteries' => [
                'tire-laine' => ['Expertise' => 'Escamotage, Supercherie ou Discrétion, déjà maîtrisée, pas encore en expertise.'],
                'cambrioleur-euse' => ['Expertise' => 'Investigation, Escamotage ou Discrétion, déjà maîtrisée, pas encore en expertise.'],
                'ombre' => ['Expertise' => 'Discrétion ou Perception, déjà maîtrisée, pas encore en expertise.'],
                'gouttiere' => ['Expertise' => 'Acrobaties, Athlétisme ou Discrétion, déjà maîtrisée, pas encore en expertise.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Introuvable',
                    'type' => 'Contextuelle (fouille)',
                    'effect' => 'Une fois par scène, une fouille banale sur toi ne trouve rien de ce que tu as choisi de garder. Une fouille magique, ou le fait de te déshabiller, trouve encore.',
                ],
                [
                    'name' => 'Main fantôme',
                    'type' => 'Passive',
                    'style' => 'tire-laine',
                    'effect' => 'Quand tu réussis un test d’Escamotage, la cible ne s’aperçoit du manque qu’à son prochain repos, sauf si quelqu’un le lui fait remarquer.',
                ],
                [
                    'name' => 'Serrurier de légende',
                    'type' => 'Passive',
                    'style' => 'cambrioleur-euse',
                    'effect' => 'Tu as l’avantage à tous les tests pour ouvrir une serrure ou désarmer un piège. Un piège non magique ne se déclenche jamais sur un échec de moins de 5.',
                ],
                [
                    'name' => 'Ni trace ni odeur',
                    'type' => 'Passive',
                    'style' => 'ombre',
                    'effect' => 'Tu ne laisses ni empreinte ni odeur quand tu marches. Pour te pister, il faut la magie, ou un test de Survie, DD 18, avec le désavantage.',
                ],
                [
                    'name' => 'Par-dessus la ville',
                    'type' => 'Contextuelle (poursuite)',
                    'style' => 'gouttiere',
                    'effect' => 'En ville, dans une poursuite, tu passes toujours par les toits. Ceux qui ne grimpent pas aussi vite que toi te perdent à la fin de la scène, sauf par la magie.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Coup du siècle',
                    'type' => $freeSlot,
                    'pa' => '6',
                    'casting_time' => '1 heure',
                    'time_before_use_again' => '1×/mois',
                    'is_magic' => false,
                    'effect' => 'Une fois par mois, tu ouvres une porte qui ne devrait pas : une chambre forte, une salle close, un coffre dont on parle. Une heure de préparation, 6 PA depuis la réserve de Wakfu. Le MJ pose le prix. Jamais un souhait.',
                ],
                $link('Arrêt du temps', 'choix', 'tire-laine'),
                $link('Métamorphose', 'choix', 'tire-laine'),
                [
                    'name' => 'Trou de souris',
                    'type' => $freeSlot,
                    'style' => 'cambrioleur-euse',
                    'pa' => '6',
                    'duration' => '8 heures',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu déplies un réduit pour huit heures : deux couchages, une sortie. On ne le trouve pas de l’extérieur sans magie. Rien de ce qu’il contient ne reste quand il se referme. Une fois par jour.',
                ],
                $link('Excavation', 'choix', 'cambrioleur-euse'),
                $link('Trou de souris', 'choix', 'ombre'),
                $link('Esprit impénétrable', 'choix', 'ombre'),
                $link('Téléportation', 'choix', 'gouttiere'),
                $link('Changement de forme', 'choix', 'gouttiere'),
                $link('Apparence trompeuse'),
            ],
        ],
    ],
];
