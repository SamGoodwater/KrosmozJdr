<?php

declare(strict_types=1);

/**
 * Fiche jouable de spécialisation : le Sylvain·e, fiche au barème 2.4.6.
 *
 * Signature : Territoire lu, imposée au niveau 1 (capacity_pick 2 : Territoire lu + une au choix).
 * Dès le niveau 3, chaque style (Meute, Racine, Saison, Tanière) a ses maîtrises, ses capacités et ses aptitudes ;
 * le rituel s'ouvre au niveau 3 pour la Meute et la Racine. Les capacités montent par paliers (`degrees`).
 *
 * Écarts au barème, et ce qu'ils compensent :
 * - Pas de métier ni d'instrument au niveau 1 : ces lignes sont fermées. Kits, langues (dont le sylvestre) et jeux
 *   les remplacent au même coût (1 pt).
 * - Un seul métier de récolte sur la carrière (chasseur, paysan ou bûcheron selon le style), au niveau 6 ou au 12.
 * - Pas dans la mousse, passive, passe de capacité à aptitude (niveau 1).
 * - Expertises nommées : Nature pour tous, ou une compétence du style si Nature est déjà en expertise.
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
    'name' => 'Sylvain·e',
    'importPageSlug' => 'import-specialization-sylvain-e',
    'importPageTitle' => 'Spécialisation Sylvain·e',
    'sectionSlugPrefix' => 'import-sylvain-e',
    'shortDescription' => 'Spécialisation liée à la nature, aux animaux et aux milieux sauvages habités.',
    'description' => 'L’Explorateur·rice traverse la forêt ; toi, tu y vis. Les bêtes et les plantes sont un voisinage, pas du décor. Canopée, marais, lisière d’Astrub : tu demandes la permission avant de cueillir.',
    'identity' => 'En tant que Sylvain·e, tu es du côté des saisons, des meutes, des racines. Tes capacités servent à parler aux bêtes, à lire un territoire, à soigner avec ce qui pousse. On te cherche pour habiter un lieu, pas pour ne pas s’y perdre.',
    'focus' => 'Nature, animaux, plantes, territoires',
    'characteristics' => 'Sagesse (principale). Intelligence pour nommer ce qui pousse.',
    'idealFor' => 'Osamodas, Sadida, Eniripsa, Crâ ; tout personnage qui veut parler aux bêtes plus qu’aux milices.',
    'difference' => 'L’Explorateur·rice sait ne pas se perdre et désamorcer un piège. Le Sylvain·e sait qui habite l’endroit, quoi ne pas cueillir, et comment demander la permission à un sanglier. Tu ne voles pas l’Osamodas pour invoquer un tank.',
    'synergies' => [
        'Osamodas' => 'Invocations et langage animal dans le même sac.',
        'Sadida' => 'Plantes, poison, territoire vivant.',
        'Crâ' => 'Chasse, piste, arc — sans recoller Explorateur.',
        'Eniripsa' => 'Soins par les plantes plutôt que par les larmes.',
    ],
    'progression' => [
        1 => ['6 points de maîtrise', '2 compétences', '1 kit (herboriste ou pisteur)', '1 sauvegarde (Sagesse)', '1 aptitude', 'Territoire lu + 1 capacité'],
        3 => ['3 points de maîtrise', 'Style', '2ᵉ sauvegarde (style)', '1 capacité', 'Rituel (Meute, Racine)'],
        6 => ['2 points de maîtrise', '1 compétence', '1 aptitude', '2 capacités'],
        9 => ['2 points de maîtrise', 'Expertise possible', '1 aptitude', '1 capacité'],
        12 => ['4 points de maîtrise', '1 compétence', '1 capacité'],
        15 => ['2 points de maîtrise', '1 aptitude', '1 capacité'],
        20 => ['4 points : 2 achats parmi expertise, aptitude, capacité'],
    ],
    'styles_at' => 3,
    'styles' => [
        'meute' => [
            'name' => 'Meute',
            'blurb' => 'Tu demandes. La bête répond, ou elle s’en va. Tu n’invoques pas un tank.',
            'save' => 'la Chance',
            'ritual' => 3,
        ],
        'racine' => [
            'name' => 'Racine',
            'blurb' => 'Tu nommes ce qui pousse. Tu sais quoi laisser en terre.',
            'save' => 'l’Intelligence',
            'ritual' => 3,
        ],
        'saison' => [
            'name' => 'Saison',
            'blurb' => 'L’année est sur ta peau. La pluie, le gel, la marche.',
            'save' => 'la Vitalité',
            'ritual' => null,
        ],
        'taniere' => [
            'name' => 'Tanière',
            'blurb' => 'Un lieu te connaît. Tu te couches là où il veut bien.',
            'save' => 'la Force',
            'ritual' => null,
        ],
    ],
    'levels' => [
        1 => [
            'offers' => [
                'skills' => [
                    'animal_handling_mastery',
                    'medicine_mastery',
                    'nature_mastery',
                    'perception_mastery',
                    'survival_mastery',
                ],
                'save' => 'save_wisdom_mastery',
                'style_skills' => [],
                'style_saves' => [],
                'languages_open' => true,
                'tools' => [
                    'couteau de cueillette',
                    'outre',
                    'mortier',
                    'liens',
                    'couverture',
                ],
                'granted_tools' => [
                    'kit d’herboriste',
                    'de pisteur',
                    'au choix',
                ],
                'instruments' => [],
                'games' => [
                    'osselets',
                    'dés de veillée',
                ],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [],
                'style_instruments' => [],
                'style_games' => [],
                'style_jobs' => [],
            ],
            'gains' => '6 points de maîtrise · 2 compétences · 1 kit (herboriste ou pisteur) · 1 sauvegarde (Sagesse) · 1 aptitude · Territoire lu + 1 capacité',
            'flavor' => 'Tu reconnais une piste, une baie comestible, un silence de trop. La nature n’est pas gentille. Elle est lisible.',
            'masteries' => [
                'Points' => 'Tu as 6 points. Tu les dépenses en kits (jusqu’à trois de plus), en langues (jusqu’à deux) et en jeux (jusqu’à deux), 1 point chacun. Pas de métier ni d’instrument à ce niveau.',
                'Langues' => 'Tu parles le commun, comme tout le monde. Ton style de vie met en avant le sylvestre, la langue des lieux vivants.',
                'Outils' => 'Le premier kit t’est offert : un kit d’herboriste ou de pisteur, au choix. Tu peux en choisir d’autres parmi : un couteau de cueillette, une outre, un mortier, des liens, une couverture.',
                'Jeux' => 'Tu peux maîtriser les osselets ou les dés de veillée.',
                'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Sagesse.',
                'Compétences' => 'Tu en choisis deux parmi : Nature, Dressage, Survie, Médecine, Perception.',
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Pas dans la mousse',
                    'type' => 'Contextuelle (nature)',
                    'effect' => 'En terrain naturel, tant que tu marches sans courir, tu ne laisses pas de traces évidentes. Tu as l’avantage en Discrétion. Pas dans un souterrain de pierre.',
                ],
                [
                    'name' => 'Silence de trop',
                    'type' => 'Contextuelle (nature)',
                    'effect' => 'En milieu naturel, tu remarques quand les oiseaux et les bêtes se taisent. Tu as l’avantage en Perception pour repérer une créature cachée qui n’est pas du lieu.',
                ],
                [
                    'name' => 'Ce qui se mange',
                    'type' => 'Passive',
                    'effect' => 'Tu sais d’un coup d’œil si une baie, un champignon ou une racine se mange. Tu ne t’empoisonnes jamais par erreur avec ce qui pousse. Une heure de cueillette nourrit deux personnes de plus.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Territoire lu',
                    'type' => $guaranteed,
                    'pa' => '1',
                    'casting_time' => '10 minutes',
                    'ritual_available' => true,
                    'effect' => 'Après 10 minutes en milieu naturel, tu sais si la zone est chassée, sacrée, malade, ou occupée par quelque chose de trop grand. Un fait, pas une carte complète.',
                    'degrees' => [
                        ['required_level' => 9, 'note' => 'Le terrain du jour', 'effect' => 'Après 10 minutes en milieu naturel, tu sais si la zone est chassée, sacrée, malade, ou occupée par quelque chose de trop grand, sur tout le terrain que tu as marché dans la journée. Un·e allié·e que tu as prévenu·e n’est pas surpris·e par ce qui vit là. Un fait, pas une carte complète.'],
                    ],
                ],
                $link('Grande foulée'),
                $link('Communication avec les animaux'),
                $link('Amitié avec les animaux'),
                $link('Baies nourricières'),
            ],
        ],
        3 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'meute' => [
                        'animal_handling_mastery',
                        'nature_mastery',
                        'perception_mastery',
                    ],
                    'racine' => [
                        'insight_mastery',
                        'medicine_mastery',
                        'nature_mastery',
                    ],
                    'saison' => [
                        'athletics_mastery',
                        'nature_mastery',
                        'survival_mastery',
                    ],
                    'taniere' => [
                        'nature_mastery',
                        'perception_mastery',
                        'stealth_mastery',
                    ],
                ],
                'style_saves' => [
                    'meute' => 'save_chance_mastery',
                    'racine' => 'save_intelligence_mastery',
                    'saison' => 'save_vitality_mastery',
                    'taniere' => 'save_strength_mastery',
                ],
                'languages_open' => true,
                'tools' => [],
                'granted_tools' => [],
                'instruments' => [],
                'games' => [],
                'jobs' => [],
                'jobs_open' => false,
                'style_tools' => [
                    'meute' => [
                        'liens',
                        'appeau',
                    ],
                    'racine' => [
                        'kit d’herboriste',
                        'couteau de cueillette',
                    ],
                    'saison' => [
                        'outre',
                        'couverture de laine',
                    ],
                    'taniere' => [
                        'liens',
                        'couteau de cueillette',
                    ],
                ],
                'style_instruments' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_games' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_jobs' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
            ],
            'gains' => '3 points de maîtrise · Style · 2ᵉ sauvegarde (style) · 1 capacité · Rituel (Meute, Racine)',
            'flavor' => 'Tes pas ne font plus de bruit dans la mousse. Les bêtes te jaugent avant de fuir.',
            'unlock_style' => true,
            'masteries' => [
                'Points' => 'Tu as 3 points. Jusqu’à deux compétences (liste du niveau 1 et celle de ton style), 1 point chacune. Le reste en kits, langues ou jeux, 1 point chacun.',
                'Style' => 'Tu choisis Meute, Racine, Saison ou Tanière. C’est ta façon d’habiter un lieu. Le choix est définitif.',
            ],
            'style_masteries' => [
                'meute' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Chance.',
                    'Compétences' => 'Ta liste ajoute Dressage, Perception et Nature.',
                    'Outil' => 'Ton style met en avant des liens et un appeau.',
                ],
                'racine' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Intelligence.',
                    'Compétences' => 'Ta liste ajoute Nature, Médecine et Perspicacité.',
                    'Outil' => 'Ton style met en avant le kit d’herboriste et le couteau de cueillette.',
                ],
                'saison' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Vitalité.',
                    'Compétences' => 'Ta liste ajoute Survie, Nature et Athlétisme.',
                    'Outil' => 'Ton style met en avant une outre et une couverture de laine.',
                ],
                'taniere' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Force.',
                    'Compétences' => 'Ta liste ajoute Perception, Nature et Discrétion.',
                    'Outil' => 'Ton style met en avant des liens et un couteau de cueillette.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Langage des bêtes simples',
                    'type' => $freeSlot,
                    'style' => 'meute',
                    'pa' => '1',
                    'duration' => '1 scène',
                    'ritual_available' => true,
                    'effect' => 'Tu passes une intention simple à une bête non magique : danger, nourriture, pars. Elle te répond de la même façon. Une scène. Pas un interrogatoire, pas une invocation.',
                    'degrees' => [
                        ['required_level' => 9, 'note' => 'Trois bêtes à la fois', 'effect' => 'Tu passes une intention simple à trois bêtes non magiques à la fois : danger, nourriture, pars. Elles te répondent de la même façon. Une scène. Pas un interrogatoire, pas une invocation.'],
                        ['required_level' => 15, 'note' => 'Bêtes magiques mineures', 'effect' => 'Tu passes une intention simple à trois bêtes à la fois, même une bête magique mineure (Bouftou, Tofu, Larve). Elles te répondent de la même façon. Une scène. Pas un interrogatoire, pas une invocation.'],
                    ],
                ],
                $link('Localiser des animaux ou des plantes', 'choix', 'meute'),
                [
                    'name' => 'Cueillette sûre',
                    'type' => $freeSlot,
                    'style' => 'racine',
                    'pa' => '1',
                    'casting_time' => '10 minutes',
                    'ritual_available' => true,
                    'is_magic' => false,
                    'effect' => 'En dix minutes, tu dis d’une plante si elle est utile, toxique ou à laisser en terre. Tu as l’avantage en Nature pour la nommer.',
                    'degrees' => [
                        ['required_level' => 9, 'note' => 'Plantes magiques', 'effect' => 'En dix minutes, tu dis d’une plante si elle est utile, toxique ou à laisser en terre, même si elle est imprégnée de Wakfu. Tu as l’avantage en Nature pour la nommer, et tu sais ce qu’elle donne en alchimie.'],
                    ],
                ],
                $link('Détection du poison et des maladies', 'choix', 'racine'),
                [
                    'name' => 'Eau claire',
                    'type' => $freeSlot,
                    'style' => 'saison',
                    'pa' => '1',
                    'casting_time' => '10 minutes',
                    'is_magic' => false,
                    'effect' => 'En dix minutes, tu trouves de l’eau potable en nature. En une minute, tu rends potable une gourde douteuse. De quoi tenir le groupe, pas une armée.',
                    'degrees' => [
                        ['required_level' => 9, 'note' => 'Une journée d’avance', 'effect' => 'En dix minutes, tu trouves de l’eau potable en nature, même en terrain sec, et tu sais où sera la prochaine source sur ta route du jour. En une minute, tu rends potable une gourde douteuse. De quoi tenir le groupe, pas une armée.'],
                    ],
                ],
                $link('Bourrasque', 'choix', 'saison'),
                [
                    'name' => 'Sentier lu',
                    'type' => $freeSlot,
                    'style' => 'taniere',
                    'pa' => '1',
                    'casting_time' => '10 minutes',
                    'is_magic' => false,
                    'effect' => 'En dix minutes, tu sais si quelqu’un qui n’habite pas le lieu y est entré aujourd’hui. Oui ou non. Pas le nombre, pas la pointure.',
                    'degrees' => [
                        ['required_level' => 9, 'note' => 'Tout le terrain du jour', 'effect' => 'Tu sais si quelqu’un qui n’habite pas le lieu est entré aujourd’hui sur le terrain que tu as marché dans la journée. Oui ou non, et dans quelle zone. Pas le nombre, pas la pointure.'],
                    ],
                ],
                $link('Alarme', 'choix', 'taniere'),
                $link('Passage sans trace'),
            ],
        ],
        6 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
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
                    'meute' => [
                        'sifflet de rappel',
                    ],
                    'racine' => [
                        'mortier',
                        'pilon',
                    ],
                    'saison' => [],
                    'taniere' => [
                        'couverture',
                        'piquets',
                    ],
                ],
                'style_instruments' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_games' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_jobs' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 compétence · 1 aptitude · 2 capacités',
            'flavor' => 'Tu soignes avec ce qui pousse. Moins fort qu’un Eniripsa. Suffisant pour rentrer.',
            'masteries' => [
                'Points' => 'Tu as 2 points : un métier de récolte, celui de ton style (2 points), ou deux maîtrises parmi kits, langues et jeux, 1 point chacune. Un seul métier sur toute la carrière : si tu le prends ici, pas au niveau 12.',
            ],
            'style_masteries' => [
                'meute' => [
                    'Compétence' => 'Tu en choisis une parmi Dressage, Perception ou Nature.',
                    'Outil' => 'Ton style met en avant un sifflet de rappel.',
                    'Métier' => 'Chasseur.',
                ],
                'racine' => [
                    'Compétence' => 'Tu en choisis une parmi Médecine, Nature ou Perspicacité.',
                    'Outil' => 'Ton style met en avant un mortier et un pilon.',
                    'Métier' => 'Paysan.',
                ],
                'saison' => [
                    'Compétence' => 'Tu en choisis une parmi Survie, Athlétisme ou Nature.',
                    'Langue' => 'Ton style met en avant une langue de peuple nomade ou montagnard.',
                    'Métier' => 'Chasseur.',
                ],
                'taniere' => [
                    'Compétence' => 'Tu en choisis une parmi Discrétion, Perception ou Nature.',
                    'Outil' => 'Ton style met en avant une couverture et des piquets.',
                    'Métier' => 'Bûcheron.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Montures tranquilles',
                    'type' => 'Passive',
                    'effect' => 'Les montures et les bêtes de somme du groupe ne paniquent pas près de toi, même face au feu ou à un monstre. Tu as l’avantage en Dressage pour les calmer ou les mener.',
                ],
                [
                    'name' => 'Les bêtes te jaugent',
                    'ritual_available' => true,
                    'type' => 'Passive',
                    'style' => 'meute',
                    'effect' => 'Les animaux qui ne sont pas déjà hostiles ne te fuient pas d’office. Un prédateur te teste avant de charger : désavantage à son premier jet d’Intimidation contre toi. Les invocations ennemies ne s’en mêlent pas.',
                ],
                [
                    'name' => 'Ce qu’on ne cueille pas',
                    'type' => 'Passive',
                    'style' => 'racine',
                    'effect' => 'Tu sens quand une plante est sacrée, gardée ou piégée avant d’y toucher. Le MJ te le dit avant que ta main se pose. Un piège magique bien caché demande un test de Nature, DD 15.',
                ],
                [
                    'name' => 'Peau des saisons',
                    'type' => 'Contextuelle (nature)',
                    'style' => 'saison',
                    'effect' => 'Tu ignores le froid mou, la pluie et la fatigue de marche en terrain naturel. Pas une résistance aux sorts de glace. Pas un bonus sous la pierre.',
                ],
                [
                    'name' => 'Sommeil de terrier',
                    'type' => 'Contextuelle (repos en nature)',
                    'style' => 'taniere',
                    'effect' => 'Quand tu dors dans un gîte naturel que tu as choisi, tu te réveilles au moindre bruit qui n’est pas du lieu. Tu n’es pas surpris au réveil. Un intrus discret doit réussir un test de Discrétion, DD 12.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Soins de sous-bois',
                    'type' => $freeSlot,
                    'pa' => '2',
                    'casting_time' => '10 minutes',
                    'time_before_use_again' => '1 repos par créature',
                    'ritual_available' => true,
                    'is_magic' => false,
                    'effect' => 'En dix minutes, avec des plantes, tu rends 1d4 points de vie ou tu ôtes un empoisonnement naturel. Une fois par créature et par repos. Pas un soin de classe.',
                    'degrees' => [
                        ['required_level' => 12, 'note' => '1d6 PV', 'effect' => 'En dix minutes, avec des plantes, tu rends 1d6 points de vie ou tu ôtes un empoisonnement naturel. Une fois par créature et par repos. Pas un soin de classe.'],
                        ['required_level' => 20, 'note' => '1d8 PV, maladie', 'effect' => 'En dix minutes, avec des plantes, tu rends 1d8 points de vie, ou tu ôtes un empoisonnement ou une maladie naturels. Une fois par créature et par repos. Pas un soin de classe.'],
                    ],
                ],
                $link('Assistance'),
                $link('Détection des vivants', 'choix', 'meute'),
                $link('Vision dans le noir', 'choix', 'meute'),
                [
                    'name' => 'Venin et antidote',
                    'type' => $freeSlot,
                    'style' => 'racine',
                    'pa' => '2',
                    'ritual_available' => true,
                    'is_magic' => false,
                    'time_before_use_again' => '1 jour',
                    'effect' => 'Pendant un repos, tu prépares une dose, au choix. Le venin engourdit : versé dans un plat ou une boisson, il endort une bête ou une personne pendant une heure si elle rate un jet de Vitalité (DD 12). L’antidote ôte un empoisonnement naturel. Une dose, une fois par jour.',
                    'degrees' => [
                        ['required_level' => 12, 'note' => 'Deux doses, DD 15', 'effect' => 'Pendant un repos, tu prépares deux doses, au choix. Le venin engourdit : versé dans un plat ou une boisson, il endort une bête ou une personne pendant une heure si elle rate un jet de Vitalité (DD 15). L’antidote ôte un empoisonnement naturel. Deux doses, une fois par jour.'],
                    ],
                ],
                $link('Communication avec les plantes', 'choix', 'racine'),
                [
                    'name' => 'Feuille pour la pluie',
                    'type' => $freeSlot,
                    'style' => 'saison',
                    'pa' => '2',
                    'casting_time' => '10 minutes',
                    'duration' => 'jusqu’au prochain repos',
                    'is_magic' => false,
                    'effect' => 'En dix minutes, tu improvises un abri de feuilles contre la pluie, le soleil ou un froid mou, pour six. Il tient jusqu’au prochain repos. Pas un fortin.',
                ],
                $link('Marche sur l\'eau', 'choix', 'saison'),
                $link('Petite hutte', 'choix', 'taniere'),
                $link('Corde enchantée', 'choix', 'taniere'),
            ],
        ],
        9 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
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
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_instruments' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_games' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_jobs' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · expertise possible · 1 aptitude · 1 capacité',
            'flavor' => 'Tu n’invoques pas. Tu appelles. La différence tient dans le mot « local ».',
            'masteries' => [
                'Points' => 'Tu as 2 points. Une expertise nommée par ton style (2 points), ou une compétence de ta liste et un kit, une langue ou un jeu, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'meute' => [
                    'Compétence' => 'Une parmi Dressage, Perception ou Nature.',
                    'Expertise' => 'Nature, ou Dressage si tu maîtrises déjà Nature en expertise.',
                ],
                'racine' => [
                    'Compétence' => 'Une parmi Nature, Médecine ou Perspicacité.',
                    'Expertise' => 'Nature, ou Médecine si tu maîtrises déjà Nature en expertise.',
                ],
                'saison' => [
                    'Compétence' => 'Une parmi Survie, Nature ou Athlétisme.',
                    'Expertise' => 'Nature, ou Survie si tu maîtrises déjà Nature en expertise.',
                ],
                'taniere' => [
                    'Compétence' => 'Une parmi Perception, Nature ou Discrétion.',
                    'Expertise' => 'Nature, ou Discrétion si tu maîtrises déjà Nature en expertise.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Gens des lisières',
                    'type' => 'Contextuelle (peuples des bois)',
                    'effect' => 'Les villages de lisière, les ermites et les gardiens des bois te prennent pour l’un·e des leurs. Tu as l’avantage en Persuasion avec eux, et on t’offre un repas et une place près du feu.',
                ],
                [
                    'name' => 'Odeur de la meute',
                    'type' => 'Passive',
                    'style' => 'meute',
                    'effect' => 'Une bête que tu as déjà apaisée ou calmée te reconnaît à l’odeur. Elle ne t’attaque pas d’elle-même, même si on la pousse. Une bête dressée par un autre fait un jet de Sagesse, DD 18, pour obéir contre toi.',
                ],
                [
                    'name' => 'Sang contre poison',
                    'type' => 'Passive',
                    'style' => 'racine',
                    'effect' => 'Tu as l’avantage aux jets de sauvegarde contre les poisons et les maladies naturelles. Un poison magique ou un alambic trop fin : tu le reconnais, sans l’avantage.',
                ],
                [
                    'name' => 'Marche des saisons',
                    'type' => 'Contextuelle (nature)',
                    'style' => 'saison',
                    'effect' => 'La neige, la boue et la crue ne te ralentissent pas en terrain naturel. Tu marches deux heures de plus par jour sans fatigue. Pas sur un sol créé par un sort.',
                ],
                [
                    'name' => 'Le lieu veille',
                    'type' => 'Contextuelle (gîte choisi)',
                    'style' => 'taniere',
                    'effect' => 'Dans un gîte que tu as choisi pour la nuit, tes alliés ne sont pas surpris non plus. Le premier tour d’une embuscade, vous agissez tous normalement.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Appel discret',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'duration' => '1 scène',
                    'ritual_available' => true,
                    'effect' => 'Tu attires une bête du lieu pour une scène : un message, une sentinelle, une diversion. Elle ne se bat pas pour toi. L’Osamodas garde les invocations.',
                    'degrees' => [
                        ['required_level' => 15, 'note' => 'Deux bêtes', 'effect' => 'Tu attires jusqu’à deux bêtes du lieu pour une scène : un message, une sentinelle, une diversion. Elles ne se battent pas pour toi. L’Osamodas garde les invocations.'],
                    ],
                ],
                $link('Respiration aquatique'),
                $link('Localiser une créature', 'choix', 'meute'),
                [
                    'name' => 'Bête qui mène',
                    'type' => $freeSlot,
                    'style' => 'meute',
                    'pa' => '3',
                    'time_before_use_again' => '1 jour',
                    'ritual_available' => true,
                    'effect' => 'Tu demandes à une bête du lieu de te mener à l’eau, à une tanière ou à un danger. Elle y va à son pas. Elle ne se bat pas pour toi. Une fois par jour.',
                ],
                [
                    'name' => 'Racines gênantes',
                    'type' => $freeSlot,
                    'style' => 'racine',
                    'pa' => '2',
                    'po' => '6',
                    'duration' => 'jusqu’à la fin de ton prochain tour',
                    'effect' => 'En milieu naturel, le sol devient difficile dans un cercle de 1,5 m jusqu’à la fin de ton prochain tour. Une fois par scène. Pas un mur.',
                    'degrees' => [
                        ['required_level' => 15, 'note' => 'Cercle de 3 m', 'effect' => 'En milieu naturel, le sol devient difficile dans un cercle de 3 m jusqu’à la fin de ton prochain tour. Une créature qui y entre fait un jet de Force, DD 18, ou s’arrête là. Une fois par scène. Pas un mur.'],
                    ],
                ],
                $link('Restauration inférieure', 'choix', 'racine'),
                $link('Contrôle de l\'eau', 'choix', 'saison'),
                $link('Liberté de mouvement', 'choix', 'saison'),
                [
                    'name' => 'Ciel du lendemain',
                    'type' => $freeSlot,
                    'style' => 'saison',
                    'pa' => '3',
                    'casting_time' => '1 minute',
                    'is_magic' => false,
                    'effect' => 'Tu dis ce que le lieu fera d’ici le prochain repos : pluie, gel, chaleur ou crue. Le MJ te répond franchement. Pas ce que feront les gens.',
                    'degrees' => [
                        ['required_level' => 15, 'note' => 'Trois jours', 'effect' => 'Tu dis ce que le lieu fera pendant les trois prochains jours : pluie, gel, chaleur ou crue. Le MJ te répond franchement. Pas ce que feront les gens.'],
                    ],
                ],
                [
                    'name' => 'Nid d’emprunt',
                    'type' => $freeSlot,
                    'style' => 'taniere',
                    'pa' => '3',
                    'time_before_use_again' => '1 jour',
                    'effect' => 'Des bêtes qui ne te sont pas hostiles te laissent un gîte pour la nuit : un terrier, un branchage, une anfractuosité. Six personnes, serrées. Une fois par jour.',
                ],
                $link('Racines gênantes', 'choix', 'taniere'),
            ],
        ],
        12 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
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
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_instruments' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_games' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_jobs' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
            ],
            'gains' => '4 points de maîtrise · 1 compétence · 1 capacité',
            'flavor' => 'Le bois répond. Pas toujours gentiment. Suffisamment pour fuir ou tendre une embuscade.',
            'masteries' => [
                'Points' => 'Tu as 4 points. Une expertise nommée par ton style (2 points), le métier de ton style s’il n’a pas été pris au niveau 6 (2 points), et des kits, des langues ou des jeux pour le reste, 1 point chacun (quatre au plus).',
            ],
            'style_masteries' => [
                'meute' => [
                    'Compétence' => 'Tu en choisis une parmi Dressage, Perception ou Nature.',
                    'Métier' => 'Chasseur, si tu ne l’as pas pris au niveau 6.',
                    'Expertise' => 'Nature, ou Dressage si tu maîtrises déjà Nature en expertise.',
                ],
                'racine' => [
                    'Compétence' => 'Tu en choisis une parmi Nature, Médecine ou Perspicacité.',
                    'Métier' => 'Paysan, si tu ne l’as pas pris au niveau 6.',
                    'Expertise' => 'Nature, ou Médecine si tu maîtrises déjà Nature en expertise.',
                ],
                'saison' => [
                    'Compétence' => 'Tu en choisis une parmi Survie, Nature ou Athlétisme.',
                    'Métier' => 'Chasseur, si tu ne l’as pas pris au niveau 6.',
                    'Expertise' => 'Nature, ou Survie si tu maîtrises déjà Nature en expertise.',
                ],
                'taniere' => [
                    'Compétence' => 'Tu en choisis une parmi Perception, Nature ou Discrétion.',
                    'Métier' => 'Bûcheron, si tu ne l’as pas pris au niveau 6.',
                    'Expertise' => 'Nature, ou Discrétion si tu maîtrises déjà Nature en expertise.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Le bois répond',
                    'type' => $freeSlot,
                    'pa' => '3',
                    'po' => '9',
                    'duration' => '1 minute',
                    'time_before_use_again' => '1 scène',
                    'effect' => 'En forêt, en jungle ou dans un marais, des racines, un pollen ou un essaim gênent un cercle de 3 m pendant une minute. Les créatures dedans ont le désavantage en Perception. Une fois par scène.',
                    'degrees' => [
                        ['required_level' => 15, 'note' => 'Cercle de 6 m', 'effect' => 'En forêt, en jungle ou dans un marais, des racines, un pollen ou un essaim gênent un cercle de 6 m pendant une minute. Les créatures dedans ont le désavantage en Perception. Une fois par scène.'],
                        ['required_level' => 20, 'note' => 'Terrain difficile', 'effect' => 'En forêt, en jungle ou dans un marais, des racines, un pollen ou un essaim gênent un cercle de 6 m pendant une minute. Les créatures dedans ont le désavantage en Perception, et le sol y est difficile. Une fois par scène.'],
                    ],
                ],
                $link('Façonnage de la pierre'),
                $link('Éveil', 'choix', 'meute'),
                $link('Lien télépathique', 'choix', 'meute'),
                [
                    'name' => 'Sève qui ferme',
                    'type' => $freeSlot,
                    'style' => 'racine',
                    'pa' => '2',
                    'time_before_use_again' => '1 jour par créature',
                    'is_magic' => false,
                    'effect' => 'En une minute, ou en combat, tu fermes une plaie qui n’est pas un sort : 1d4 points de vie, ou tu arrêtes un saignement naturel. Une fois par créature et par jour.',
                    'degrees' => [
                        ['required_level' => 15, 'note' => '1d8 PV', 'effect' => 'En une minute, ou en combat, tu fermes une plaie qui n’est pas un sort : 1d8 points de vie, ou tu arrêtes un saignement naturel. Une fois par créature et par jour.'],
                    ],
                ],
                $link('Communion avec la nature', 'choix', 'racine'),
                $link('Communion avec la nature', 'choix', 'saison'),
                $link('Lueur d\'espoir', 'choix', 'saison'),
                $link('Terrain hallucinatoire', 'choix', 'taniere'),
                $link('Coffre secret', 'choix', 'taniere'),
            ],
        ],
        15 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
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
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_instruments' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_games' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_jobs' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
            ],
            'gains' => '2 points de maîtrise · 1 aptitude · 1 capacité',
            'flavor' => 'Tu poses un cercle. Le camp tient. Les bêtes curieuses passent leur chemin.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Une expertise nommée par ton style (2 points), ou une compétence de ta liste et un kit, une langue ou un jeu, ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'meute' => [
                    'Compétence' => 'Une parmi Dressage, Perception ou Nature.',
                    'Expertise' => 'Nature si elle n’est pas prise, sinon Dressage.',
                ],
                'racine' => [
                    'Compétence' => 'Une parmi Nature, Médecine ou Perspicacité.',
                    'Expertise' => 'Nature si elle n’est pas prise, sinon Médecine.',
                ],
                'saison' => [
                    'Compétence' => 'Une parmi Survie, Nature ou Athlétisme.',
                    'Expertise' => 'Nature si elle n’est pas prise, sinon Athlétisme.',
                ],
                'taniere' => [
                    'Compétence' => 'Une parmi Perception, Nature ou Discrétion.',
                    'Expertise' => 'Nature si elle n’est pas prise, sinon Perception.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Vieux sentiers',
                    'type' => 'Passive',
                    'effect' => 'Un endroit naturel où tu as passé une nuit, tu le retrouves sans carte, même des années plus tard. En arrivant, tu sais ce qui y a changé : une coupe, un feu, une bête nouvelle.',
                ],
                [
                    'name' => 'Voix de la meute',
                    'type' => 'Réactive (une bête te menace)',
                    'style' => 'meute',
                    'reuse' => '1 fois par scène',
                    'effect' => 'Quand une bête non magique s’apprête à t’attaquer, tu gronds comme elle. Elle fait un jet de Sagesse, DD 18. En cas d’échec, elle recule et cherche une autre proie.',
                ],
                [
                    'name' => 'Racines profondes',
                    'type' => 'Passive',
                    'style' => 'racine',
                    'effect' => 'Les capacités de soin naturel que tu lances rendent 2 points de vie de plus. Une plante que tu as déjà nommée ne te pique pas la main.',
                ],
                [
                    'name' => 'L’année sur la peau',
                    'type' => 'Passive',
                    'style' => 'saison',
                    'effect' => 'Tu as l’avantage aux jets de sauvegarde contre l’épuisement et les intempéries naturelles. Le froid, la soif et la chaleur te prennent un jour plus tard que les autres.',
                ],
                [
                    'name' => 'Le lieu te connaît',
                    'type' => 'Contextuelle (lieu déjà habité)',
                    'style' => 'taniere',
                    'reuse' => '1 fois par jour',
                    'effect' => 'Dans un endroit naturel où tu as déjà dormi, le gîte est prêt pour six, une nuit. Les bêtes du lieu ne le dérangent pas. Pas un fortin.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Cercle de saison',
                    'type' => $freeSlot,
                    'pa' => '4',
                    'casting_time' => '1 heure',
                    'duration' => '8 heures',
                    'time_before_use_again' => '1 jour',
                    'effect' => 'En une heure, tu poses un camp en nature, plus sûr pendant huit heures : la veille, le temps, les bêtes curieuses. Pas un mur de Féca. Une fois par jour.',
                ],
                $link('Rêve'),
                [
                    'name' => 'Meute discrète',
                    'type' => $freeSlot,
                    'style' => 'meute',
                    'pa' => '4',
                    'duration' => '1 heure',
                    'time_before_use_again' => '1 jour',
                    'ritual_available' => true,
                    'effect' => 'Jusqu’à trois bêtes simples, déjà calmes, t’accompagnent une heure. Elles n’attaquent pas d’elles-mêmes. Une fois par jour.',
                    'degrees' => [
                        ['required_level' => 20, 'note' => 'Une journée', 'duration' => '1 jour', 'effect' => 'Jusqu’à trois bêtes simples, déjà calmes, t’accompagnent une journée. Elles n’attaquent pas d’elles-mêmes, mais elles défendent un allié à terre. Une fois par jour.'],
                    ],
                ],
                $link('Trouver un chemin', 'choix', 'meute'),
                $link('Guérison', 'choix', 'racine'),
                $link('Panacée', 'choix', 'racine'),
                [
                    'name' => 'L’averse attend',
                    'type' => $freeSlot,
                    'style' => 'saison',
                    'pa' => '4',
                    'time_before_use_again' => '1 jour',
                    'effect' => 'Une averse, un gel ou une chaleur du lieu attend que ton groupe ait traversé. Une heure de répit, pas plus. Une fois par jour. Pas un sort contre une tempête de classe.',
                ],
                $link('Trouver un chemin', 'choix', 'saison'),
                [
                    'name' => 'Seigneur·e d’un lieu',
                    'type' => $freeSlot,
                    'style' => 'taniere',
                    'pa' => '4',
                    'casting_time' => '8 heures',
                    'effect' => 'En une nuit, tu te lies à un territoire : une forêt, un marais, une île. Dedans, tu as l’avantage en Nature et en Perception. Dehors, plus rien. Un lieu à la fois. En changer coûte une autre nuit.',
                ],
                $link('Protections et sceaux', 'choix', 'taniere'),
            ],
        ],
        20 => [
            'offers' => [
                'skills' => [],
                'save' => null,
                'style_skills' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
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
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_instruments' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_games' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
                'style_jobs' => [
                    'meute' => [],
                    'racine' => [],
                    'saison' => [],
                    'taniere' => [],
                ],
            ],
            'gains' => '4 points : 2 achats parmi expertise, aptitude, capacité',
            'flavor' => 'Deux gestes de toujours, sans y penser. Le reste, les racines s’en souviennent.',
            'masteries' => [
                'Points' => 'Tu as 4 points et tu achètes deux des trois, 2 points chacun : une expertise nommée par ton style, une aptitude, une capacité.',
            ],
            'style_masteries' => [
                'meute' => ['Expertise' => 'Nature si elle n’est pas prise, sinon Dressage ou Perception.'],
                'racine' => ['Expertise' => 'Nature si elle n’est pas prise, sinon Médecine ou Perspicacité.'],
                'saison' => ['Expertise' => 'Nature si elle n’est pas prise, sinon Survie ou Athlétisme.'],
                'taniere' => ['Expertise' => 'Nature si elle n’est pas prise, sinon Discrétion ou Perception.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Enfant du lieu',
                    'type' => 'Contextuelle (lieu déjà lu)',
                    'reuse' => '1 fois par jour',
                    'effect' => 'Une fois par jour, dans un endroit naturel que tu as déjà lu, le lieu ne se retourne pas contre toi : un passage s’ouvre dans les ronces, une bête te laisse passer, une averse attend. Pas une armée. Pas un mur.',
                ],
                [
                    'name' => 'Guet de la meute',
                    'type' => 'Passive',
                    'style' => 'meute',
                    'effect' => 'Les bêtes du lieu te préviennent. En milieu naturel, toi et les allié·e·s à côté de toi ne pouvez pas être surpris par une créature qui n’est pas du lieu.',
                ],
                [
                    'name' => 'Vieille racine',
                    'type' => 'Passive',
                    'style' => 'racine',
                    'effect' => 'Ta cueillette, tes remèdes et tes antidotes prennent une minute au lieu de dix. Une fois par jour, une plante que tu as déjà nommée donne une deuxième dose.',
                ],
                [
                    'name' => 'Toutes les saisons',
                    'type' => 'Passive',
                    'style' => 'saison',
                    'effect' => 'Tu ignores les intempéries naturelles, même rudes : tempête, canicule, grand froid. Le groupe que tu mènes ne prend pas de fatigue à cause du temps.',
                ],
                [
                    'name' => 'Partout un terrier',
                    'type' => 'Contextuelle (repos en nature)',
                    'style' => 'taniere',
                    'effect' => 'Dans n’importe quel milieu naturel, en dix minutes, tu trouves un gîte que le lieu accepte. La nuit, aucune bête du lieu n’y entre, et un intrus doit réussir un test de Discrétion, DD 18, pour approcher sans te réveiller.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Le Monde des Douze te reconnaît',
                    'type' => $freeSlot,
                    'pa' => '6',
                    'effect' => 'Un esprit du lieu, un vieux Bouftou mythique ou une Sadida ancestrale te doit une audience. Une fois, avec le MJ. Pas un sort de contrôle de masse.',
                ],
                $link('Métamorphose suprême'),
                $link('Changement de forme', 'choix', 'meute'),
                $link('Communion avec la nature', 'choix', 'meute'),
                [
                    'name' => 'Clairière de poche',
                    'type' => $freeSlot,
                    'style' => 'racine',
                    'pa' => '4',
                    'casting_time' => '10 minutes',
                    'duration' => '8 heures',
                    'time_before_use_again' => '1 jour',
                    'ritual_available' => true,
                    'effect' => 'Tu déplies une clairière pour huit heures : de la mousse, de l’eau, le silence des prédateurs. Rien de ce qui y pousse ne reste. Une fois par jour.',
                ],
                $link('Guérison de groupe', 'choix', 'racine'),
                $link('Contrôle du climat', 'choix', 'saison'),
                $link('Changement de forme', 'choix', 'saison'),
                $link('Clairière de poche', 'choix', 'taniere'),
                $link('Excavation', 'choix', 'taniere'),
            ],
        ],
    ],
];
