<?php

declare(strict_types=1);

/**
 * Artiste — fiche au barème 2.4.6 (private/game/rules/.../2.4.6-enveloppe-de-progression.md).
 *
 * Quatre styles au niveau 3 : Musicien, Saltimbanque, Troubadour, Voyant. Rituel au 6 pour Musicien et Voyant.
 * Métiers : artisanat de scène seulement, ouvert à partir du niveau 6 (fermé au 1, le pot à 1 pt compense).
 * Expertises : compétences nommées par style, dès le niveau 9.
 * Écart assumé : Applaudissement est une signature imposée au niveau 1 (capacity_pick 2 = signature + 1 au choix).
 * Ton : docs/IA/TON.md.
 *
 * @return array<string, mixed>
 */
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
    'name' => 'Artiste',
    'importPageSlug' => 'import-specialization-artiste',
    'importPageTitle' => 'Spécialisation Artiste',
    'sectionSlugPrefix' => 'import-artiste',
    'shortDescription' => 'Tu joues, tu chantes, tu jongles ou tu tires les cartes. Socle commun au niveau 1, style au niveau 3.',
    'description' => 'Tu gagnes ta croûte sur une scène : une voix, un geste, une toile ou un jeu de cartes. Taverne d’Astrub, place de Bonta, rue de Brâkmar… on te regarde, et parfois on t’écoute vraiment.',
    'identity' => 'Tu es Artiste. Tu sais tenir l’attention d’une salle, d’une garde ou d’un allié. Tu encourages, tu détournes le regard, tu fais passer une émotion. Au niveau 1, tout le monde part du même socle. Au niveau 3, tu choisis ton style : Musicien, Saltimbanque, Troubadour ou Voyant.',
    'focus' => 'Spectacle, encouragement (Applaudissement), création, tavernes et rues',
    'characteristics' => 'Chance en premier. La seconde dépend de ton style au niveau 3.',
    'idealFor' => 'Ecaflip, Eniripsa, Pandawa, Roublard, Zobal — ou n’importe qui qui veut un métier de scène.',
    'difference' => 'Tu n’es pas là pour crocheter comme un Voleur, signer comme un Négociant, tenir une cour comme un Courtisan ou soigner une table comme un Eniripsa. Tes effets restent modestes.',
    'synergies' => [
        'Ecaflip' => 'Les cartes collent bien au Voyant.',
        'Eniripsa' => 'La voix : Musicien ou Troubadour.',
        'Pandawa' => 'Une taverne, c’est déjà une bonne scène.',
        'Roublard' => 'Détour et entrée : plutôt Saltimbanque.',
        'Zobal' => 'Masque et rôle, ça aide pour se déguiser.',
    ],
    'signature' => [
        'name' => 'Applaudissement',
        'summary' => 'Coût : 1 PA depuis la réserve de Wakfu. Un allié qui t’entend ou te voit (6 cases) gagne un dé sur son prochain jet d’attaque, de sauvegarde ou de compétence, jusqu’à la fin de son prochain tour. 1×/tour. Pas de cumul. Dé : 1d4 (1d6 au niveau 9, 1d8 au niveau 15). Au niveau 3, ton style change un peu l’usage.',
    ],
    'progression' => [
        1 => ['6 points de maîtrise', '2 compétences', '1 accessoire de scène', '1 sauvegarde (Chance)', '1 aptitude', 'Applaudissement + 1 capacité'],
        3 => ['3 points de maîtrise', 'Style', '2ᵉ sauvegarde (style)', '1 capacité'],
        6 => ['2 points de maîtrise', '1 compétence', '1 aptitude', '2 capacités', 'Rituel (Musicien, Voyant)'],
        9 => ['2 points de maîtrise', '1 aptitude', '1 capacité', 'Applaudissement 1d6'],
        12 => ['4 points de maîtrise', '1 compétence', '1 capacité'],
        15 => ['2 points de maîtrise', '1 aptitude', '1 capacité', 'Applaudissement 1d8'],
        20 => ['4 points : 2 achats parmi expertise, aptitude, capacité'],
    ],
    'styles_at' => 3,
    'styles' => [
        'musicien' => [
            'name' => 'Musicien',
            'blurb' => 'Tu joues d’un instrument ou tu chantes. Le rythme porte la salle.',
            'save' => 'Sagesse',
            'applaudissement' => 'Ta musique porte : deux allié·e·s qui t’entendent gagnent le dé au lieu d’un seul.',
            'ritual' => 6,
        ],
        'saltimbanque' => [
            'name' => 'Saltimbanque',
            'blurb' => 'Tu jongles, tu tombes exprès, tu te faufiles. Le corps fait le spectacle.',
            'save' => 'Agilité',
            'applaudissement' => 'Tu peux te cibler pour un jet d’Acrobaties, d’Escamotage ou de Discrétion.',
            'ritual' => null,
        ],
        'troubadour' => [
            'name' => 'Troubadour',
            'blurb' => 'Tu racontes, tu écris, tu trouves la phrase qui ouvre une porte.',
            'save' => 'Intelligence',
            'applaudissement' => 'L’allié peut voir le résultat du jet avant de dépenser le dé (avant que le MJ dise si c’est réussi ou raté).',
            'ritual' => null,
        ],
        'voyant' => [
            'name' => 'Voyant',
            'blurb' => 'Tu tires les cartes ou les runes. Tu donnes des indices — pas la vérité absolue.',
            'save' => 'Sagesse',
            'applaudissement' => '1×/scène, en réaction, tu peux dépenser un Applaudissement pour soustraire le dé au jet d’une créature qui t’entend (6 cases).',
            'ritual' => 6,
        ],
    ],
    'levels' => [
        1 => [
            'gains' => '6 points de maîtrise · 2 compétences · 1 accessoire de scène · 1 sauvegarde (Chance) · 1 aptitude · Applaudissement + 1 capacité',
            'flavor' => 'Tu poses ton instrument, ton masque, ton carnet ou tes cartes. La salle se tait une seconde.',
            'masteries' => [
                'Points' => 'Tu as 6 points à dépenser, 1 point par maîtrise : jusqu’à 2 langues, 2 instruments, 2 jeux et 1 kit d’art en plus de ton accessoire. Pas de métier à ce niveau.',
                'Langues' => 'Tu parles le commun, comme tout le monde.',
                'Outils' => 'Tu peux choisir un accessoire de scène parmi : un instrument, un masque, un carnet, du maquillage, un jeu de cartes.',
                'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Chance.',
                'Compétences' => 'Tu en choisis deux parmi : Représentation, Persuasion, Supercherie, Escamotage, Perspicacité.',
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Présence de scène',
                    'type' => $pick,
                    'effect' => '1×/scène, hors combat : avantage à un test de Chance pour qu’on t’écoute ou qu’on te laisse commencer ta représentation.',
                ],
                [
                    'name' => 'Habitude de la route',
                    'type' => $pick,
                    'effect' => 'En ville ou sur la route, avantage aux tests de Chance pour trouver un toit simple ou un repas contre une courte représentation. Ça ne garantit pas qu’on te paie bien.',
                ],
                [
                    'name' => 'Main légère',
                    'type' => $pick,
                    'effect' => 'Quand tu rates un test d’Escamotage ou de Supercherie lié à un tour de scène, tu peux relancer le dé une fois (garder le second). 1×/scène.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Applaudissement',
                    'type' => 'garantie',
                    'pa' => '1',
                    'effect' => 'Un allié qui t’entend ou te voit (9 m) gagne 1d4 sur son prochain jet d’attaque, de sauvegarde ou de compétence, jusqu’à la fin de son prochain tour. 1×/tour. Pas de cumul.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Dé 1d6',
                            'effect' => 'Un allié qui t’entend ou te voit (9 m) gagne 1d6 sur son prochain jet d’attaque, de sauvegarde ou de compétence, jusqu’à la fin de son prochain tour. 1×/tour. Pas de cumul.',
                        ],
                        [
                            'required_level' => 15,
                            'note' => 'Dé 1d8',
                            'effect' => 'Un allié qui t’entend ou te voit (9 m) gagne 1d8 sur son prochain jet d’attaque, de sauvegarde ou de compétence, jusqu’à la fin de son prochain tour. 1×/tour. Pas de cumul.',
                        ],
                    ],
                ],
                $link('Ami·e·s'),
                $link('Illusion mineure'),
                $link('Message'),
                $link('Texte illusoire'),
                $link('Assistance'),
            ],
        ],
        3 => [
            'gains' => '3 points de maîtrise · Style · 2ᵉ sauvegarde (style) · 1 capacité',
            'flavor' => 'On commence à te reconnaître. Tu choisis comment tu te produis.',
            'unlock_style' => true,
            'masteries' => [
                'Points' => 'Tu as 3 points. Jusqu’à 2 compétences à 1 point (liste du niveau 1 ou de ton style), le reste en langues, instruments, jeux ou kit d’art, 1 point chacun.',
                'Style' => 'Choisis Musicien, Saltimbanque, Troubadour ou Voyant. Ce choix est définitif. Il te donne ta 2ᵉ sauvegarde.',
            ],
            'style_masteries' => [
                'musicien' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Sagesse.',
                    'Compétences' => 'Tu peux en prendre parmi la liste du niveau 1, Perception ou Médecine. Les instruments sont mis en avant.',
                ],
                'saltimbanque' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Agilité.',
                    'Compétences' => 'Tu peux en prendre parmi la liste du niveau 1, Acrobaties, Athlétisme ou Discrétion. Les kits de costume et de maquillage sont mis en avant.',
                ],
                'troubadour' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Intelligence.',
                    'Compétences' => 'Tu peux en prendre parmi la liste du niveau 1, Histoire ou Investigation. Les langues sont mises en avant.',
                ],
                'voyant' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Sagesse.',
                    'Compétences' => 'Tu peux en prendre parmi la liste du niveau 1, Arcanes ou Religion. Les jeux (cartes, runes) sont mis en avant.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Numéro de scène',
                    'ritual_available' => true,
                    'type' => $pick,
                    'archetype_variants' => [
                        'musicien' => [
                            'name' => 'Contre-refrain',
                            'pa' => '1',
                            'effect' => 'Réaction. Toi et un allié dans 9 m qui t’entendent : avantage aux sauvegardes contre la peur et le charme jusqu’à la fin de ton prochain tour. 1×/scène.',
                        ],
                        'saltimbanque' => [
                            'name' => 'Culbute',
                            'pa' => '1',
                            'effect' => 'Tu te déplaces de 5 m. Le prochain test pour te plaquer ou te saisir a un désavantage. 1×/tour.',
                        ],
                        'troubadour' => [
                            'name' => 'Vers qui ouvre',
                            'effect' => 'Après une minute de récit ou de lecture, avantage au prochain test d’Histoire, d’Investigation ou de Perspicacité lié à ce qui se passe. 1×/scène.',
                        ],
                        'voyant' => [
                            'name' => 'Petit tirage',
                            'pa' => '1',
                            'effect' => 'Le MJ te donne un présage court (oui / non / vague) sur une action qui arrive bientôt. 1×/scène.',
                        ],
                    ],
                ],
                $link('Silence', 'choix', 'musicien'),
                $link('Apaisement des émotions', 'choix', 'musicien'),
                [
                    'name' => 'Fou rire',
                    'type' => $pick,
                    'style' => 'saltimbanque',
                    'pa' => '2',
                    'time_before_use_again' => '1×/scène',
                    'effect' => 'Une créature qui t’entend et te voit fait un jet de Sagesse. Si elle le rate, elle perd sa prochaine action à rire. Les bêtes et les morts-vivants n’y sont pas sensibles. 1×/scène.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Deux créatures',
                            'effect' => 'Jusqu’à deux créatures qui t’entendent et te voient font un jet de Sagesse. Celles qui le ratent perdent leur prochaine action à rire. Les bêtes et les morts-vivants n’y sont pas sensibles. 1×/scène.',
                        ],
                    ],
                ],
                $link('Saut', 'choix', 'saltimbanque'),
                $link('Charme personne', 'choix', 'troubadour'),
                $link('Compréhension des langues', 'choix', 'troubadour'),
                $link('Voir l\'invisible', 'choix', 'voyant'),
                $link('Augure', 'choix', 'voyant'),
                $link('Déguisement'),
                [
                    'name' => 'Fausse note utile',
                    'type' => $pick,
                    'pa' => '1',
                    'time_before_use_again' => '1×/scène',
                    'effect' => 'Tu rates exprès : une fausse note, une chute, une réplique de travers. Un public, une garde ou un hôte regarde vers toi. Un allié a l’avantage à son prochain test de Discrétion ou d’Escamotage. 1×/scène.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Deux allié·e·s',
                            'effect' => 'Tu rates exprès : une fausse note, une chute, une réplique de travers. Un public, une garde ou un hôte regarde vers toi. Jusqu’à deux allié·e·s ont l’avantage à leur prochain test de Discrétion ou d’Escamotage. 1×/scène.',
                        ],
                    ],
                ],
            ],
        ],
        6 => [
            'gains' => '2 points de maîtrise · 1 compétence · 1 aptitude · 2 capacités · Rituel (Musicien, Voyant)',
            'flavor' => 'Tu n’as plus besoin de forcer. Les gens viennent d’eux-mêmes.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Soit 1 métier d’artisanat de scène (Tailleur, Sculpteur, Bijoutier, Calligraphe), soit 2 maîtrises à 1 point parmi langues, instruments, jeux ou kit d’art. Pas de métier de récolte.',
            ],
            'style_masteries' => [
                'musicien' => ['Compétence' => 'Une parmi Représentation, Persuasion, Perception ou Médecine.'],
                'saltimbanque' => ['Compétence' => 'Une parmi Acrobaties, Athlétisme, Escamotage ou Dressage.'],
                'troubadour' => ['Compétence' => 'Une parmi Histoire, Investigation, Persuasion ou Intimidation.'],
                'voyant' => ['Compétence' => 'Une parmi Perspicacité, Arcanes, Religion ou Perception.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'À l’unisson',
                    'type' => 'Contextuelle (représentation)',
                    'effect' => 'Quand un allié t’aide à un test de Représentation, tu ajoutes ton bonus de maîtrise au résultat. L’avantage que donne l’aide reste.',
                ],
                [
                    'name' => 'Oreille absolue',
                    'type' => 'Passive',
                    'style' => 'musicien',
                    'effect' => 'Tu reconnais une voix, un pas ou un instrument déjà entendus. Avantage aux tests de Perception qui reposent sur l’ouïe. Une voix imitée ou déguisée se perce sur un test de Perspicacité, DD 15.',
                ],
                [
                    'name' => 'Chute amortie',
                    'type' => 'Réactive (quand tu tombes)',
                    'style' => 'saltimbanque',
                    'effect' => 'Tu retombes debout. Tu ignores les dégâts d’une chute de 6 m ou moins, et tu divises par deux ceux d’une chute plus haute.',
                ],
                [
                    'name' => 'Mémoire de conteur',
                    'type' => 'Passive',
                    'style' => 'troubadour',
                    'effect' => 'Tu retiens mot pour mot un texte lu ou une conversation entendue d’au plus 10 minutes. Tu peux la répéter jusqu’à ton prochain repos long.',
                ],
                [
                    'name' => 'Pressentiment',
                    'type' => 'Passive',
                    'style' => 'voyant',
                    'effect' => 'Tu as l’avantage aux jets d’initiative. Si le groupe est pris par surprise, tu ne l’es pas, à moins d’être endormi·e.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Rappel de refrain',
                    'type' => $pick,
                    'style' => 'musicien',
                    'time_before_use_again' => '1×/scène',
                    'effect' => 'Tu reprends une émotion déjà posée dans la salle. Tu relances un test de Représentation ou de Persuasion raté, sauf sur un 1 au dé. 1×/scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Pour un allié',
                            'effect' => 'Tu reprends une émotion déjà posée dans la salle. Toi ou un allié qui t’entend relancez un test de Représentation, de Persuasion ou de Supercherie raté, sauf sur un 1 au dé. 1×/scène.',
                        ],
                    ],
                ],
                $link('Comédien·ne', 'choix', 'musicien'),
                $link('Pattes d\'araignée', 'choix', 'saltimbanque'),
                $link('Invisibilité', 'choix', 'saltimbanque'),
                $link('Langues', 'choix', 'troubadour'),
                $link('Bouche magique', 'choix', 'troubadour'),
                $link('Détection des pensées', 'choix', 'voyant'),
                $link('Clairvoyance', 'choix', 'voyant'),
                $link('Suggestion'),
                $link('Image majeure'),
            ],
        ],
        9 => [
            'gains' => '2 points de maîtrise · 1 aptitude · 1 capacité · Applaudissement 1d6',
            'flavor' => 'Ton Applaudissement porte plus loin. Ton numéro à toi devient une habitude.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Soit 1 expertise (2 points) sur une compétence de ton style que tu maîtrises déjà, soit 1 compétence (1 point) et 1 langue, instrument, jeu ou kit, soit 2 de ces maîtrises.',
                'Applaudissement' => 'Ton dé d’Applaudissement passe à 1d6.',
            ],
            'style_masteries' => [
                'musicien' => ['Expertise ou compétence' => 'Expertise possible en Représentation ou en Persuasion. Sinon une compétence parmi Représentation, Persuasion ou Perception.'],
                'saltimbanque' => ['Expertise ou compétence' => 'Expertise possible en Acrobaties ou en Escamotage. Sinon une compétence parmi Acrobaties, Discrétion ou Escamotage.'],
                'troubadour' => ['Expertise ou compétence' => 'Expertise possible en Histoire ou en Persuasion. Sinon une compétence parmi Histoire, Investigation ou Supercherie.'],
                'voyant' => ['Expertise ou compétence' => 'Expertise possible en Perspicacité. Sinon une compétence parmi Perspicacité, Arcanes ou Religion.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Oreille du public',
                    'type' => 'Passive',
                    'effect' => 'Sur un test d’outil ou de compétence que tu ne maîtrises pas, tu n’as pas le désavantage du « jamais vu ». Tu n’as pas l’expertise non plus : tu improvises juste assez.',
                ],
                [
                    'name' => 'Manipulateur subtil',
                    'type' => 'Contextuelle (scène sociale)',
                    'effect' => 'Devant une salle, une cour ou une table : avantage aux tests de Chance (Persuasion, Supercherie) pour faire croire une émotion. Pas pour faire signer un contrat. On peut encore te démasquer.',
                ],
                [
                    'name' => 'Voix qui porte',
                    'type' => 'Passive',
                    'style' => 'musicien',
                    'effect' => 'Ta voix et ton instrument portent à 60 m sans forcer. Les capacités d’Artiste qui demandent qu’on t’entende ont leur portée doublée.',
                ],
                [
                    'name' => 'Équilibre parfait',
                    'type' => 'Passive',
                    'style' => 'saltimbanque',
                    'effect' => 'Tu marches sur une corde, une poutre ou un toit glissant à vitesse normale, sans test. Avantage aux sauvegardes pour ne pas être renversé·e ou poussé·e.',
                ],
                [
                    'name' => 'Répartie',
                    'type' => 'Réactive (on te provoque, te ment ou te moque en public)',
                    'style' => 'troubadour',
                    'reuse' => '1×/scène',
                    'effect' => 'Tu réponds du tac au tac. Tu as l’avantage au prochain test social contre cette personne pendant la scène. 1×/scène.',
                ],
                [
                    'name' => 'Sommeil clairvoyant',
                    'ritual_available' => true,
                    'type' => 'Contextuelle (repos long)',
                    'style' => 'voyant',
                    'reuse' => '1×/repos long',
                    'effect' => 'Pendant un repos long, tu rêves d’un lieu ou d’une personne que tu connais. Au réveil, le MJ te donne une image vraie et récente de ce lieu ou de cette personne. Pas un plan, pas un nom.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Tour de maître',
                    'type' => $pick,
                    'archetype_variants' => [
                        'musicien' => [
                            'name' => 'Entracte',
                            'effect' => 'Pendant un repos court, 10 minutes de musique ou de chant : jusqu’à 6 allié·e·s qui t’entendent gagnent 1d6 PV temporaires. 1×/repos.',
                        ],
                        'saltimbanque' => [
                            'name' => 'Jonglage de détournement',
                            'pa' => '2',
                            'effect' => 'Coût : 2 PA depuis la réserve de Wakfu. Une créature qui te voit a un désavantage à sa prochaine attaque contre un allié (pas contre toi). 1×/scène.',
                        ],
                        'troubadour' => [
                            'name' => 'Contre-réplique',
                            'ritual_available' => true,
                            'pa' => '1',
                            'effect' => 'Réaction. Coût : 1 PA depuis la réserve de Wakfu. Un allié dans 6 cases relance un jet de sauvegarde de Sagesse contre la peur ou le charme. 1×/scène.',
                        ],
                        'voyant' => [
                            'name' => 'Mauvais présage',
                            'pa' => '2',
                            'effect' => 'Coût : 2 PA depuis la réserve de Wakfu. Une créature qui t’entend a un désavantage à son prochain jet d’attaque ou de sauvegarde. 1×/scène.',
                        ],
                    ],
                ],
                $link('Confusion', 'choix', 'musicien'),
                $link('Liberté de mouvement', 'choix', 'saltimbanque'),
                [
                    'name' => 'Costume qui tient',
                    'type' => $pick,
                    'style' => 'saltimbanque',
                    'casting_time' => '10 minutes',
                    'is_magic' => false,
                    'effect' => 'En 10 minutes, tu habilles un déguisement qui tient 8 heures sans retouche, même sous la pluie ou après une course. Celui qui t’examine de près fait un test de Perspicacité, DD 18.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Pour un allié',
                            'effect' => 'En 10 minutes, tu habilles un déguisement qui tient 8 heures sans retouche, même sous la pluie ou après une course. Tu peux le poser sur toi ou sur un allié consentant. Celui qui examine le porteur de près fait un test de Perspicacité, DD 18.',
                        ],
                    ],
                ],
                $link('Zone de vérité', 'choix', 'troubadour'),
                $link('Divination', 'choix', 'voyant'),
                [
                    'name' => 'Rêvevin',
                    'ritual_available' => true,
                    'type' => $pick,
                    'duration' => '1 minute',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Hors combat, tu imprègnes une bouteille. Jusqu’à huit créatures qui en boivent partagent un souvenir, un rêve ou un message d’une minute, que tu choisis. 1×/jour.',
                ],
                $link('Envoi de message'),
            ],
        ],
        12 => [
            'gains' => '4 points de maîtrise · 1 compétence · 1 capacité',
            'flavor' => 'On raconte déjà des choses sur toi. À toi de choisir lesquelles restent.',
            'masteries' => [
                'Points' => 'Tu as 4 points. Au choix : 1 expertise (2 points, compétences de ton style au niveau 9), 1 métier d’artisanat de scène (2 points), et jusqu’à 4 langues, instruments, jeux ou kits à 1 point.',
            ],
            'style_masteries' => [
                'musicien' => [
                    'Compétence' => 'Une parmi Représentation, Persuasion, Perception ou Médecine.',
                    'Métier' => 'Si tu prends un métier : Sculpteur, pour tailler et réparer tes instruments.',
                ],
                'saltimbanque' => [
                    'Compétence' => 'Une parmi Acrobaties, Athlétisme, Discrétion ou Escamotage.',
                    'Métier' => 'Si tu prends un métier : Tailleur, pour tes costumes et tes masques.',
                ],
                'troubadour' => [
                    'Compétence' => 'Une parmi Histoire, Investigation, Persuasion ou Supercherie.',
                    'Métier' => 'Si tu prends un métier : Calligraphe, pour tes affiches, tes recueils et tes lettres.',
                ],
                'voyant' => [
                    'Compétence' => 'Une parmi Perspicacité, Arcanes, Religion ou Perception.',
                    'Métier' => 'Si tu prends un métier : Bijoutier, pour tes runes, tes talismans et tes jeux de cartes.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                $link('Lueur d\'espoir', 'choix', 'musicien'),
                $link('Rêve', 'choix', 'musicien'),
                $link('Tromperie', 'choix', 'saltimbanque'),
                [
                    'name' => 'Ombres de coulisse',
                    'type' => $pick,
                    'style' => 'saltimbanque',
                    'pa' => '2',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu disparais dans un décor, une foule ou un rideau. Jusqu’à ton prochain tour, on t’a perdu·e de vue. Ça ne marche pas en terrain nu. 1×/scène.',
                ],
                $link('Modification de mémoire', 'choix', 'troubadour'),
                $link('Dominer un humanoïde', 'choix', 'troubadour'),
                $link('Scrutation', 'choix', 'voyant'),
                $link('Localiser une créature', 'choix', 'voyant'),
                [
                    'name' => 'Légende',
                    'type' => $pick,
                    'casting_time' => '10 minutes',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'Tu nommes une personne, un lieu ou un objet connus. En 10 minutes, tu retrouves ce que la rumeur en dit : assez pour jouer, pas assez pour un dossier. 1×/scène.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => '1 minute',
                            'casting_time' => '1 minute',
                            'effect' => 'Tu nommes une personne, un lieu ou un objet connus. En 1 minute, tu retrouves ce que la rumeur en dit : assez pour jouer, pas assez pour un dossier. 1×/scène.',
                        ],
                        [
                            'required_level' => 20,
                            'note' => 'Un fait sûr en plus',
                            'casting_time' => '1 minute',
                            'effect' => 'Tu nommes une personne, un lieu ou un objet connus. En 1 minute, tu retrouves ce que la rumeur en dit : assez pour jouer, pas assez pour un dossier. Le MJ y ajoute un fait sûr, même peu connu. 1×/scène.',
                        ],
                    ],
                ],
                $link('Lien télépathique'),
            ],
        ],
        15 => [
            'gains' => '2 points de maîtrise · 1 aptitude · 1 capacité · Applaudissement 1d8',
            'flavor' => 'Un geste, et la salle se lève. Un autre, et elle s’assoit.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Soit 1 expertise (2 points), soit 1 compétence de ta liste (1 point) et 1 langue, instrument, jeu ou kit, soit 2 de ces maîtrises.',
                'Applaudissement' => 'Ton dé d’Applaudissement passe à 1d8.',
            ],
            'style_masteries' => [
                'musicien' => ['Expertise ou compétence' => 'Expertise possible en Représentation, Persuasion ou Perception. Sinon une compétence de ta liste.'],
                'saltimbanque' => ['Expertise ou compétence' => 'Expertise possible en Acrobaties, Athlétisme ou Discrétion. Sinon une compétence de ta liste.'],
                'troubadour' => ['Expertise ou compétence' => 'Expertise possible en Investigation, Supercherie ou Persuasion. Sinon une compétence de ta liste.'],
                'voyant' => ['Expertise ou compétence' => 'Expertise possible en Arcanes, Religion ou Perspicacité. Sinon une compétence de ta liste.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Légende vivante',
                    'type' => 'Contextuelle (réputation)',
                    'reuse' => '1×/jour',
                    'effect' => '1×/jour, quand quelqu’un a entendu parler de toi, avantage au premier test social de la scène avec cette personne.',
                ],
                [
                    'name' => 'Voix inébranlable',
                    'ritual_available' => true,
                    'type' => 'Passive',
                    'style' => 'musicien',
                    'effect' => 'Tant que tu peux chanter ou jouer, tu as l’avantage aux sauvegardes contre le charme et la peur. Un sort de silence ne coupe que ta voix, pas ton instrument.',
                ],
                [
                    'name' => 'Contorsionniste',
                    'type' => 'Passive',
                    'style' => 'saltimbanque',
                    'effect' => 'Tu passes par un trou large comme ta tête. Avantage aux tests pour te libérer d’une saisie, de liens ou de menottes.',
                ],
                [
                    'name' => 'Seconde tirade',
                    'type' => 'Réactive (un test de Persuasion ou de Supercherie rate)',
                    'style' => 'troubadour',
                    'reuse' => '1×/scène',
                    'effect' => 'Ton interlocuteur ne se fâche pas. Tu peux retenter une fois avec un autre argument, dans la même scène. 1×/scène.',
                ],
                [
                    'name' => 'Lecture des mains',
                    'type' => 'Contextuelle (tu tiens la main de quelqu’un)',
                    'style' => 'voyant',
                    'reuse' => '1×/scène',
                    'effect' => 'Tu lis une main pendant une minute. Le MJ te dit une émotion forte que la personne cache : peur, honte, espoir. Pas une pensée, pas un nom. 1×/scène.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Grande première',
                    'type' => $pick,
                    'archetype_variants' => [
                        'musicien' => [
                            'name' => 'Salle entière en chœur',
                            'pa' => '3',
                            'effect' => 'Coût : 3 PA depuis la réserve de Wakfu. Jusqu’à six créatures qui t’entendent et te comprennent : tu leur souffles une action simple et raisonnable (approchez, attendez, regardez ailleurs). Un seul jet de Sagesse pour le groupe (le plus haut) pour résister. Pas de mise en danger évidente. 1×/scène.',
                        ],
                        'saltimbanque' => [
                            'name' => 'Cascade finale',
                            'pa' => '3',
                            'effect' => 'Coût : 3 PA depuis la réserve de Wakfu. Tu te déplaces jusqu’à ta vitesse. Les tests de tacle contre toi ont un désavantage. Un allié adjacent qui t’entend gagne un Applaudissement sans en payer le coût. 1×/scène.',
                        ],
                        'troubadour' => [
                            'name' => 'Mot d’ordre',
                            'pa' => '3',
                            'effect' => 'Coût : 3 PA depuis la réserve de Wakfu. Jusqu’à six créatures qui te comprennent : avantage à leur prochain test de Persuasion ou d’Intimidation lié à ta phrase. 1×/scène.',
                        ],
                        'voyant' => [
                            'name' => 'Fil du destin',
                            'pa' => '3',
                            'effect' => 'Coût : 3 PA depuis la réserve de Wakfu. Un allié dans 6 cases peut relancer un jet d’attaque, de sauvegarde ou de compétence qu’il vient de faire. Il garde le second. 1×/scène.',
                        ],
                    ],
                ],
                $link('Danse irrésistible', 'choix', 'musicien'),
                $link('Vol', 'choix', 'saltimbanque'),
                [
                    'name' => 'Festin des héros',
                    'type' => $pick,
                    'style' => 'troubadour',
                    'casting_time' => '1 heure',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Une heure de table, de récits et de chansons. Jusqu’à huit créatures qui y participent ignorent un niveau de fatigue et gagnent 1d4 PV temporaires jusqu’à leur prochain repos. 1×/jour.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => '2d4 PV, avantage peur',
                            'effect' => 'Une heure de table, de récits et de chansons. Jusqu’à huit créatures qui y participent ignorent un niveau de fatigue, gagnent 2d4 PV temporaires et ont l’avantage aux sauvegardes contre la peur jusqu’à leur prochain repos. 1×/jour.',
                        ],
                    ],
                ],
                $link('Vision suprême', 'choix', 'voyant'),
                $link('Trouver un chemin', 'choix', 'voyant'),
                [
                    'name' => 'Public conquis',
                    'type' => $pick,
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Après une représentation d’au moins 10 minutes, jusqu’à six spectateur·rice·s ordinaires te doivent une faveur mineure : ouvrir une porte, se taire, te raccompagner. Pas un noble, pas un contrat. 1×/jour.',
                ],
                $link('Image projetée'),
            ],
        ],
        20 => [
            'gains' => '4 points : 2 achats parmi expertise, aptitude, capacité',
            'flavor' => 'Deux gestes, et c’est réglé. Le reste, tu l’as déjà joué mille fois.',
            'masteries' => [
                'Points' => 'Tu as 4 points. Tu achètes deux des trois, 2 points chacun : une expertise, une aptitude ci-dessous, une capacité ci-dessous.',
            ],
            'style_masteries' => [
                'musicien' => ['Expertise' => 'Une expertise parmi Représentation, Persuasion, Perception ou Médecine, sur une compétence que tu maîtrises déjà.'],
                'saltimbanque' => ['Expertise' => 'Une expertise parmi Acrobaties, Athlétisme, Discrétion ou Escamotage, sur une compétence que tu maîtrises déjà.'],
                'troubadour' => ['Expertise' => 'Une expertise parmi Histoire, Investigation, Persuasion ou Supercherie, sur une compétence que tu maîtrises déjà.'],
                'voyant' => ['Expertise' => 'Une expertise parmi Perspicacité, Arcanes, Religion ou Perception, sur une compétence que tu maîtrises déjà.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Dernier rappel',
                    'type' => 'Contextuelle (fin de représentation)',
                    'reuse' => '1×/jour',
                    'effect' => 'Quand tu finis une représentation devant un public, il te rappelle. Tu récupères l’usage d’une aptitude ou d’une capacité 1×/scène que tu as déjà utilisée. 1×/jour.',
                ],
                [
                    'name' => 'Note tenue',
                    'type' => 'Réactive (une créature qui t’entend résiste à ta capacité)',
                    'style' => 'musicien',
                    'reuse' => '1×/scène',
                    'effect' => 'Tu tiens la note. La créature fait sa sauvegarde avec un désavantage. 1×/scène.',
                ],
                [
                    'name' => 'Grimpe de foire',
                    'type' => 'Passive',
                    'style' => 'saltimbanque',
                    'effect' => 'Tu grimpes à ta vitesse normale, sans test, sur toute surface qui a des prises. Une fois accroché·e, tu gardes une main libre.',
                ],
                [
                    'name' => 'Version officielle',
                    'type' => 'Contextuelle (récit de 10 minutes)',
                    'style' => 'troubadour',
                    'reuse' => '1×/jour',
                    'effect' => 'Tu racontes un fait en 10 minutes. Ceux qui t’ont écouté retiennent ta version. Pour en douter, test de Perspicacité, DD 18. 1×/jour.',
                ],
                [
                    'name' => 'Présage écrit',
                    'type' => 'Contextuelle (repos long)',
                    'style' => 'voyant',
                    'reuse' => '1×/repos long',
                    'effect' => 'Au réveil d’un repos long, tu lances un d20 et tu notes le résultat. Une fois avant ton prochain repos long, tu remplaces par ce résultat un jet d’une créature que tu vois.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Apothéose',
                    'type' => $pick,
                    'pa' => '6',
                    'duration' => '1 minute',
                    'time_before_use_again' => '1×/jour',
                    'effect' => '1×/jour. Pendant une minute, les alliés qui te voient ou t’entendent ont l’avantage à tous leurs jets, et la première attaque contre toi rate.',
                ],
                [
                    'name' => 'Théâtre de poche',
                    'type' => $pick,
                    'pa' => '6',
                    'duration' => '8 heures',
                    'time_before_use_again' => '1×/jour',
                    'effect' => 'Tu déplies une salle hors du Monde pour 8 heures : planches, lumières, coulisses, silence dehors. Toi et jusqu’à huit invité·e·s y entrez par une porte que toi seul·e vois. Rien de ce qui y est créé ne reste après. 1×/jour.',
                ],
                $link('Harmonique miraculeuse', 'choix', 'musicien'),
                $link('Mot de pouvoir étourdissant', 'choix', 'musicien'),
                $link('Changement de forme', 'choix', 'saltimbanque'),
                [
                    'name' => 'Numéro sans filet',
                    'type' => $pick,
                    'style' => 'saltimbanque',
                    'pa' => '3',
                    'duration' => '1 minute',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Pendant une minute, tu ignores le terrain difficile et les chutes de moins de 18 m. Les tests de tacle contre toi ratent, et les attaques contre toi ont un désavantage. 1×/jour.',
                ],
                $link('Suggestion de groupe', 'choix', 'troubadour'),
                $link('Illusion programmée', 'choix', 'troubadour'),
                $link('Contingence', 'choix', 'voyant'),
                $link('Esprit impénétrable', 'choix', 'voyant'),
            ],
        ],
    ],
];
