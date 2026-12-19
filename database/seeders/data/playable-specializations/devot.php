<?php

declare(strict_types=1);

/**
 * Fiche jouable de spécialisation : le Dévot, fiche au barème 2.4.6.
 *
 * Signature : Bénédiction, imposée au niveau 1 (capacity_pick 2 : Bénédiction + une au choix).
 * Dès le niveau 3, chaque style (Officiant, Soignant, Pèlerin) a ses maîtrises, ses capacités et ses aptitudes ;
 * le rituel s'ouvre au niveau 3 pour l'Officiant et le Soignant. Les capacités montent par paliers (`degrees`).
 *
 * Écarts au barème, et ce qu'ils compensent :
 * - Pas de métier au niveau 1, pas de jeu : ces lignes sont fermées. Langues liturgiques, kits du culte et
 *   instruments de rite les remplacent au même coût (1 pt).
 * - Un seul métier sur la carrière (copiste ou herboriste), au niveau 6 ou au niveau 12.
 * - Guérison et Guérison de groupe sont des soins de classe : seul le Soignant les voit.
 * - Expertises nommées par style (Religion, Médecine, Survie et voisines).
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
    'name' => 'Dévot',
    'importPageSlug' => 'import-specialization-devot',
    'importPageTitle' => 'Spécialisation Dévot',
    'sectionSlugPrefix' => 'import-devot',
    'shortDescription' => 'Spécialisation liée à la foi, au soutien et aux pouvoirs sacrés.',
    'description' => 'Tu portes une parole plus grande que toi : un dieu, un serment, un silence. Temples d’Amakna, chapelles de Bonta, autels oubliés : tu soignes, tu bénis, tu tiens quand les autres flanchent.',
    'identity' => 'En tant que Dévot, tu n’es pas un Eniripsa de plus. Tes gestes sont des prières utiles : une main sur une plaie, un mot qui calme, un seuil que le mal n’aime pas. On vient te chercher pour ça, pas pour un 13ᵉ sort de classe.',
    'focus' => 'Foi, soutien, soins mineurs, seuils sacrés',
    'characteristics' => 'Sagesse (principale). Intelligence pour les textes et les rites.',
    'idealFor' => 'Eniripsa, Féca, Sacrieur, Eliotrope ; tout personnage qui veut un métier de soin hors des sorts de classe.',
    'difference' => 'Le Dévot n’est pas un soigneur de raid, ni un inquisiteur automatique. Tes capacités servent à tenir, à consoler, à bénir. Tu ne remplaces pas l’Eniripsa pour les gros soins, ni l’Érudit pour les archives.',
    'synergies' => [
        'Eniripsa' => 'Le mot qui soigne et la prière qui tient : deux mains sur la même plaie.',
        'Féca' => 'Bouclier et bénédiction : le seuil tient deux fois.',
        'Sacrieur' => 'La douleur offerte, la foi qui la lit autrement.',
        'Eliotrope' => 'Portails et pèlerinage : le chemin aussi est un rite.',
    ],
    'progression' => [
        1 => ['6 points de maîtrise', '2 compétences', '1 kit (symbole)', '1 sauvegarde (Sagesse)', '1 aptitude', 'Bénédiction + 1 capacité'],
        3 => ['3 points de maîtrise', 'Style', '2ᵉ sauvegarde (style)', '1 capacité', 'Rituel (Officiant, Soignant)'],
        6 => ['2 points de maîtrise', '1 compétence', '1 aptitude', '2 capacités'],
        9 => ['2 points de maîtrise', 'Expertise possible', '1 aptitude', '1 capacité'],
        12 => ['4 points de maîtrise', '1 compétence', '1 capacité'],
        15 => ['2 points de maîtrise', '1 aptitude', '1 capacité'],
        20 => ['4 points : 2 achats parmi expertise, aptitude, capacité'],
    ],
    'styles_at' => 3,
    'styles' => [
        'officiant' => [
            'name' => 'Officiant',
            'ritual_available' => true,
            'blurb' => 'Tu lis, tu chantes, tu tiens l’assemblée. Le rite a un ordre.',
            'save' => 'l’Intelligence',
            'ritual' => 3,
        ],
        'soignant' => [
            'name' => 'Soignant',
            'blurb' => 'Tu poses les mains, tu bandes, tu restes quand les autres sortent.',
            'save' => 'la Vitalité',
            'ritual' => 3,
        ],
        'pelerin' => [
            'name' => 'Pèlerin',
            'blurb' => 'Tu marches. Le chemin, l’auberge et le seuil sont déjà une prière.',
            'save' => 'l’Agilité',
            'ritual' => null,
        ],
    ],
    'levels' => [
        1 => [
            'offers' => [
                'skills' => [
                    'history_mastery',
                    'insight_mastery',
                    'medicine_mastery',
                    'persuasion_mastery',
                    'religion_mastery',
                ],
                'save' => 'save_wisdom_mastery',
                'style_skills' => [],
                'style_saves' => [],
                'languages_open' => true,
                'tools' => [
                    'flacon',
                    'bandelettes',
                    'de l’encens',
                    'goupillon',
                    'petit livre de rite',
                ],
                'granted_tools' => [
                    'ton symbole sacré',
                ],
                'instruments' => [
                    'cloche',
                    'cor',
                    'tambour',
                ],
                'games' => [],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [],
                'style_instruments' => [],
                'style_games' => [],
                'style_jobs' => [],
            ],
            'gains' => '6 points de maîtrise · 2 compétences · 1 kit (symbole) · 1 sauvegarde (Sagesse) · 1 aptitude · Bénédiction + 1 capacité',
            'flavor' => 'Tu poses un symbole, un chapelet, un flacon d’eau. Le premier geste, c’est de nommer ce qui fait mal.',
            'masteries' => [
                'Points' => 'Tu as 6 points. Tu les dépenses en langues liturgiques (jusqu’à deux), en kits du culte (jusqu’à trois de plus) et en instruments de rite (jusqu’à deux), 1 point chacun. Pas de métier ni de jeu à ce niveau.',
                'Langues' => 'Tu parles le commun, comme tout le monde. Les langues liturgiques s’apprennent avec tes points.',
                'Outils' => 'Le premier kit t’est offert : ton symbole sacré. Tu peux en choisir d’autres parmi : un flacon, des bandelettes, de l’encens, un goupillon, un petit livre de rite.',
                'Instruments' => 'Tu peux maîtriser un instrument de rite : une cloche, un cor ou un tambour.',
                'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Sagesse.',
                'Compétences' => 'Tu en choisis deux parmi : Médecine, Religion, Perspicacité, Persuasion, Histoire.',
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Confesseur',
                    'type' => 'Contextuelle (confidence)',
                    'effect' => 'Les gens te disent ce qui leur pèse. Après une minute de conversation calme, tu as l’avantage aux tests de Perspicacité pour savoir si la personne a peur, honte ou un secret. Pas ce que c’est.',
                ],
                [
                    'name' => 'Calendrier des Douze',
                    'type' => 'Passive',
                    'effect' => 'Tu connais les fêtes, les jeûnes et les interdits des cultes des Douze. Tu ne commets pas d’impair dans un lieu de culte. Tu as l’avantage aux tests de Religion pour reconnaître le fidèle d’un autre dieu à ses gestes.',
                ],
                [
                    'name' => 'Foi tranquille',
                    'type' => 'Réactive (peur)',
                    'effect' => 'Quand tu rates un jet de sauvegarde contre la peur, tu peux le relancer. Tu gardes le second résultat. Une fois par scène.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Bénédiction',
                    'ritual_available' => true,
                    'type' => $guaranteed,
                    'link' => true,
                ],
                $link('Sanctuaire'),
                $link('Lumière'),
                $link('Assistance'),
            ],
        ],
        3 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'officiant' => [
                        'history_mastery',
                        'persuasion_mastery',
                        'religion_mastery',
                    ],
                    'soignant' => [
                        'insight_mastery',
                        'medicine_mastery',
                        'nature_mastery',
                    ],
                    'pelerin' => [
                        'athletics_mastery',
                        'perception_mastery',
                        'survival_mastery',
                    ],
                ],
                'style_saves' => [
                    'officiant' => 'save_intelligence_mastery',
                    'soignant' => 'save_vitality_mastery',
                    'pelerin' => 'save_agility_mastery',
                ],
                'languages_open' => true,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [
                    'officiant' => [
                        'l’encensoir',
                        'cloche',
                        'livre de rite',
                    ],
                    'soignant' => [
                        'bandelettes',
                        'attelles',
                        'onguents',
                    ],
                    'pelerin' => [
                        'bâton de marche',
                        'sac de route',
                    ],
                ],
                'style_instruments' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_games' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_jobs' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
            ],
            'gains' => '3 points de maîtrise · Style · 2ᵉ sauvegarde (style) · 1 capacité · Rituel (Officiant, Soignant)',
            'flavor' => 'On t’ouvre les portes des hospices. Tu sais déjà où poser le tapis.',
            'unlock_style' => true,
            'masteries' => [
                'Points' => 'Tu as 3 points. Jusqu’à deux compétences (liste du niveau 1 et celle de ton style), 1 point chacune. Le reste en langues liturgiques, kits du culte ou instruments de rite, 1 point chacun.',
                'Style' => 'Tu choisis Officiant, Soignant ou Pèlerin. C’est ta façon de servir. Le choix est définitif.',
            ],
            'style_masteries' => [
                'officiant' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Intelligence.',
                    'Compétences' => 'Ta liste ajoute Religion, Histoire et Persuasion.',
                    'Outil' => 'Ton style met en avant l’encensoir, la cloche ou le livre de rite.',
                ],
                'soignant' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Vitalité.',
                    'Compétences' => 'Ta liste ajoute Médecine, Perspicacité et Nature.',
                    'Outil' => 'Ton style met en avant le kit de soins : bandelettes, attelles, onguents.',
                ],
                'pelerin' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Agilité.',
                    'Compétences' => 'Ta liste ajoute Survie, Athlétisme et Perception.',
                    'Outil' => 'Ton style met en avant le bâton de marche et le sac de route.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Consolation',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'po' => '9 m',
                    'time_before_use_again' => '1×/scène',
                    'effect' => 'Un allié qui t’entend, à 9 m au plus, sort d’une peur ou d’un chagrin de scène. Il gagne +1 à son prochain jet de sauvegarde de Sagesse. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Deux alliés',
                            'effect' => 'Jusqu’à deux alliés qui t’entendent, à 9 m au plus, sortent d’une peur ou d’un chagrin de scène. Chacun gagne +1 à son prochain jet de sauvegarde de Sagesse. Une fois par scène.',
                        ],
                        [
                            'required_level' => 15,
                            'note' => 'Trois alliés, +2',
                            'effect' => 'Jusqu’à trois alliés qui t’entendent, à 9 m au plus, sortent d’une peur ou d’un chagrin de scène. Chacun gagne +2 à son prochain jet de sauvegarde de Sagesse. Une fois par scène.',
                        ],
                    ],
                ],
                [
                    'name' => 'Prière',
                    'type' => $freeSlot,
                    'style' => 'officiant',
                    'pa' => '1',
                    'casting_time' => '1 minute',
                    'time_before_use_again' => '1×/scène',
                    'ritual_available' => true,
                    'effect' => 'En une minute, tu poses une question simple à ce que tu sers. Le MJ répond par oui, par non, ou par le silence. En combat, la minute devient 1 PA. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Un mot d’indice',
                            'effect' => 'En une minute, tu poses une question simple à ce que tu sers. Le MJ répond par oui, par non, par le silence, ou par un seul mot d’indice. En combat, la minute devient 1 PA. Une fois par scène.',
                        ],
                    ],
                ],
                $link('Thaumaturgie', 'choix', 'officiant'),
                [
                    'name' => 'Guérison mineure',
                    'type' => $freeSlot,
                    'style' => 'soignant',
                    'pa' => '1',
                    'po' => 'toucher',
                    'time_before_use_again' => '1×/tour',
                    'ritual_available' => true,
                    'effect' => 'Tu touches une créature : elle récupère 1d4 points de vie. Hors d’une scène tendue, avec dix minutes et des bandelettes, elle récupère 1d4 de plus. Une fois par tour.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => '2d4 PV',
                            'effect' => 'Tu touches une créature : elle récupère 2d4 points de vie. Hors d’une scène tendue, avec dix minutes et des bandelettes, elle récupère 1d4 de plus. Une fois par tour.',
                        ],
                        [
                            'required_level' => 15,
                            'note' => '3d4 PV',
                            'effect' => 'Tu touches une créature : elle récupère 3d4 points de vie. Hors d’une scène tendue, avec dix minutes et des bandelettes, elle récupère 1d4 de plus. Une fois par tour.',
                        ],
                    ],
                ],
                $link('Détection du poison et des maladies', 'choix', 'soignant'),
                [
                    'name' => 'Seuil béni',
                    'type' => $freeSlot,
                    'style' => 'pelerin',
                    'pa' => '2',
                    'casting_time' => '1 minute',
                    'duration' => '8 heures',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu marques une porte, une tente ou un lit. Pendant huit heures, la première créature qui force l’entrée avec de mauvaises intentions te réveille. Elle a un désavantage à son premier jet. Une fois par jour.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Deux seuils',
                            'effect' => 'Tu marques jusqu’à deux portes, tentes ou lits. Pendant huit heures, la première créature qui force une de ces entrées avec de mauvaises intentions te réveille. Elle a un désavantage à son premier jet. Une fois par jour.',
                        ],
                    ],
                ],
                $link('Purification de la nourriture et de l\'eau', 'choix', 'pelerin'),
                [
                    'name' => 'Pain partagé',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'casting_time' => '10 minutes',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu partages un repas simple pendant dix minutes. Jusqu’au prochain repos, jusqu’à six convives ont l’avantage à leur prochain jet contre la peur. Une fois par jour.',
                ],
                [
                    'name' => 'Eau bénite',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'po' => '3 m',
                    'time_before_use_again' => '1×/scène',
                    'effect' => 'Tu consacres une gorgée et tu la lances à 3 m au plus. Une créature morte-vivante ou clairement corrompue a un désavantage à son prochain jet. Une fiole, une fois par scène.',
                ],
            ],
        ],
        6 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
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
                    'officiant' => [],
                    'soignant' => [
                        'kit d’herboriste',
                    ],
                    'pelerin' => [],
                ],
                'style_instruments' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_games' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_jobs' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 compétence · 1 aptitude · 2 capacités',
            'flavor' => 'Le mal a un goût. Tu commences à le reconnaître avant qu’il parle.',
            'masteries' => [
                'Points' => 'Tu as 2 points : un métier, copiste ou herboriste (2 points), ou deux maîtrises parmi langues liturgiques, kits du culte et instruments de rite, 1 point chacune. Un seul métier sur toute la carrière : si tu le prends ici, pas au niveau 12.',
            ],
            'style_masteries' => [
                'officiant' => [
                    'Compétence' => 'Tu en choisis une parmi Religion, Histoire ou Investigation.',
                    'Langue' => 'Ton style met en avant une langue ancienne ou liturgique.',
                ],
                'soignant' => [
                    'Compétence' => 'Tu en choisis une parmi Médecine, Nature ou Herbaliste.',
                    'Outil' => 'Ton style met en avant le kit d’herboriste.',
                ],
                'pelerin' => [
                    'Compétence' => 'Tu en choisis une parmi Survie, Perception ou Acrobaties.',
                    'Langue' => 'Ton style met en avant une langue entendue sur la route.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Odeur du mal',
                    'type' => 'Passive',
                    'effect' => 'Tu sens quand un mort-vivant ou une créature clairement corrompue se trouve à 9 m de toi. Tu ne sais pas où, ni combien. Un déguisement magique te trompe encore.',
                ],
                [
                    'name' => 'Ordre du rite',
                    'ritual_available' => true,
                    'type' => 'Contextuelle (cérémonie)',
                    'style' => 'officiant',
                    'effect' => 'Quand tu mènes un office, un serment ou des funérailles, on ne te coupe pas la parole sans réussir un test de Sagesse DD 12. Tu as l’avantage aux tests de Religion pour reconnaître un rite, un symbole ou un serment.',
                ],
                [
                    'name' => 'Veille au chevet',
                    'type' => 'Contextuelle (blessé)',
                    'style' => 'soignant',
                    'effect' => 'Avec des bandelettes, tu stabilises une créature à 0 PV sans jet. Ton premier test de Médecine sur elle ensuite a l’avantage.',
                ],
                [
                    'name' => 'Refuge du pèlerin',
                    'type' => 'Contextuelle (hospitalité)',
                    'style' => 'pelerin',
                    'effect' => 'Dans un temple, un hospice ou une auberge qui reconnaît ton symbole, tu obtiens un toit, un repas simple et un silence pour prier. Tu as l’avantage aux tests de Chance pour qu’on t’ouvre. Personne n’est obligé de te payer.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Sacrement',
                    'type' => $freeSlot,
                    'pa' => '2',
                    'po' => 'toucher',
                    'casting_time' => '10 minutes',
                    'time_before_use_again' => '1×/scène',
                    'effect' => 'Tu touches une créature et tu lui retires Empoisonné, Affaibli ou un mal mineur du même ordre. Hors combat, il te faut dix minutes. En combat, 2 PA depuis la réserve de Wakfu. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Aveuglé, Assourdi',
                            'effect' => 'Tu touches une créature et tu lui retires Empoisonné, Affaibli, Aveuglé ou Assourdi, ou un mal du même ordre. Hors combat, il te faut dix minutes. En combat, 2 PA depuis la réserve de Wakfu. Une fois par scène.',
                        ],
                    ],
                ],
                [
                    'name' => 'Absolution légère',
                    'type' => $freeSlot,
                    'style' => 'officiant',
                    'pa' => '1',
                    'po' => 'toucher',
                    'time_before_use_again' => '1×/scène',
                    'ritual_available' => true,
                    'effect' => 'Tu poses la main sur un allié. Il se débarrasse d’une honte, d’un trouble mineur ou du cauchemar de la nuit. Ça ne rend pas de points de vie. Une fois par scène.',
                ],
                $link('Augure', 'choix', 'officiant'),
                $link('Restauration inférieure', 'choix', 'soignant'),
                $link('Protection contre le poison', 'choix', 'soignant'),
                [
                    'name' => 'Lumière du rite',
                    'ritual_available' => true,
                    'type' => $freeSlot,
                    'style' => 'pelerin',
                    'pa' => '2',
                    'po' => '5 m',
                    'duration' => 'une scène',
                    'effect' => 'Une lueur t’entoure sur 5 m, le temps d’une scène. Quelqu’un qui se cache sans magie apparaît comme une brume. Les morts-vivants ont un désavantage pour se cacher dans cette lueur.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Rayon 9 m',
                            'po' => '9 m',
                            'effect' => 'Une lueur t’entoure sur 9 m, le temps d’une scène. Quelqu’un qui se cache sans magie apparaît comme une brume. Les morts-vivants ont un désavantage pour se cacher dans cette lueur.',
                        ],
                    ],
                ],
                $link('Marche sur l\'eau', 'choix', 'pelerin'),
                $link('Lueur d\'espoir'),
            ],
        ],
        9 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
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
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_instruments' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_games' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_jobs' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · expertise possible · 1 aptitude · 1 capacité',
            'flavor' => 'Le champ, la ruelle, le lit de camp : tu soignes là où ça tombe.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Une expertise nommée par ton style (2 points), ou une compétence de ta liste et une langue, un kit ou un instrument, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'officiant' => [
                    'Compétence' => 'Une parmi Religion, Histoire ou Investigation.',
                    'Expertise' => 'Religion, si tu la maîtrises déjà.',
                ],
                'soignant' => [
                    'Compétence' => 'Une parmi Médecine, Perspicacité ou Herbaliste.',
                    'Expertise' => 'Médecine, si tu la maîtrises déjà.',
                ],
                'pelerin' => [
                    'Compétence' => 'Une parmi Survie, Perception ou Athlétisme.',
                    'Expertise' => 'Survie, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Parole donnée',
                    'type' => 'Contextuelle (serment)',
                    'effect' => 'Quand quelqu’un te fait une promesse ou un serment devant ton symbole, tu sais s’il ment au moment de jurer. Tu ne sais pas s’il tiendra parole plus tard. Une fois par scène.',
                ],
                [
                    'name' => 'Lettres sacrées',
                    'type' => 'Passive',
                    'style' => 'officiant',
                    'effect' => 'Tu lis les écritures et les inscriptions des temples du Monde des Douze, même anciennes, sans jet. Dans un lieu de culte, tu as l’avantage aux tests d’Histoire et d’Investigation.',
                ],
                [
                    'name' => 'Médecine de terrain',
                    'type' => 'Passive',
                    'style' => 'soignant',
                    'effect' => 'Quand tu poses un soin ou un bandage (capacité, sort, kit), tu ignores le désavantage dû au terrain, au sang ou à la précipitation. Hors combat, dix minutes te suffisent là où d’autres mettent une heure.',
                ],
                [
                    'name' => 'Bâton de pèlerin',
                    'type' => 'Passive',
                    'style' => 'pelerin',
                    'effect' => 'Avec un bâton de marche, tu ignores le terrain difficile naturel : boue, éboulis, neige légère. Tu as l’avantage aux tests d’Athlétisme et d’Acrobaties pour ne pas tomber.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                $link('Dissipation de la magie', 'choix', 'officiant'),
                [
                    'name' => 'Bénédiction majeure',
                    'ritual_available' => true,
                    'type' => $freeSlot,
                    'pa' => '2',
                    'po' => '9 m',
                    'time_before_use_again' => '1×/scène',
                    'effect' => 'Jusqu’à trois créatures qui t’entendent gagnent +1 à leurs jets d’attaque et de sauvegarde jusqu’à la fin de ton prochain tour. Une fois par scène. Ne se cumule pas avec Bénédiction.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Bonus +2',
                            'effect' => 'Jusqu’à trois créatures qui t’entendent gagnent +2 à leurs jets d’attaque et de sauvegarde jusqu’à la fin de ton prochain tour. Une fois par scène. Ne se cumule pas avec Bénédiction.',
                        ],
                    ],
                ],
                $link('Zone de vérité', 'choix', 'officiant'),
                $link('Divination', 'choix', 'officiant'),
                $link('Aide', 'choix', 'soignant'),
                $link('Revigorer', 'choix', 'soignant'),
                [
                    'name' => 'Veillée',
                    'type' => $freeSlot,
                    'style' => 'pelerin',
                    'pa' => '2',
                    'casting_time' => '1 minute',
                    'duration' => '8 heures',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu poses ton symbole au centre du camp. Pendant huit heures, les vivants qui dorment là se réveillent dès qu’une créature hostile entre. Une fois par jour.',
                ],
                $link('Liberté de mouvement', 'choix', 'pelerin'),
                $link('Création de nourriture et d\'eau'),
            ],
        ],
        12 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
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
                    'officiant' => [],
                    'soignant' => [
                        'matériel d’alchimiste',
                    ],
                    'pelerin' => [
                        'matériel de cartographe',
                    ],
                ],
                'style_instruments' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_games' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_jobs' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
            ],
            'gains' => '4 points de maîtrise · 1 compétence · 1 capacité',
            'flavor' => 'Le groupe marche. Tu marches avec, et le chemin tient.',
            'masteries' => [
                'Points' => 'Tu as 4 points. Une expertise nommée par ton style (2 points), le métier de copiste ou d’herboriste s’il n’a pas été pris au niveau 6 (2 points), et des langues liturgiques, des kits du culte ou des instruments de rite pour le reste, 1 point chacun (quatre au plus).',
            ],
            'style_masteries' => [
                'officiant' => [
                    'Compétence' => 'Tu en choisis une parmi Religion, Persuasion ou Histoire.',
                    'Langue' => 'Ton style met en avant une langue ancienne ou liturgique.',
                    'Expertise' => 'Religion, si tu la maîtrises déjà.',
                ],
                'soignant' => [
                    'Compétence' => 'Tu en choisis une parmi Médecine, Nature ou Perspicacité.',
                    'Outil' => 'Ton style met en avant le matériel d’alchimiste.',
                    'Expertise' => 'Médecine, si tu la maîtrises déjà.',
                ],
                'pelerin' => [
                    'Compétence' => 'Tu en choisis une parmi Survie, Perception ou Acrobaties.',
                    'Outil' => 'Ton style met en avant le matériel de cartographe.',
                    'Expertise' => 'Survie, si tu la maîtrises déjà.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Marche des pèlerins',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'time_before_use_again' => '1×/semaine',
                    'effect' => 'Pendant un voyage d’une journée, le groupe ignore un niveau de fatigue dû à la marche, au froid ou à une faim simple. Une fois par semaine. Ça ne remplace pas l’eau.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Trois jours',
                            'effect' => 'Pendant un voyage de trois jours au plus, le groupe ignore un niveau de fatigue dû à la marche, au froid ou à une faim simple. Une fois par semaine. Ça ne remplace pas l’eau.',
                        ],
                    ],
                ],
                $link('Communion', 'choix', 'officiant'),
                $link('Banissement', 'choix', 'officiant'),
                [
                    'name' => 'Main qui retient',
                    'type' => $freeSlot,
                    'style' => 'soignant',
                    'pa' => '2',
                    'po' => '9 m',
                    'casting_time' => 'réaction',
                    'time_before_use_again' => '1×/scène',
                    'effect' => 'Réaction : un allié à 9 m au plus tombe à 0 PV. Il reste à 1 PV. Une fois par scène. Ensuite, les comptes se règlent.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Portée 18 m',
                            'po' => '18 m',
                            'effect' => 'Réaction : un allié à 18 m au plus tombe à 0 PV. Il reste à 1 PV. Une fois par scène. Ensuite, les comptes se règlent.',
                        ],
                    ],
                ],
                $link('Restauration supérieure', 'choix', 'soignant'),
                [
                    'name' => 'Chemin de lanternes',
                    'type' => $freeSlot,
                    'style' => 'pelerin',
                    'pa' => '2',
                    'po' => '20 m',
                    'duration' => '1 heure',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu éclaires un sentier de 20 m pendant une heure. Les alliés qui marchent dessus ignorent le terrain difficile dû à l’obscurité. Une fois par jour.',
                ],
                $link('Petite hutte', 'choix', 'pelerin'),
                $link('Protection contre la mort'),
            ],
        ],
        15 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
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
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_instruments' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_games' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_jobs' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 aptitude · 1 capacité',
            'flavor' => 'Ta voix porte. Ce n’est plus seulement une prière : c’est une salle qui se lève.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Une expertise nommée par ton style (2 points), ou une compétence de ta liste et une langue, un kit ou un instrument, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'officiant' => [
                    'Compétence' => 'Une parmi Religion, Persuasion ou Perspicacité.',
                    'Expertise' => 'Religion ou Persuasion, si tu la maîtrises déjà.',
                ],
                'soignant' => [
                    'Compétence' => 'Une parmi Médecine, Herbaliste ou Nature.',
                    'Expertise' => 'Médecine ou Perspicacité, si tu la maîtrises déjà.',
                ],
                'pelerin' => [
                    'Compétence' => 'Une parmi Survie, Athlétisme ou Perception.',
                    'Expertise' => 'Survie ou Perception, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Âme en paix',
                    'ritual_available' => true,
                    'type' => 'Passive',
                    'effect' => 'Tu as l’avantage aux jets de sauvegarde contre le charme et la possession. Un esprit qui essaie d’entrer en toi sent ta foi avant de te sentir, toi.',
                ],
                [
                    'name' => 'Haranguer les foules',
                    'type' => 'Contextuelle (assemblée)',
                    'style' => 'officiant',
                    'effect' => 'Devant une foule, une troupe ou une congrégation, tu as l’avantage aux tests de Chance (Persuasion) et de Sagesse pour calmer, rassembler ou faire tenir un silence. Une scène. Ça ne gagne pas un procès à ta place.',
                ],
                [
                    'name' => 'Garde-malade',
                    'type' => 'Passive',
                    'style' => 'soignant',
                    'effect' => 'Une créature que tu as soignée ou stabilisée depuis ton dernier repos long a l’avantage à ses jets de sauvegarde contre la mort.',
                ],
                [
                    'name' => 'Guide des fidèles',
                    'type' => 'Contextuelle (voyage)',
                    'style' => 'pelerin',
                    'effect' => 'Le groupe que tu guides ne se perd pas en milieu naturel, sauf par magie. Pendant la marche, il ne peut pas être surpris.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Dernier souffle',
                    'type' => $freeSlot,
                    'pa' => '4',
                    'po' => 'toucher',
                    'time_before_use_again' => '1×/semaine',
                    'effect' => 'Tu touches une créature morte depuis moins d’une heure, si le corps est entier. Elle revient à 1 PV, épuisée. 4 PA depuis la réserve de Wakfu, une fois par semaine. Ce n’est pas une résurrection de légende.',
                ],
                [
                    'name' => 'Cercle consacré',
                    'type' => $freeSlot,
                    'style' => 'officiant',
                    'pa' => '3',
                    'po' => '5 m',
                    'duration' => '10 minutes',
                    'time_before_use_again' => '1×/jour',
                    'ritual_available' => true,
                    'effect' => 'Tu traces un cercle de 5 m de rayon pour dix minutes. Les alliés dedans ont l’avantage contre la peur et contre les effets qui cherchent à les corrompre. Une fois par jour.',
                ],
                $link('Protections et sceaux', 'choix', 'officiant'),
                [
                    'name' => 'Relique portée',
                    'type' => $freeSlot,
                    'style' => 'soignant',
                    'pa' => '2',
                    'po' => 'toucher',
                    'duration' => 'une scène',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu charges un objet touché par ton culte. Son porteur a l’avantage à son prochain jet de sauvegarde, pendant une scène. Une fois par jour. L’objet n’est pas magique ensuite.',
                ],
                $link('Panacée', 'choix', 'soignant'),
                $link('Guérison', 'choix', 'soignant'),
                $link('Trouver un chemin', 'choix', 'pelerin'),
                $link('Communion avec la nature', 'choix', 'pelerin'),
            ],
        ],
        20 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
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
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_instruments' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_games' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
                'style_jobs' => [
                    'officiant' => [],
                    'soignant' => [],
                    'pelerin' => [],
                ],
            ],
            'gains' => '4 points : 2 achats parmi expertise, aptitude, capacité',
            'flavor' => 'On t’entend encore quand tu ne parles plus. Le reste, tu l’as déjà donné.',
            'masteries' => [
                'Points' => 'Tu as 4 points et tu achètes deux des trois, 2 points chacun : une expertise nommée par ton style, une aptitude, une capacité.',
            ],
            'style_masteries' => [
                'officiant' => ['Expertise' => 'Religion, Histoire ou Persuasion, déjà maîtrisée, pas encore en expertise.'],
                'soignant' => ['Expertise' => 'Médecine, Perspicacité ou Herbaliste, déjà maîtrisée, pas encore en expertise.'],
                'pelerin' => ['Expertise' => 'Survie, Perception ou Athlétisme, déjà maîtrisée, pas encore en expertise.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Voix qui reste',
                    'type' => 'Contextuelle (peur)',
                    'effect' => 'Une fois par jour, quand tu parles au nom de ta foi, les alliés qui t’entendent ont l’avantage à leur prochain jet de sauvegarde contre la peur.',
                ],
                [
                    'name' => 'Autorité du temple',
                    'type' => 'Contextuelle (ville)',
                    'style' => 'officiant',
                    'effect' => 'Dans une ville des Douze, un mot de toi ouvre une salle de temple, une audience auprès d’un prêtre ou un asile pour une nuit. Face à qui respecte ton culte, tu as l’avantage aux tests de Persuasion et d’Intimidation. Ça n’arrête pas une armée.',
                ],
                [
                    'name' => 'Mains qui guérissent',
                    'type' => 'Passive',
                    'style' => 'soignant',
                    'effect' => 'Quand tu rends des points de vie avec une capacité, un sort ou un kit, la créature récupère en plus ton bonus de maîtrise.',
                ],
                [
                    'name' => 'Route bénie',
                    'type' => 'Contextuelle (voyage)',
                    'style' => 'pelerin',
                    'effect' => 'Tu marches douze heures par jour sans fatigue. Le groupe que tu guides voyage un quart plus vite à pied, et il trouve toujours un abri pour la nuit, même sommaire.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Intercession',
                    'type' => $freeSlot,
                    'pa' => '6',
                    'time_before_use_again' => '1×/mois',
                    'effect' => 'Une fois par mois, tu demandes une grâce nette : un mort récent dont le corps est entier revient, un mal tenu pour incurable cède, ou un seuil tient vingt-quatre heures. Le MJ fixe le prix. Ce n’est pas un souhait.',
                ],
                $link('Aura sacrée', 'choix', 'officiant'),
                [
                    'name' => 'Autel de poche',
                    'type' => $freeSlot,
                    'style' => 'officiant',
                    'pa' => '4',
                    'duration' => '8 heures',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu déplies un petit lieu de culte pour huit heures : silence, eau, place pour prier. Une fois par jour.',
                ],
                $link('Aura sacrée', 'choix', 'soignant'),
                $link('Résurrection', 'choix', 'soignant'),
                $link('Guérison de groupe', 'choix', 'soignant'),
                [
                    'name' => 'Temple de poche',
                    'type' => $freeSlot,
                    'style' => 'pelerin',
                    'pa' => '6',
                    'duration' => '24 heures',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu déplies un intérieur sûr pour vingt-quatre heures : des lits, le silence, de l’eau, un autel. Rien de créé ne reste après. Une fois par jour.',
                ],
                $link('Portail', 'choix', 'pelerin'),
            ],
        ],
    ],
];
