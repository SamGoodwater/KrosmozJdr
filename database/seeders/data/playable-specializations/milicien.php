<?php

declare(strict_types=1);

/**
 * Fiche jouable de spécialisation : le Milicien·ne, fiche au barème 2.4.6.
 *
 * Signature : Formation tactique, imposée au niveau 1 (capacity_pick 2 : Formation tactique + une au choix).
 * Dès le niveau 3, chaque cité (Bonta, Brâkmar, Astrub, Amakna) a ses maîtrises, ses capacités et ses aptitudes ;
 * les gestes de milice montent par paliers (`degrees`). Les capacités D&D sont des liens catalogue.
 *
 * Écarts au barème, et ce qu’ils compensent :
 * - Pas de métier ni d’instrument : la milice n’est pas un atelier. Le pot outils de ronde / langues / jeux de
 *   garnison les remplace au même coût (1 pt), et la marge de trois outils du niveau 1 est ouverte en entier.
 * - Pas de rituel : aucune cité n’est magique.
 * - Expertise : Perception pour toutes les cités dès le niveau 9 ; au 15 et au 20, une compétence de la cité en plus.
 * - Aucun geste de combat offensif : les ordres déplacent, protègent ou gênent, ils ne donnent ni attaque ni bonus
 *   d’attaque. Choc des titans est retiré des listes (avantage aux attaques).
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
    'name' => 'Milicien·ne',
    'importPageSlug' => 'import-specialization-milicien-ne',
    'importPageTitle' => 'Spécialisation Milicien·ne',
    'sectionSlugPrefix' => 'import-milicien-ne',
    'shortDescription' => 'Spécialisation axée sur l’ordre, la protection et le combat structuré.',
    'description' => 'Tu as appris à tenir une ligne, à lire une rue, à faire tenir les autres. Milice de Bonta, patrouille de Brâkmar, garde de village : on te reconnaît à la façon dont tu occupes l’espace.',
    'identity' => 'En tant que Milicien·ne, tu n’es pas un Iop de plus. Tu es celui ou celle qui fait tenir le groupe : un ordre, un geste, une épaule contre l’épaule. On te cherche quand ça déborde, pas seulement quand ça frappe.',
    'focus' => 'Ordre, protection, combat structuré, rues et remparts',
    'characteristics' => 'Force ou Agilité (principale). Constitution pour tenir la ligne.',
    'idealFor' => 'Iop, Sacrieur, Féca, Pandawa ; tout combattant qui veut un métier hors du duel.',
    'difference' => 'Le Milicien·ne n’est pas un 13ᵉ sort de classe, ni un tank automatique. Tes capacités servent à tenir, à ranger, à faire tenir les autres. Tu ne remplaces pas le Dévot pour soigner, ni le Voleur pour filer.',
    'synergies' => [
        'Iop' => 'Le fer et la discipline : la classe frappe, toi tu fais tenir la ligne autour.',
        'Féca' => 'Boucliers et ligne : tu tiens, on ne passe pas.',
        'Sacrieur' => 'La douleur partagée devient un ordre, pas un chaos.',
        'Pandawa' => 'Le corps-à-corps qui pousse, porte et ramène.',
    ],
    'progression' => [
        1 => ['6 points de maîtrise', '2 compétences', '1 kit (insigne)', '1 sauvegarde (Force)', '1 aptitude', 'Formation tactique + 1 capacité'],
        3 => ['3 points de maîtrise', 'Style', '2ᵉ sauvegarde (style)', '1 capacité'],
        6 => ['2 points de maîtrise', '1 compétence', '1 aptitude', '2 capacités'],
        9 => ['2 points de maîtrise', 'Expertise possible', '1 aptitude', '1 capacité'],
        12 => ['4 points de maîtrise', '1 compétence', '1 capacité'],
        15 => ['2 points de maîtrise', '1 aptitude', '1 capacité'],
        20 => ['4 points : 2 achats parmi expertise, aptitude, capacité'],
    ],
    'styles_at' => 3,
    'styles' => [
        'bonta' => [
            'name' => 'Bonta',
            'blurb' => 'Les remparts sont blancs. Tu ouvres le passage, tu couvres la foule, tu fais les choses dans l’ordre.',
            'save' => 'la Sagesse',
            'ritual' => null,
        ],
        'brakmar' => [
            'name' => 'Brâkmar',
            'blurb' => 'Les rues sont noires. On ne discute pas longtemps. Tu pousses, tu encaisses, tu dégages.',
            'save' => 'la Vitalité',
            'ritual' => null,
        ],
        'astrub' => [
            'name' => 'Astrub',
            'blurb' => 'Entre les deux cités, l’insigne est neutre. Tu lis la ruelle avant le coup, et tu cours plus vite que la rumeur.',
            'save' => 'l’Agilité',
            'ritual' => null,
        ],
        'amakna' => [
            'name' => 'Amakna',
            'blurb' => 'Le bourg, le chemin, la place. Tu connais chaque porte, et c’est toi qui écris le rapport.',
            'save' => 'l’Intelligence',
            'ritual' => null,
        ],
    ],
    'levels' => [
        1 => [
            'offers' => [
                'skills' => [
                    'athletics_mastery',
                    'insight_mastery',
                    'intimidation_mastery',
                    'perception_mastery',
                    'persuasion_mastery',
                ],
                'save' => 'save_strength_mastery',
                'style_skills' => [],
                'style_saves' => [],
                'languages_open' => true,
                'tools' => [
                    'menottes',
                    'corde',
                    'sifflet',
                    'lanternon',
                    'cor de ronde',
                ],
                'granted_tools' => [
                    'ton insigne',
                ],
                'instruments' => [],
                'games' => [
                    'dés',
                    'osselets de garnison',
                ],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [],
                'style_instruments' => [],
                'style_games' => [],
                'style_jobs' => [],
            ],
            'gains' => '6 points de maîtrise · 2 compétences · 1 kit (insigne) · 1 sauvegarde (Force) · 1 aptitude · Formation tactique + 1 capacité',
            'flavor' => 'On te donne un insigne, ou tu t’en fabriques un. Le premier geste, c’est de faire tenir deux personnes au même endroit.',
            'masteries' => [
                'Points' => 'Tu as 6 points. Tu les dépenses en outils de ronde (jusqu’à trois de plus), en langues (jusqu’à deux) et en jeux de garnison (jusqu’à deux), 1 point chacun. Pas de métier ni d’instrument : la milice n’est pas un atelier.',
                'Langues' => 'Tu parles le commun, comme tout le monde.',
                'Outils' => 'Le premier kit t’est offert : ton insigne. Tu peux en choisir d’autres parmi : des menottes, une corde, un sifflet, un lanternon, un cor de ronde.',
                'Jeux' => 'Tu peux maîtriser les dés ou les osselets de garnison.',
                'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Force.',
                'Compétences' => 'Tu en choisis deux parmi : Athlétisme, Intimidation, Perception, Perspicacité, Persuasion.',
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Meneur repéré',
                    'type' => 'Contextuelle (foule)',
                    'effect' => 'Dans une foule, une émeute ou une bande, tu repères qui mène et qui suit. Tu as l’avantage aux tests de Perspicacité pour savoir qui donne le ton, et qui lâchera le premier.',
                ],
                [
                    'name' => 'Réveil de caserne',
                    'type' => 'Passive',
                    'effect' => 'Tu dors en armure sans gâcher ton repos. Un bruit anormal à 9 m te réveille, et tu es debout, équipé·e, avant qu’on ait fini d’entrer.',
                ],
                [
                    'name' => 'Fouille réglementaire',
                    'type' => 'Passive',
                    'effect' => 'Quand tu fouilles une personne, une pièce ou une charrette, tu y passes moitié moins de temps. Tu as l’avantage en Investigation pour trouver une cachette non magique.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Formation tactique',
                    'type' => $guaranteed,
                    'pa' => '1',
                    'effect' => 'Une fois par scène, tu places jusqu’à deux alliés adjacents : chacun gagne +1 CA jusqu’à son prochain tour, ou se décale de 1,5 m sans s’exposer.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Trois alliés',
                            'effect' => 'Une fois par scène, tu places jusqu’à trois alliés adjacents : chacun gagne +1 CA jusqu’à son prochain tour, ou se décale de 1,5 m sans s’exposer.',
                        ],
                        [
                            'required_level' => 15,
                            'note' => 'Jusqu’à la fin de ton prochain tour',
                            'effect' => 'Une fois par scène, tu places jusqu’à trois alliés adjacents : chacun gagne +1 CA jusqu’à la fin de ton prochain tour, ou se décale de 1,5 m sans s’exposer.',
                        ],
                    ],
                ],
                $link('Alarme'),
                $link('Assistance'),
                $link('Lumière'),
                $link('Message'),
            ],
        ],
        3 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'bonta' => [
                        'history_mastery',
                        'insight_mastery',
                        'persuasion_mastery',
                    ],
                    'brakmar' => [
                        'athletics_mastery',
                        'intimidation_mastery',
                        'survival_mastery',
                    ],
                    'astrub' => [
                        'investigation_mastery',
                        'perception_mastery',
                        'stealth_mastery',
                    ],
                    'amakna' => [
                        'history_mastery',
                        'insight_mastery',
                        'investigation_mastery',
                    ],
                ],
                'style_saves' => [
                    'bonta' => 'save_wisdom_mastery',
                    'brakmar' => 'save_vitality_mastery',
                    'astrub' => 'save_agility_mastery',
                    'amakna' => 'save_intelligence_mastery',
                ],
                'languages_open' => true,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [
                    'bonta' => [
                        'sifflet',
                        'lanternon',
                    ],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [
                        'corde',
                        'cor de ronde',
                    ],
                ],
                'style_instruments' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_games' => [
                    'bonta' => [],
                    'brakmar' => [
                        'dés',
                        'osselets de garnison',
                    ],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_jobs' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
            ],
            'gains' => '3 points de maîtrise · Style · 2ᵉ sauvegarde (style) · 1 capacité',
            'flavor' => 'On ne te laisse plus seul·e au premier rang. Tu choisis ta cité, et quelqu’un se colle à toi.',
            'unlock_style' => true,
            'masteries' => [
                'Points' => 'Tu as 3 points. Jusqu’à deux compétences (liste du niveau 1 et celle de ta cité), 1 point chacune. Le reste en outils de ronde, langues ou jeux de garnison, 1 point chacun.',
                'Style' => 'Tu choisis Bonta, Brâkmar, Astrub ou Amakna : la cité où tu as appris à tenir une rue. Le choix est définitif.',
            ],
            'style_masteries' => [
                'bonta' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Sagesse.',
                    'Compétences' => 'Ta liste ajoute Persuasion, Perspicacité et Histoire.',
                    'Outil' => 'Ta cité met en avant le sifflet et le lanternon.',
                ],
                'brakmar' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Vitalité.',
                    'Compétences' => 'Ta liste ajoute Intimidation, Athlétisme et Survie.',
                    'Jeu' => 'Ta cité met en avant les dés et les osselets de garnison.',
                ],
                'astrub' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Agilité.',
                    'Compétences' => 'Ta liste ajoute Perception, Discrétion et Investigation.',
                    'Langue' => 'Ta cité met en avant une langue entendue sur le marché d’Astrub.',
                ],
                'amakna' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Intelligence.',
                    'Compétences' => 'Ta liste ajoute Histoire, Investigation et Perspicacité.',
                    'Outil' => 'Ta cité met en avant la corde et le cor de ronde.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Tenir la ligne',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'duration' => 'Une scène',
                    'effect' => 'Toi et un allié adjacent : on ne peut pas vous déplacer de force tant que vous restez côte à côte. Ça dure la scène.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Deux alliés',
                            'effect' => 'Toi et jusqu’à deux alliés adjacents : on ne peut pas vous déplacer de force tant que vous restez côte à côte. Ça dure la scène.',
                        ],
                        [
                            'required_level' => 15,
                            'note' => 'Ni à terre',
                            'effect' => 'Toi et jusqu’à deux alliés adjacents : on ne peut ni vous déplacer de force, ni vous jeter à terre, tant que vous restez côte à côte. Ça dure la scène.',
                        ],
                    ],
                ],
                [
                    'name' => 'Cri de ralliement',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'effect' => 'Un cri net. Un allié à 9 m qui est à terre, apeuré ou figé relance son jet, ou se relève. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Deux alliés',
                            'effect' => 'Un cri net. Jusqu’à deux alliés à 9 m qui sont à terre, apeurés ou figés relancent leur jet, ou se relèvent. Une fois par scène.',
                        ],
                    ],
                ],
                [
                    'name' => 'Garde rapprochée',
                    'type' => $freeSlot,
                    'style' => 'bonta',
                    'pa' => '1',
                    'effect' => 'Tu désignes un allié adjacent. Jusqu’à la fin de ton prochain tour, tu peux choisir de devenir la cible des attaques qui le visent. Pas de cumul.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Allié à 3 m',
                            'effect' => 'Tu désignes un allié à 3 m ou moins. Jusqu’à la fin de ton prochain tour, tu peux choisir de devenir la cible des attaques qui le visent. Pas de cumul.',
                        ],
                    ],
                ],
                $link('Sanctuaire', $freeSlot, 'bonta'),
                [
                    'name' => 'Garde du seuil',
                    'type' => $freeSlot,
                    'style' => 'brakmar',
                    'pa' => '1',
                    'effect' => 'Tu bloques une porte, un passage de 1,5 m ou un allié au sol. Tant que tu ne bouges pas, la première créature qui veut passer à travers toi s’arrête. Tenir ne coûte rien.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Deux créatures',
                            'effect' => 'Tu bloques une porte, un passage de 1,5 m ou un allié au sol. Tant que tu ne bouges pas, les deux premières créatures qui veulent passer à travers toi s’arrêtent. Tenir ne coûte rien.',
                        ],
                    ],
                ],
                [
                    'name' => 'Épaule contre épaule',
                    'type' => $freeSlot,
                    'style' => 'brakmar',
                    'pa' => '1',
                    'effect' => 'Un allié adjacent gagne +1 à ses jets de sauvegarde tant qu’il reste collé à toi. Hors combat : la scène. En combat : jusqu’à ton prochain tour.',
                ],
                $link('Connais ta cible', $freeSlot, 'astrub'),
                $link('Passage sans trace', $freeSlot, 'astrub'),
                [
                    'name' => 'Menottes de fortune',
                    'type' => $freeSlot,
                    'style' => 'amakna',
                    'pa' => '2',
                    'effect' => 'Sur une créature déjà maîtrisée, ou consentante, tu entraves les mains ou les pieds. Hors combat : une minute. En combat, elle résiste par un test d’Athlétisme contre le tien. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Évasion DD 18',
                            'effect' => 'Sur une créature déjà maîtrisée, ou consentante, tu entraves les mains ou les pieds. Hors combat : une minute. En combat, elle résiste par un test d’Athlétisme contre le tien. Pour se libérer ensuite : Escamotage ou Athlétisme, DD 18. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Localiser un objet', $freeSlot, 'amakna'),
            ],
        ],
        6 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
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
                    'bonta' => [
                        'sifflet',
                        'lanternon',
                    ],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [
                        'corde',
                        'cor de ronde',
                    ],
                ],
                'style_instruments' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_games' => [
                    'bonta' => [],
                    'brakmar' => [
                        'jeu de garnison (dés',
                        'osselets',
                    ],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_jobs' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 compétence · 1 aptitude · 2 capacités',
            'flavor' => 'La peur, tu la connais. Tu ne la laisses plus décider.',
            'masteries' => [
                'Points' => 'Tu as 2 points : deux maîtrises parmi outils de ronde, langues et jeux de garnison, 1 point chacune. Pas de métier.',
            ],
            'style_masteries' => [
                'bonta' => [
                    'Compétence' => 'Tu en choisis une parmi Persuasion, Perspicacité ou Histoire.',
                    'Outil' => 'Ta cité met en avant le sifflet et le lanternon.',
                ],
                'brakmar' => [
                    'Compétence' => 'Tu en choisis une parmi Intimidation, Athlétisme ou Survie.',
                    'Jeu' => 'Ta cité met en avant un jeu de garnison (dés, osselets).',
                ],
                'astrub' => [
                    'Compétence' => 'Tu en choisis une parmi Perception, Discrétion ou Investigation.',
                    'Langue' => 'Ta cité met en avant une langue entendue sur le marché d’Astrub.',
                ],
                'amakna' => [
                    'Compétence' => 'Tu en choisis une parmi Histoire, Investigation ou Perspicacité.',
                    'Outil' => 'Ta cité met en avant la corde et le cor de ronde.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Voix de caserne',
                    'type' => 'Passive',
                    'effect' => 'Ta voix porte à 90 m, même dans le vacarme d’un combat ou d’une foule. Un ordre simple que tu cries (halte, à terre, par ici) est entendu et compris par tes alliés sans test.',
                ],
                [
                    'name' => 'Frères d’armes',
                    'type' => 'Contextuelle (allié adjacent)',
                    'style' => 'bonta',
                    'effect' => 'Quand un allié adjacent réussit un jet de sauvegarde ou un test de caractéristique, tu as l’avantage à ton prochain jet du même type, jusqu’à la fin de ton prochain tour. Pas de cumul.',
                ],
                [
                    'name' => 'Cuir de Brâkmar',
                    'type' => 'Passive',
                    'style' => 'brakmar',
                    'reuse' => '1×/scène',
                    'effect' => 'La première fois de la scène que tu tombes sous la moitié de tes PV, tu gagnes des PV temporaires égaux à ton niveau.',
                ],
                [
                    'name' => 'Œil de la ruelle',
                    'type' => 'Contextuelle (ville, foule)',
                    'style' => 'astrub',
                    'effect' => 'En ville ou dans une foule, tu as l’avantage aux tests de Perception pour repérer qui te suit, une main dans une poche ou une arme cachée.',
                ],
                [
                    'name' => 'Main courante',
                    'type' => 'Passive',
                    'style' => 'amakna',
                    'effect' => 'Tu tiens un carnet de ronde. Un nom, un visage ou une date que tu y as noté te revient sans jet. Tu as l’avantage aux tests d’Histoire et d’Investigation sur un lieu où tu as fait la ronde.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Discipline',
                    'type' => $freeSlot,
                    'pa' => '2',
                    'effect' => 'Toi et les alliés qui t’entendent à 9 m : avantage aux jets contre la peur et le charme jusqu’à la fin de la scène. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Portée 18 m',
                            'effect' => 'Toi et les alliés qui t’entendent à 18 m : avantage aux jets contre la peur et le charme jusqu’à la fin de la scène. Une fois par scène.',
                        ],
                        [
                            'required_level' => 20,
                            'note' => 'Fin de l’effet en cours',
                            'effect' => 'Toi et les alliés qui t’entendent à 18 m : une peur ou un charme en cours prend fin, puis avantage aux jets contre la peur et le charme jusqu’à la fin de la scène. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Détection des pensées'),
                $link('Aide', $freeSlot, 'bonta'),
                $link('Apaisement des émotions', $freeSlot, 'bonta'),
                $link('Bourrasque', $freeSlot, 'brakmar'),
                $link('Injonction', $freeSlot, 'brakmar'),
                [
                    'name' => 'Ronde',
                    'type' => $freeSlot,
                    'style' => 'astrub',
                    'pa' => '1',
                    'effect' => 'Hors combat, en dix minutes, tu lis une rue, une caserne ou un camp. Tu repars avec une issue, une sentinelle ou un détail qui cloche. S’il n’y a rien, le MJ le dit.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Une minute, deux détails',
                            'effect' => 'Hors combat, en une minute, tu lis une rue, une caserne ou un camp. Tu repars avec deux choses parmi : une issue, une sentinelle, un détail qui cloche. S’il n’y a rien, le MJ le dit.',
                        ],
                    ],
                ],
                $link('Voir l\'invisible', $freeSlot, 'astrub'),
                [
                    'name' => 'Appel de la ronde',
                    'type' => $freeSlot,
                    'style' => 'amakna',
                    'pa' => '1',
                    'time_before_use_again' => '1 jour',
                    'effect' => 'En dix minutes, dans un bourg, une ville ou une caserne, tu fais venir une patrouille ou un garde s’il en existe. En Amakna, c’est souvent le voisin, avec ce qu’il a sous la main. Une fois par jour. Le MJ dit s’il n’y a personne.',
                ],
                $link('Zone de vérité', $freeSlot, 'amakna'),
            ],
        ],
        9 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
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
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_instruments' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_games' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_jobs' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · expertise possible · 1 aptitude · 1 capacité',
            'flavor' => 'On t’écoute avant de frapper. Parfois ça suffit.',
            'masteries' => [
                'Points' => 'Tu as 2 points. L’expertise en Perception (2 points), si tu la maîtrises déjà. Sinon une compétence de ta liste et un outil, une langue ou un jeu, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'bonta' => [
                    'Compétence' => 'Une parmi Persuasion, Perspicacité ou Histoire.',
                    'Expertise' => 'Perception, si tu la maîtrises déjà.',
                ],
                'brakmar' => [
                    'Compétence' => 'Une parmi Intimidation, Athlétisme ou Survie.',
                    'Expertise' => 'Perception, si tu la maîtrises déjà.',
                ],
                'astrub' => [
                    'Compétence' => 'Une parmi Discrétion, Investigation ou Acrobaties.',
                    'Expertise' => 'Perception, si tu la maîtrises déjà.',
                ],
                'amakna' => [
                    'Compétence' => 'Une parmi Histoire, Investigation ou Nature.',
                    'Expertise' => 'Perception, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Nerfs d’acier',
                    'type' => 'Réactive (peur ou charme)',
                    'reuse' => '1×/scène',
                    'effect' => 'Quand tu es effrayé·e ou charmé·e, tu peux y mettre fin au début de ton tour, sans action. Une fois par scène.',
                ],
                [
                    'name' => 'Position d’autorité',
                    'type' => 'Contextuelle (ordre public)',
                    'style' => 'bonta',
                    'effect' => 'Face à des gardes, une milice ou une foule qui reconnaît ton insigne, tu as l’avantage au premier test de la scène pour faire tenir un ordre simple : halte, passage ou dégager.',
                ],
                [
                    'name' => 'Tête dure',
                    'type' => 'Réactive (sauvegarde ratée)',
                    'style' => 'brakmar',
                    'reuse' => '1×/scène',
                    'effect' => 'Quand tu rates un jet de sauvegarde de Force ou de Vitalité, tu le relances. Tu gardes le second.',
                ],
                [
                    'name' => 'Insigne levé',
                    'type' => 'Contextuelle (milice, garde, troupe)',
                    'style' => 'astrub',
                    'effect' => 'Ton insigne d’Astrub passe partout. Face à une milice de Bonta, une patrouille de Brâkmar ou une troupe neutre, tu as l’avantage au premier test de la scène pour faire ouvrir, céder ou patienter.',
                ],
                [
                    'name' => 'Témoin fiable',
                    'type' => 'Contextuelle (enquête)',
                    'style' => 'amakna',
                    'reuse' => '1×/jour',
                    'effect' => 'Devant un bailli, une milice ou un chef de village, tu as l’avantage pour faire accepter ton rapport. Une fois par jour, tu reviens sur une scène vue de tes yeux : le MJ te donne un détail que tu avais noté sans y penser.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Commandement',
                    'type' => $freeSlot,
                    'pa' => '2',
                    'effect' => 'Un allié à 9 m agit tout de suite : un déplacement sans s’exposer, se relever, ou une capacité qu’il connaît déjà (pas un sort de classe), à son coût à lui. Une fois par tour. Ce n’est pas un tour de plus pour toi.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Portée 18 m',
                            'effect' => 'Un allié à 18 m agit tout de suite : un déplacement sans s’exposer, se relever, ou une capacité qu’il connaît déjà (pas un sort de classe), à son coût à lui. Une fois par tour. Ce n’est pas un tour de plus pour toi.',
                        ],
                    ],
                ],
                $link('Cercle magique'),
                $link('Bouclier de la foi', $freeSlot, 'bonta'),
                [
                    'name' => 'Ordre de couvrir',
                    'type' => $freeSlot,
                    'style' => 'bonta',
                    'pa' => '2',
                    'effect' => 'Jusqu’à trois alliés qui t’entendent à 9 m gagnent +1 à leurs jets de sauvegarde jusqu’à la fin de ton prochain tour. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => '+2',
                            'effect' => 'Jusqu’à trois alliés qui t’entendent à 9 m gagnent +2 à leurs jets de sauvegarde jusqu’à la fin de ton prochain tour. Une fois par scène.',
                        ],
                    ],
                ],
                [
                    'name' => 'Ordre de pousser',
                    'type' => $freeSlot,
                    'style' => 'brakmar',
                    'pa' => '2',
                    'effect' => 'Un allié qui t’entend à 9 m pousse tout de suite une créature adjacente de 1,5 m, ou a l’avantage à son prochain test d’Athlétisme. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Deux alliés, 3 m',
                            'effect' => 'Jusqu’à deux alliés qui t’entendent à 9 m poussent chacun tout de suite une créature adjacente de 3 m, ou ont l’avantage à leur prochain test d’Athlétisme. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Cécité/Surdité', $freeSlot, 'brakmar'),
                [
                    'name' => 'Ordre de filer',
                    'type' => $freeSlot,
                    'style' => 'astrub',
                    'pa' => '2',
                    'effect' => 'Jusqu’à trois alliés qui t’entendent à 9 m se décalent tout de suite de 3 m sans s’exposer à une attaque. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => '5 m',
                            'effect' => 'Jusqu’à trois alliés qui t’entendent à 9 m se décalent tout de suite de 5 m sans s’exposer à une attaque. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Localiser une créature', $freeSlot, 'astrub'),
                [
                    'name' => 'Cordon de rue',
                    'type' => $freeSlot,
                    'style' => 'amakna',
                    'pa' => '1',
                    'duration' => 'Une scène',
                    'effect' => 'Tu fermes un passage de 1,5 m, ou une porte. Les passants s’arrêtent. Pour forcer le cordon : test d’Athlétisme contre le tien. Ça dure la scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Deux passages',
                            'effect' => 'Tu fermes deux passages de 1,5 m, ou deux portes, que tu vois. Les passants s’arrêtent. Pour forcer le cordon : test d’Athlétisme contre le tien. Ça dure la scène.',
                        ],
                    ],
                ],
                $link('Verrou magique', $freeSlot, 'amakna'),
            ],
        ],
        12 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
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
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_instruments' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_games' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_jobs' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
            ],
            'gains' => '4 points de maîtrise · 1 compétence · 1 capacité',
            'flavor' => 'Trois boucliers valent une muraille, si quelqu’un compte les pas.',
            'masteries' => [
                'Points' => 'Tu as 4 points. L’expertise en Perception (2 points) si tu ne l’as pas encore, et des outils de ronde, des langues ou des jeux de garnison pour le reste, 1 point chacun (quatre au plus). Pas de métier.',
            ],
            'style_masteries' => [
                'bonta' => [
                    'Compétence' => 'Tu en choisis une parmi Persuasion, Perspicacité, Histoire ou Médecine.',
                    'Expertise' => 'Perception, si tu la maîtrises déjà.',
                ],
                'brakmar' => [
                    'Compétence' => 'Tu en choisis une parmi Intimidation, Athlétisme ou Survie.',
                    'Expertise' => 'Perception, si tu la maîtrises déjà.',
                ],
                'astrub' => [
                    'Compétence' => 'Tu en choisis une parmi Perception, Discrétion, Investigation ou Acrobaties.',
                    'Expertise' => 'Perception, si tu la maîtrises déjà.',
                ],
                'amakna' => [
                    'Compétence' => 'Tu en choisis une parmi Histoire, Investigation, Perspicacité ou Nature.',
                    'Expertise' => 'Perception, si tu la maîtrises déjà.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Phalange',
                    'type' => $freeSlot,
                    'pa' => '2',
                    'effect' => 'Toi et jusqu’à deux alliés adjacents : +1 CA, et on ne peut pas vous séparer de force, jusqu’à la fin de ton prochain tour. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Trois alliés',
                            'effect' => 'Toi et jusqu’à trois alliés adjacents : +1 CA, et on ne peut pas vous séparer de force, jusqu’à la fin de ton prochain tour. Une fois par scène.',
                        ],
                        [
                            'required_level' => 20,
                            'note' => '+2 CA',
                            'effect' => 'Toi et jusqu’à trois alliés adjacents : +2 CA, et on ne peut pas vous séparer de force, jusqu’à la fin de ton prochain tour. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Lien télépathique'),
                [
                    'name' => 'Rempart vivant',
                    'type' => $freeSlot,
                    'style' => 'bonta',
                    'pa' => '1',
                    'effect' => 'En réaction, tu prends à sa place les dégâts d’une attaque ou d’une zone qui touche un allié adjacent. Tu peux encore tomber. Une fois par tour.',
                ],
                $link('Protection contre la mort', $freeSlot, 'bonta'),
                $link('Rempart vivant', $freeSlot, 'brakmar'),
                $link('Liberté de mouvement', $freeSlot, 'brakmar'),
                [
                    'name' => 'Recul ordonné',
                    'type' => $freeSlot,
                    'style' => 'astrub',
                    'pa' => '2',
                    'effect' => 'Toi et jusqu’à deux alliés adjacents reculez de 3 m sans vous exposer à une attaque. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Tout le groupe, 5 m',
                            'effect' => 'Toi et les alliés qui t’entendent à 9 m reculez de 5 m sans vous exposer à une attaque. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Clairvoyance', $freeSlot, 'astrub'),
                $link('Scrutation', $freeSlot, 'amakna'),
                $link('Envoi de message', $freeSlot, 'amakna'),
            ],
        ],
        15 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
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
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_instruments' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_games' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_jobs' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 aptitude · 1 capacité',
            'flavor' => 'Un mot, et la troupe part. Un autre, et elle s’arrête.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Une expertise nommée par ta cité (2 points), ou une compétence de ta liste et un outil, une langue ou un jeu, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'bonta' => [
                    'Compétence' => 'Une parmi Persuasion, Perspicacité, Histoire ou Médecine.',
                    'Expertise' => 'Perception ou Persuasion, si tu la maîtrises déjà.',
                ],
                'brakmar' => [
                    'Compétence' => 'Une parmi Intimidation, Athlétisme ou Survie.',
                    'Expertise' => 'Perception ou Intimidation, si tu la maîtrises déjà.',
                ],
                'astrub' => [
                    'Compétence' => 'Une parmi Perception, Discrétion, Investigation ou Acrobaties.',
                    'Expertise' => 'Perception ou Investigation, si tu la maîtrises déjà.',
                ],
                'amakna' => [
                    'Compétence' => 'Une parmi Histoire, Investigation, Perspicacité ou Nature.',
                    'Expertise' => 'Perception ou Histoire, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Usages de garnison',
                    'type' => 'Contextuelle (ville inconnue)',
                    'effect' => 'Dans une ville que tu ne connais pas, en une heure, tu sais où est la caserne, qui commande la garde, et quelles armes on a le droit de porter dans la rue. Les gardes te parlent comme à un·e collègue.',
                ],
                [
                    'name' => 'Bouclier blanc',
                    'type' => 'Réactive (coup critique sur un allié adjacent)',
                    'style' => 'bonta',
                    'reuse' => '1×/scène',
                    'effect' => 'Quand un allié adjacent subit un coup critique, le critique devient une attaque normale.',
                ],
                [
                    'name' => 'Increvable',
                    'type' => 'Réactive (tu tombes à 0 PV)',
                    'style' => 'brakmar',
                    'reuse' => '1×/jour',
                    'effect' => 'Quand tu tombes à 0 PV sans mourir sur le coup, tu restes à 1 PV. Tu as l’avantage à ton prochain jet de sauvegarde ou d’Intimidation.',
                ],
                [
                    'name' => 'Coin de l’œil',
                    'type' => 'Passive',
                    'style' => 'astrub',
                    'effect' => 'Tu ne peux pas être surpris tant que tu es conscient. En ville, les tests de Discrétion pour se cacher de toi ont un désavantage.',
                ],
                [
                    'name' => 'Général',
                    'type' => 'Passive',
                    'style' => 'amakna',
                    'effect' => 'Au premier tour d’un combat que tu as vu venir, tes alliés à 9 m ne peuvent pas être surpris, et ils gagnent +1 à leur initiative. Hors combat, tu as l’avantage pour poser un plan de dix minutes.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Ordre de charge',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'effect' => 'Jusqu’à trois alliés qui t’entendent à 9 m avancent tout de suite de 5 m vers un point que tu nommes, sans s’exposer à une attaque. Ce n’est pas une attaque : chacun garde son tour. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Cinq alliés',
                            'effect' => 'Jusqu’à cinq alliés qui t’entendent à 9 m avancent tout de suite de 5 m vers un point que tu nommes, sans s’exposer à une attaque. Ce n’est pas une attaque : chacun garde son tour. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Interdiction'),
                [
                    'name' => 'Ralliement',
                    'type' => $freeSlot,
                    'style' => 'bonta',
                    'pa' => '2',
                    'effect' => 'Les alliés qui t’entendent à 9 m sortent d’une peur, d’un charme ou d’un étourdissement mineur, et reprennent 1d4 PV. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => '2d4 PV',
                            'effect' => 'Les alliés qui t’entendent à 9 m sortent d’une peur, d’un charme ou d’un étourdissement mineur, et reprennent 2d4 PV. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Lueur d\'espoir', $freeSlot, 'bonta'),
                [
                    'name' => 'Hallali',
                    'type' => $freeSlot,
                    'style' => 'brakmar',
                    'pa' => '2',
                    'effect' => 'Tu désignes une créature que tu vois. Jusqu’à la fin de ton prochain tour, elle ne peut pas se cacher de toi ni des alliés qui t’entendent à 9 m, et sa vitesse est réduite de moitié tant que l’un de vous est à 1,5 m d’elle. Une fois par scène.',
                ],
                $link('Banissement', $freeSlot, 'brakmar'),
                $link('Trouver un chemin', $freeSlot, 'astrub'),
                $link('Vision suprême', $freeSlot, 'astrub'),
                [
                    'name' => 'Veille partagée',
                    'type' => $freeSlot,
                    'style' => 'amakna',
                    'pa' => '4',
                    'effect' => 'Quand tu poses un camp, une veille est tenue sans fatigue. Le groupe ne peut pas être surpris tant que tu es éveillé·e, jusqu’au prochain repos.',
                ],
                $link('Protections et sceaux', $freeSlot, 'amakna'),
            ],
        ],
        20 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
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
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_instruments' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_games' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
                'style_jobs' => [
                    'bonta' => [],
                    'brakmar' => [],
                    'astrub' => [],
                    'amakna' => [],
                ],
            ],
            'gains' => '4 points : 2 achats parmi expertise, aptitude, capacité',
            'flavor' => 'La dernière ligne, c’est toi. Après, il n’y a plus de ville.',
            'masteries' => [
                'Points' => 'Tu as 4 points et tu achètes deux des trois, 2 points chacun : une expertise nommée par ta cité, une aptitude, une capacité.',
            ],
            'style_masteries' => [
                'bonta' => ['Expertise' => 'Perception, Persuasion ou Perspicacité, déjà maîtrisée, pas encore en expertise.'],
                'brakmar' => ['Expertise' => 'Perception, Intimidation ou Athlétisme, déjà maîtrisée, pas encore en expertise.'],
                'astrub' => ['Expertise' => 'Perception, Investigation ou Discrétion, déjà maîtrisée, pas encore en expertise.'],
                'amakna' => ['Expertise' => 'Perception, Histoire ou Perspicacité, déjà maîtrisée, pas encore en expertise.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Vieille garde',
                    'type' => 'Réactive (sauvegarde ratée d’un allié)',
                    'reuse' => '1×/scène',
                    'effect' => 'Quand un allié qui t’entend à 9 m rate un jet de sauvegarde, tu lui cries la parade. Il relance et garde le second. Une fois par scène.',
                ],
                [
                    'name' => 'Remparts blancs',
                    'type' => 'Passive',
                    'style' => 'bonta',
                    'effect' => 'Tant que tu es conscient·e, les alliés à 3 m de toi ne peuvent pas être effrayés.',
                ],
                [
                    'name' => 'Mur noir',
                    'type' => 'Passive',
                    'style' => 'brakmar',
                    'effect' => 'On ne te déplace pas de force et on ne te jette pas à terre contre ton gré, sauf par la magie. Tu as l’avantage aux jets de sauvegarde contre le poison et l’épuisement.',
                ],
                [
                    'name' => 'Jamais semé·e',
                    'type' => 'Contextuelle (poursuite)',
                    'style' => 'astrub',
                    'effect' => 'Dans une poursuite à pied en ville, tu ne perds pas ta cible de vue, sauf par la magie. Tu as l’avantage aux tests pour la rattraper ou lui couper la route.',
                ],
                [
                    'name' => 'Le fin mot',
                    'type' => 'Contextuelle (enquête)',
                    'style' => 'amakna',
                    'reuse' => '1×/jour',
                    'effect' => 'Une fois par jour, tu relis ton carnet dix minutes et tu poses une question au MJ sur une affaire que tu suis. Il répond par un fait vrai, que tu aurais pu déduire de ce que tu as noté.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Dernière ligne',
                    'type' => $freeSlot,
                    'pa' => '6',
                    'effect' => 'Une fois par jour, tant que tu es debout, les alliés à 9 m ne tombent pas à 0 PV : ils restent à 1 jusqu’à la fin de ton prochain tour. Ensuite, les comptes se règlent.',
                ],
                [
                    'name' => 'La cité répond',
                    'type' => $freeSlot,
                    'pa' => '2',
                    'time_before_use_again' => '1 jour',
                    'effect' => 'Une fois par jour, dans la cité de ton style, une porte, une patrouille ou un témoin te répond sans test, s’il y a quelqu’un. À Bonta, une grille s’ouvre. À Brâkmar, une bande dégage la rue. À Astrub, quelqu’un a vu les deux côtés. En Amakna, c’est un nom, et la maison qui va avec.',
                ],
                [
                    'name' => 'Bannière',
                    'type' => $freeSlot,
                    'style' => 'bonta',
                    'pa' => '2',
                    'duration' => '1 heure',
                    'effect' => 'Tu plantes un étendard sur une case. Tant qu’il tient (une heure, ou jusqu’à ce qu’on l’abatte), les alliés à 9 m ont l’avantage contre la peur et +1 à leurs jets de sauvegarde.',
                ],
                $link('Aura sacrée', $freeSlot, 'bonta'),
                [
                    'name' => 'Relève',
                    'type' => $freeSlot,
                    'style' => 'brakmar',
                    'pa' => '1',
                    'effect' => 'En réaction, tu échanges ta place avec un allié à 9 m. Il arrive où tu étais, tu arrives où il était. Une fois par scène.',
                ],
                $link('Emprisonnement', $freeSlot, 'brakmar'),
                $link('Relève', $freeSlot, 'astrub'),
                $link('Cage de force', $freeSlot, 'astrub'),
                $link('Bannière', $freeSlot, 'amakna'),
                $link('Suggestion de groupe', $freeSlot, 'amakna'),
            ],
        ],
    ],
];
