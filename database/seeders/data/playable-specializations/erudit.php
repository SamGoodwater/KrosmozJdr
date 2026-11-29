<?php

declare(strict_types=1);

/**
 * Érudit — fiche au barème 2.4.6 (enveloppe de progression), jouable.
 *
 * Signature : Identification (imposée au niveau 1, plus une capacité au choix). Dès le niveau 3, chaque style
 * (archiviste, arcaniste, naturaliste, diplomate) a ses maîtrises, ses capacités et ses aptitudes ; les capacités
 * montent par paliers (`degrees`).
 *
 * Écarts au barème, et ce qu’ils compensent :
 * - Rituel : Archiviste / Arcaniste / Naturaliste dès le niveau 1 ; Diplomate au niveau 3 (cf. 2.4.6).
 * - Métier fermé au niveau 1 (l’Érudit n’est pas une spé-métier) : la marge passe en instruments (jusqu’à 2).
 * - Métier savant ouvert aux niveaux 6 et 12 seulement : 0 à 2 sur la carrière.
 * - Pas de trait aux niveaux 12, 15 et 20 : l’Érudit ne change pas de corps.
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
    'name' => 'Érudit',
    'importPageSlug' => 'import-specialization-erudit',
    'importPageTitle' => 'Spécialisation Érudit',
    'sectionSlugPrefix' => 'import-erudit',
    'shortDescription' => 'Spécialisation centrée sur le savoir, la magie et l’analyse.',
    'description' => 'Tu as une connaissance large des sciences, et un domaine où l’on te cite. Bibliothèques de Bonta, grimoires, débats de cour : tu lis le monde pour le rendre intelligible.',
    'identity' => 'En tant qu’Érudit, tu as une connaissance multiple des sciences, mais tu maîtrises un domaine en particulier. Les autres viennent te chercher pour cette expertise, et te citent en référence. Domaines typiques : physique et parfums ; astronomie et mathématiques ; Wakfu et savoirs interdits ; théologie et histoire ; cultures et géographie ; philosophie et littérature — ou un autre, si le MJ l’accepte.',
    'focus' => 'Savoir, analyse, magie utilitaire, milieux de pouvoir',
    'characteristics' => 'Intelligence (principale). Sagesse pour lire les gens et les signes.',
    'idealFor' => 'Xélor, Huppermage, Eniripsa, tout mage qui veut un métier hors des sorts de classe ; un Iop Érudit qui allie le fer et le livre.',
    'difference' => 'L’Érudit n’est pas un 13ᵉ sort de classe, ni un grimoire D&D recopié. Tes capacités servent à chercher, nommer, décrypter, négocier. Tu ne remplaces pas le Dévot pour soigner, ni le Courtisan pour tenir une salle à toi seul.',
    'synergies' => [
        'Xélor' => 'Mage intellectuel : recherche, horloges, archives temporelles.',
        'Huppermage' => 'Runes, contrastes, lecture du Wakfu.',
        'Eniripsa' => 'Diagnostic, langues, savoir médical.',
        'Iop' => 'Le fer et le livre : tu frappes, puis tu expliques pourquoi ça marchait.',
    ],
    'progression' => [
        1 => ['6 points de maîtrise', '2 compétences', '1 kit offert', '1 sauvegarde (Intelligence)', '1 aptitude', 'Identification + 1 capacité', 'Rituel (sauf Diplomate)'],
        3 => ['3 points de maîtrise', 'Style', '2ᵉ sauvegarde (style)', '1 capacité', 'Rituel (Diplomate)'],
        6 => ['2 points de maîtrise', '1 compétence', '1 aptitude', '2 capacités'],
        9 => ['2 points de maîtrise', 'Expertise possible', '1 aptitude', '1 capacité'],
        12 => ['4 points de maîtrise', '1 compétence', '1 capacité'],
        15 => ['2 points de maîtrise', 'Expertise possible', '1 aptitude', '1 capacité'],
        20 => ['4 points de maîtrise', '2 achats parmi expertise, aptitude, capacité'],
    ],
    'styles_at' => 3,
    'styles' => [
        'archiviste' => [
            'name' => 'Archiviste',
            'blurb' => 'Histoire, archives, langues mortes. Tu fouilles les cryptes et les registres, et tu sais où se cache la page arrachée.',
            'save' => 'l’Agilité',
            'ritual' => 1,
        ],
        'arcaniste' => [
            'name' => 'Arcaniste',
            'blurb' => 'Le Wakfu est ton sujet d’étude. Tu analyses un sort, tu le défais, tu en lances d’utiles, et tu tiens bon pendant qu’il agit.',
            'save' => 'la Vitalité',
            'ritual' => 1,
        ],
        'naturaliste' => [
            'name' => 'Naturaliste',
            'blurb' => 'Plantes, bêtes, maladies. Tu soignes avec ce qui pousse et tu nommes ce qui mord avant qu’il morde.',
            'save' => 'la Force',
            'ritual' => 1,
        ],
        'diplomate' => [
            'name' => 'Diplomate',
            'blurb' => 'Cours, ambassades, traités. Tu parles la langue de l’autre, et tu sais quand il ment dans la tienne.',
            'save' => 'la Chance',
            'ritual' => 3,
        ],
    ],
    'levels' => [
        1 => [
            'gains' => '6 points de maîtrise · 2 compétences · 1 kit offert · 1 sauvegarde (Intelligence) · 1 aptitude · Identification + 1 capacité · rituel (sauf Diplomate)',
            'flavor' => 'Tu poses plume, encrier et grimoire. Ton premier geste d’érudit, c’est de nommer ce que tu vois.',
            'masteries' => [
                'Points' => 'Tu as 6 points. À 1 point chacun : jusqu’à deux langues, un outil de ton domaine, jusqu’à deux jeux et jusqu’à deux instruments. Pas de métier à ce niveau.',
                'Langues' => 'Tu parles le commun, comme tout le monde. Tu peux apprendre jusqu’à deux autres langues, vivantes ou anciennes.',
                'Outils' => 'Tu reçois une plume avec son encrier et un grimoire. Tu peux maîtriser un outil de ton domaine parmi : compas, lunette, coffret d’échantillons, loupe de graveur.',
                'Jeux' => 'Tu peux maîtriser des jeux de réflexion : échecs, énigmes, Krosmaster.',
                'Instruments' => 'Tu peux maîtriser un instrument de cour ou de cabinet : luth, flûte, clavecin de voyage.',
                'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Intelligence.',
                'Compétences' => 'Choisis-en deux parmi : Arcanes, Histoire, Investigation, Perspicacité, Religion, Nature, Médecine.',
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Carte de lecteur',
                    'type' => 'Contextuelle (bibliothèques, académies, cabinets)',
                    'effect' => 'On t’ouvre les bibliothèques, les académies et les cabinets savants, contre une recommandation ou un petit service. Tu as l’avantage aux tests de Chance pour qu’un savant ou un archiviste te reçoive.',
                ],
                [
                    'name' => 'Culture générale',
                    'type' => 'Passive',
                    'effect' => 'Sur un test d’Intelligence pour te souvenir d’un fait, si tu ne maîtrises pas la compétence, tu ajoutes la moitié de ton bonus de maîtrise, arrondie au-dessous.',
                ],
                [
                    'name' => 'Carnet de notes',
                    'type' => 'Contextuelle (tu consultes ton carnet)',
                    'reuse' => '1×/scène',
                    'effect' => 'Tu notes tout. Une fois par scène, après une minute dans ton carnet, tu as l’avantage à un test d’Intelligence sur un sujet que tu as déjà étudié ou croisé.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                [
                    'name' => 'Identification',
                    'ritual_available' => true,
                    'type' => $guaranteed,
                    'pa' => '1',
                    'effect' => 'En 10 minutes (1 PA depuis la réserve de Wakfu en combat), tu nommes un objet, un texte ou une trace de Wakfu : usage, rareté, danger évident. Tu ne lis pas les secrets volontairement cachés.',
                ],
                $link('Main du mage'),
                $link('Compréhension des langues'),
                $link('Lumière'),
                $link('Message'),
                $link('Assistance'),
                $link('Détection de la magie'),
            ],
        ],
        3 => [
            'gains' => '3 points de maîtrise · style · 2ᵉ sauvegarde (style) · 1 capacité',
            'flavor' => 'On te reçoit. Tu choisis ton terrain d’étude, et tu commences à lire ce qui n’est pas écrit.',
            'unlock_style' => true,
            'masteries' => [
                'Style' => 'Choisis Archiviste, Arcaniste, Naturaliste ou Diplomate. Ce choix est définitif.',
                'Points' => 'Tu as 3 points. Jusqu’à deux compétences, à 1 point, parmi la liste du niveau 1 et celle de ton style. Le reste en langues, outils, jeux ou instruments, à 1 point.',
            ],
            'style_masteries' => [
                'archiviste' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à l’Agilité.',
                    'Compétences' => 'Ta liste ajoute Histoire, Investigation, Religion et Perception.',
                    'Langue' => 'Tu peux apprendre une langue ancienne ou morte.',
                ],
                'arcaniste' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Vitalité.',
                    'Compétences' => 'Ta liste ajoute Arcanes, Investigation, Histoire et Perspicacité.',
                    'Outil' => 'Tu peux maîtriser un focaliseur de Wakfu (baguette, orbe, rune gravée).',
                ],
                'naturaliste' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Force.',
                    'Compétences' => 'Ta liste ajoute Nature, Médecine, Survie et Dressage.',
                    'Outil' => 'Tu peux maîtriser un kit d’herboriste.',
                ],
                'diplomate' => [
                    'Jets de sauvegarde' => 'Tu maîtrises les jets de sauvegarde liés à la Chance.',
                    'Compétences' => 'Ta liste ajoute Perspicacité, Persuasion, Histoire et Supercherie.',
                    'Langue' => 'Tu peux apprendre une langue vivante de cour ou de capitale.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Analyse',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'effect' => 'Sur un objet, une créature ou une scène, tu dégages une propriété utile : faiblesse évidente, mensonge de surface, usage caché d’un outil. 1 minute hors combat, 1 PA depuis la réserve de Wakfu en combat. Un seul fait, pas une fiche complète. Selon ton style, ce fait porte plutôt : archiviste, sur l’âge et l’origine ; arcaniste, sur le Wakfu ; naturaliste, sur le vivant ; diplomate, sur les intentions.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => 'Deux faits',
                            'effect' => 'Sur un objet, une créature ou une scène, tu dégages deux propriétés utiles : faiblesse évidente, mensonge de surface, usage caché d’un outil. 1 minute hors combat, 1 PA depuis la réserve de Wakfu en combat. Pas une fiche complète. Selon ton style, ces faits portent plutôt : archiviste, sur l’âge et l’origine ; arcaniste, sur le Wakfu ; naturaliste, sur le vivant ; diplomate, sur les intentions.',
                        ],
                    ],
                ],
                [
                    'name' => 'Recherche approfondie',
                    'type' => $freeSlot,
                    'style' => 'archiviste',
                    'casting_time' => '1 heure',
                    'is_magic' => false,
                    'effect' => 'Une heure dans une archive, une bibliothèque ou un lieu chargé d’histoire : tu en tires un fait utile à la scène en cours. Le MJ dit si le lieu n’a rien à t’apprendre.',
                    'degrees' => [
                        [
                            'required_level' => 9,
                            'note' => '10 minutes',
                            'casting_time' => '10 minutes',
                            'effect' => 'Dix minutes dans une archive, une bibliothèque ou un lieu chargé d’histoire : tu en tires un fait utile à la scène en cours. Une heure : deux faits. Le MJ dit si le lieu n’a rien à t’apprendre.',
                        ],
                    ],
                ],
                $link('Localiser un objet', 'choix', 'archiviste'),
                $link('Texte illusoire', 'choix', 'archiviste'),
                $link('Aura magique de l\'arcaniste', 'choix', 'arcaniste'),
                $link('Voir l\'invisible', 'choix', 'arcaniste'),
                $link('Déblocage', 'choix', 'arcaniste'),
                $link('Détection du poison et des maladies', 'choix', 'naturaliste'),
                $link('Localiser des animaux ou des plantes', 'choix', 'naturaliste'),
                $link('Communication avec les animaux', 'choix', 'naturaliste'),
                $link('Charme personne', 'choix', 'diplomate'),
                $link('Zone de vérité', 'choix', 'diplomate'),
                $link('Serviteur invisible'),
                $link('Lévitation'),
            ],
        ],
        6 => [
            'gains' => '2 points de maîtrise · 1 compétence · 1 aptitude · 2 capacités',
            'flavor' => 'Deux compétences deviennent tes terrains. Tu n’improvises plus : tu t’y appuies.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Un métier savant (Alchimiste ou Calligraphe), à 2 points, ou deux maîtrises à 1 point parmi langues, outils, jeux et instruments.',
            ],
            'style_masteries' => [
                'archiviste' => [
                    'Compétence' => 'Tu en gagnes une parmi Histoire, Investigation, Religion ou Perception.',
                    'Langue' => 'Tu peux apprendre une langue ancienne de plus, à l’écrit seulement.',
                ],
                'arcaniste' => [
                    'Compétence' => 'Tu en gagnes une parmi Arcanes, Investigation, Histoire ou Perspicacité.',
                ],
                'naturaliste' => [
                    'Compétence' => 'Tu en gagnes une parmi Nature, Médecine, Survie ou Dressage.',
                    'Métier' => 'Alchimiste est le métier de ton style.',
                ],
                'diplomate' => [
                    'Compétence' => 'Tu en gagnes une parmi Perspicacité, Persuasion, Histoire ou Supercherie.',
                    'Langue' => 'Tu peux apprendre une langue vivante de plus.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Pédagogue',
                    'type' => 'Contextuelle (tu expliques)',
                    'reuse' => '1×/scène',
                    'effect' => 'Tu prends une minute pour expliquer quoi faire. Un allié qui t’écoute a l’avantage à son prochain test d’une compétence que tu maîtrises. Une fois par scène.',
                ],
                [
                    'name' => 'Index mental',
                    'type' => 'Passive',
                    'style' => 'archiviste',
                    'effect' => 'Dans une bibliothèque ou une archive, tu trouves le bon rayon en dix minutes au lieu d’une heure. Tu as l’avantage en Histoire pour dater un document, un objet ou une ruine.',
                ],
                [
                    'name' => 'Sens du Wakfu',
                    'ritual_available' => true,
                    'type' => 'Passive',
                    'style' => 'arcaniste',
                    'range' => '9 m',
                    'effect' => 'Tu sens un sort actif ou un objet enchanté à 9 m, sans le voir et sans lancer de capacité. Tu sais qu’il est là, pas ce qu’il fait. Une protection magique contre la détection le cache.',
                ],
                [
                    'name' => 'Herbier de tête',
                    'type' => 'Passive',
                    'style' => 'naturaliste',
                    'effect' => 'Tu reconnais une plante, une bête courante ou une maladie connue au premier regard. Tu as l’avantage en Nature et en Médecine pour savoir si c’est comestible, venimeux ou contagieux.',
                ],
                [
                    'name' => 'Politicien',
                    'type' => 'Contextuelle (pouvoir)',
                    'style' => 'diplomate',
                    'effect' => 'En haute société, en milieu mondain ou auprès de quiconque détient le pouvoir local, tu as l’avantage aux tests de Chance et aux tests de Sagesse (Perspicacité) pour savoir si on te ment.',
                ],
            ],
            'capacity_pick' => 2,
            'capacities' => [
                $link('Contresort', 'choix', 'arcaniste'),
                [
                    'name' => 'Érudition supérieure',
                    'type' => $freeSlot,
                    'effect' => 'Choisis deux compétences parmi Arcanes, Histoire, Médecine, Nature, Religion et Perspicacité. Sur ces tests, tout d20 inférieur à 10 (sauf un 1) vaut 10. C’est un choix de palier, pas un sort à relancer.',
                ],
                [
                    'name' => 'Lecture en diagonale',
                    'type' => $freeSlot,
                    'style' => 'archiviste',
                    'casting_time' => '10 minutes',
                    'time_before_use_again' => '1×/scène',
                    'is_magic' => false,
                    'effect' => 'En dix minutes sur un livre, un dossier ou une stèle, tu extrais un fait utile à la scène. Ce qui est chiffré ou volontairement caché reste fermé. Une fois par scène.',
                    'degrees' => [
                        [
                            'required_level' => 12,
                            'note' => 'Une pile entière',
                            'effect' => 'En dix minutes sur une pile de livres, un dossier entier ou un mur de stèles, tu extrais deux faits utiles à la scène. Ce qui est chiffré ou volontairement caché reste fermé. Une fois par scène.',
                        ],
                    ],
                ],
                [
                    'name' => 'Langues',
                    'type' => $freeSlot,
                    'style' => 'archiviste',
                    'duration' => '1 scène',
                    'ritual_available' => true,
                    'is_magic' => true,
                    'effect' => 'Pendant une scène, tu parles et tu comprends une langue que tu entends ou que tu lis. Tu ne l’écris pas parfaitement. Les codes restent des codes.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Une journée, deux langues',
                            'duration' => '1 jour',
                            'effect' => 'Pendant une journée, tu parles et tu comprends deux langues que tu entends ou que tu lis. Tu ne les écris pas parfaitement. Les codes restent des codes.',
                        ],
                    ],
                ],
                $link('Communication avec les morts', 'choix', 'archiviste'),
                $link('Clairvoyance', 'choix', 'arcaniste'),
                $link('Cercle magique', 'choix', 'arcaniste'),
                $link('Non-détection', 'choix', 'arcaniste'),
                $link('Restauration inférieure', 'choix', 'naturaliste'),
                $link('Protection contre le poison', 'choix', 'naturaliste'),
                $link('Communication avec les plantes', 'choix', 'naturaliste'),
                $link('Langues', 'choix', 'diplomate'),
                $link('Détection des pensées', 'choix', 'diplomate'),
                $link('Suggestion', 'choix', 'diplomate'),
                $link('Envoi de message'),
                $link('Vol'),
            ],
        ],
        9 => [
            'gains' => '2 points de maîtrise · expertise possible · 1 aptitude · 1 capacité',
            'flavor' => 'Tes sorts ont des poches. Tes textes ont des plis. Tu décides qui est dedans.',
            'masteries' => [
                'Points' => 'Tu as 2 points. L’expertise de ton style, à 2 points. Ou une compétence de ta liste à 1 point, plus une langue, un outil, un jeu ou un instrument. Ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'archiviste' => [
                    'Compétence' => 'Une parmi Histoire, Investigation, Religion ou Perception.',
                    'Expertise' => 'Histoire, si tu la maîtrises déjà.',
                ],
                'arcaniste' => [
                    'Compétence' => 'Une parmi Arcanes, Religion, Investigation ou Perspicacité.',
                    'Expertise' => 'Arcanes, si tu la maîtrises déjà.',
                ],
                'naturaliste' => [
                    'Compétence' => 'Une parmi Nature, Médecine, Survie ou Dressage.',
                    'Expertise' => 'Médecine ou Nature, si tu la maîtrises déjà.',
                ],
                'diplomate' => [
                    'Compétence' => 'Une parmi Perspicacité, Persuasion, Histoire ou Supercherie.',
                    'Expertise' => 'Perspicacité, si tu la maîtrises déjà.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Esprit clair',
                    'type' => 'Passive',
                    'effect' => 'Tu as l’avantage aux jets de sauvegarde contre la confusion et contre les illusions. Quand tu perces une illusion, tu peux la décrire aux alliés qui t’entendent : ils la voient comme une ombre.',
                ],
                [
                    'name' => 'Recoupement',
                    'type' => 'Passive',
                    'style' => 'archiviste',
                    'effect' => 'Quand deux sources se contredisent, tu sais laquelle ment ou se trompe, si tu as accès aux deux. Tu as l’avantage en Investigation pour repérer un faux document.',
                ],
                [
                    'name' => 'Mémoire des formules',
                    'type' => 'Passive',
                    'style' => 'arcaniste',
                    'effect' => 'Tu as l’avantage aux tests d’Intelligence (Arcanes) pour reconnaître un sort, un glyphe ou une capacité que tu as déjà vu au moins une fois.',
                ],
                [
                    'name' => 'Œil du praticien',
                    'type' => 'Passive',
                    'style' => 'naturaliste',
                    'effect' => 'En une minute, tu sais de quoi souffre une créature : poison, maladie, blessure cachée ou malédiction. Tu as l’avantage en Médecine pour la stabiliser ou la soigner sans magie.',
                ],
                [
                    'name' => 'Usages de cour',
                    'type' => 'Contextuelle (cours, ambassades, conseils)',
                    'style' => 'diplomate',
                    'effect' => 'Tu connais les usages d’un peuple ou d’une cité au premier contact. Tu ne commets pas d’impair sans le vouloir, et tu as l’avantage au premier test de Persuasion de la rencontre.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                $link('Dissipation de la magie', 'choix', 'arcaniste'),
                [
                    'name' => 'Façonneur de sorts',
                    'type' => $freeSlot,
                    'effect' => 'Quand tu lances un sort de zone, tu peux épargner des créatures choisies : elles ne subissent pas l’effet. 1 créature. Gratuit, lié au lancement (pas de PA ni de Wakfu en plus).',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => '2 créatures épargnées',
                            'effect' => 'Quand tu lances un sort de zone, tu peux épargner des créatures choisies : elles ne subissent pas l’effet. 2 créatures. Gratuit, lié au lancement (pas de PA ni de Wakfu en plus).',
                        ],
                        [
                            'required_level' => 20,
                            'note' => '3 créatures épargnées',
                            'effect' => 'Quand tu lances un sort de zone, tu peux épargner des créatures choisies : elles ne subissent pas l’effet. 3 créatures. Gratuit, lié au lancement (pas de PA ni de Wakfu en plus).',
                        ],
                    ],
                ],
                [
                    'name' => 'Décryptage',
                    'type' => $freeSlot,
                    'style' => 'archiviste',
                    'casting_time' => '10 minutes',
                    'ritual_available' => true,
                    'is_magic' => false,
                    'effect' => 'Tu attaques un texte chiffré, un glyphe ou un contrat à double fond. Dix minutes, test d’Intelligence (Arcanes ou Investigation), DD 18. Un succès livre le sens utile, pas forcément l’auteur.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Sens et auteur',
                            'effect' => 'Tu attaques un texte chiffré, un glyphe ou un contrat à double fond. Dix minutes, test d’Intelligence (Arcanes ou Investigation), DD 18. Un succès livre le sens utile et un indice sur l’auteur : sa main, son atelier ou son époque.',
                        ],
                    ],
                ],
                $link('Localiser une créature', 'choix', 'archiviste'),
                [
                    'name' => 'Sanctuaire privé',
                    'type' => $freeSlot,
                    'style' => 'arcaniste',
                    'duration' => '8 heures',
                    'casting_time' => '10 minutes',
                    'ritual_available' => true,
                    'is_magic' => true,
                    'effect' => 'Tu scelles une pièce ou un campement pour huit heures. Les oreilles indiscrètes et les scrutations banales glissent dessus. Une créature qui force l’entrée te réveille. On perce le sceau avec Arcanes, DD 18.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => '24 heures, téléportation bloquée',
                            'duration' => '24 heures',
                            'effect' => 'Tu scelles une pièce ou un campement pour vingt-quatre heures. Les oreilles indiscrètes et les scrutations glissent dessus, et personne n’y entre par téléportation. Une créature qui force l’entrée te réveille. On perce le sceau avec Arcanes, DD 18.',
                        ],
                    ],
                ],
                $link('Banissement', 'choix', 'arcaniste'),
                $link('Revigorer', 'choix', 'naturaliste'),
                $link('Liberté de mouvement', 'choix', 'naturaliste'),
                $link('Scrutation', 'choix', 'diplomate'),
                [
                    'name' => 'Médiation',
                    'ritual_available' => true,
                    'type' => $freeSlot,
                    'style' => 'diplomate',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => false,
                    'effect' => 'Deux parties en conflit t’acceptent comme arbitre. Pendant une heure, elles parlent sans sortir les armes, et chacune dit ce qu’elle veut vraiment. Qui rompt la trêve a le désavantage à ses tests sociaux devant les témoins. Une fois par jour.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Trêve d’un jour',
                            'effect' => 'Deux parties en conflit t’acceptent comme arbitre. Pendant une journée, elles parlent sans sortir les armes, et chacune dit ce qu’elle veut vraiment. Qui rompt la trêve a le désavantage à ses tests sociaux devant les témoins, et sa parole ne vaut plus rien dans la ville. Une fois par jour.',
                        ],
                    ],
                ],
                $link('Divination'),
                $link('Œil magique'),
            ],
        ],
        12 => [
            'gains' => '4 points de maîtrise · 1 compétence · 1 capacité',
            'flavor' => 'Tu préfères que ça ne fasse pas de bruit. Quand il le faut, ça n’en fait pas.',
            'masteries' => [
                'Points' => 'Tu as 4 points. L’expertise de ton style (2 points), un métier savant (2 points, deux métiers au plus sur ta carrière), ou jusqu’à quatre maîtrises à 1 point parmi langues, outils, jeux et instruments.',
            ],
            'style_masteries' => [
                'archiviste' => [
                    'Compétence' => 'Tu en gagnes une parmi Histoire, Religion, Investigation ou Perception.',
                    'Expertise' => 'Histoire ou Investigation, si tu la maîtrises déjà.',
                    'Outil' => 'Tu peux maîtriser des outils de cartographe ou de calligraphe.',
                ],
                'arcaniste' => [
                    'Compétence' => 'Tu en gagnes une parmi Arcanes, Investigation, Histoire ou Perspicacité.',
                    'Expertise' => 'Arcanes, si tu la maîtrises déjà.',
                    'Outil' => 'Tu peux maîtriser des outils de graveur de runes.',
                ],
                'naturaliste' => [
                    'Compétence' => 'Tu en gagnes une parmi Nature, Dressage, Médecine ou Survie.',
                    'Expertise' => 'Médecine ou Nature, si tu la maîtrises déjà.',
                    'Métier' => 'Alchimiste, ou un métier de récolte (Paysan, Bûcheron), est ouvert à ton style.',
                ],
                'diplomate' => [
                    'Compétence' => 'Tu en gagnes une parmi Persuasion, Perspicacité, Supercherie ou Intimidation.',
                    'Expertise' => 'Perspicacité ou Persuasion, si tu la maîtrises déjà.',
                    'Langue' => 'Tu peux apprendre une langue vivante de plus.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Tour silencieux',
                    'type' => $freeSlot,
                    'pa' => '1',
                    'effect' => 'Tes sorts de classe et tes capacités d’Érudit n’ont plus besoin de composante vocale. En combat, tu peux aussi dépenser 1 PA depuis la réserve de Wakfu pour qu’un sort déjà lancé ne laisse pas d’éclat visible hors de la case cible.',
                ],
                $link('Légende', 'choix', 'archiviste'),
                $link('Coffre secret', 'choix', 'archiviste'),
                [
                    'name' => 'Télékinésie',
                    'ritual_available' => true,
                    'type' => $freeSlot,
                    'style' => 'arcaniste',
                    'pa' => '2',
                    'po' => '12 cases',
                    'duration' => '1 scène',
                    'time_before_use_again' => '1×/tour',
                    'is_magic' => true,
                    'effect' => 'Pendant une scène, tu déplaces par la pensée un objet ou une créature consentante à 12 cases (24 m hors combat). En combat, 2 PA depuis la réserve de Wakfu, une fois par tour. Ça ne frappe pas et ça ne blesse pas.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Créature non consentante',
                            'effect' => 'Pendant une scène, tu déplaces par la pensée un objet ou une créature à 12 cases (24 m hors combat). Une créature qui refuse fait un jet de Force, DD 18, pour rester en place. En combat, 2 PA depuis la réserve de Wakfu, une fois par tour. Ça ne frappe pas et ça ne blesse pas.',
                        ],
                    ],
                ],
                [
                    'name' => 'Zaap de poche',
                    'ritual_available' => true,
                    'type' => $freeSlot,
                    'style' => 'arcaniste',
                    'casting_time' => '1 minute',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => true,
                    'effect' => 'Tu ouvres un zaap temporaire vers un lieu que tu as déjà foulé, sur le même continent. Six créatures passent, puis il se ferme. Si le Wakfu du lieu est instable, le MJ peut dévier l’arrivée. Une fois par jour.',
                    'degrees' => [
                        [
                            'required_level' => 15,
                            'note' => 'Huit créatures',
                            'effect' => 'Tu ouvres un zaap temporaire vers un lieu que tu as déjà foulé, sur le même continent. Huit créatures passent, puis il se ferme. Si le Wakfu du lieu est instable, le MJ peut dévier l’arrivée. Une fois par jour.',
                        ],
                        [
                            'required_level' => 20,
                            'note' => 'Autre continent',
                            'effect' => 'Tu ouvres un zaap temporaire vers un lieu que tu as déjà foulé, même sur un autre continent du Monde des Douze. Huit créatures passent, puis il se ferme. Si le Wakfu du lieu est instable, le MJ peut dévier l’arrivée. Une fois par jour.',
                        ],
                    ],
                ],
                $link('Restauration supérieure', 'choix', 'naturaliste'),
                $link('Communion avec la nature', 'choix', 'naturaliste'),
                $link('Rêve', 'choix', 'diplomate'),
                $link('Modification de mémoire', 'choix', 'diplomate'),
                $link('Fabrication'),
                $link('Lien télépathique'),
            ],
        ],
        15 => [
            'gains' => '2 points de maîtrise · expertise possible · 1 aptitude · 1 capacité',
            'flavor' => 'Le Wakfu n’est plus une langue étrangère. Tu le contres, tu le lis, tu t’en sers pour partir.',
            'masteries' => [
                'Points' => 'Tu as 2 points. Une expertise de ton style, à 2 points. Ou une compétence de ta liste à 1 point, plus une langue, un outil, un jeu ou un instrument. Ou deux de ces maîtrises.',
            ],
            'style_masteries' => [
                'archiviste' => [
                    'Compétence' => 'Une parmi Histoire, Investigation, Religion ou Perception.',
                    'Expertise' => 'Histoire, Investigation ou Religion, si tu la maîtrises déjà.',
                    'Langue' => 'Tu peux apprendre une langue ancienne de plus.',
                ],
                'arcaniste' => [
                    'Compétence' => 'Une parmi Arcanes, Investigation, Histoire ou Perspicacité.',
                    'Expertise' => 'Arcanes ou Investigation, si tu la maîtrises déjà.',
                ],
                'naturaliste' => [
                    'Compétence' => 'Une parmi Nature, Médecine, Survie ou Dressage.',
                    'Expertise' => 'Nature, Médecine ou Survie, si tu la maîtrises déjà.',
                ],
                'diplomate' => [
                    'Compétence' => 'Une parmi Perspicacité, Persuasion, Supercherie ou Intimidation.',
                    'Expertise' => 'Persuasion ou Perspicacité, si tu la maîtrises déjà.',
                    'Langue' => 'Tu peux apprendre une langue vivante de plus.',
                ],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Autorité savante',
                    'type' => 'Contextuelle (on connaît ta réputation)',
                    'reuse' => '1×/jour',
                    'effect' => 'Une fois par jour, quand tu affirmes un fait de ton domaine devant des gens qui connaissent ton nom, ils te croient sans preuve. Sauf s’ils ont déjà la preuve du contraire.',
                ],
                [
                    'name' => 'Mémoire des archives',
                    'type' => 'Passive',
                    'style' => 'archiviste',
                    'effect' => 'Tu te souviens mot pour mot de tout texte que tu as lu en entier. Une fois par jour, tu sais si un lieu, un nom ou un blason apparaît dans un document que tu as déjà consulté, et lequel.',
                ],
                [
                    'name' => 'Expertise en Wakfu',
                    'type' => 'Passive',
                    'style' => 'arcaniste',
                    'effect' => 'Tu as l’avantage aux tests d’Intelligence pour dissiper ou contrer un sort ou une capacité, et l’avantage aux jets de sauvegarde pour y résister.',
                ],
                [
                    'name' => 'Pharmacopée',
                    'type' => 'Passive',
                    'style' => 'naturaliste',
                    'effect' => 'Pendant un repos long, tu prépares trois remèdes avec ce que le terrain offre. Un remède rend 2d4 PV ou met fin à un poison ou une maladie ordinaire. Ils se gâtent au repos long suivant.',
                ],
                [
                    'name' => 'Immunité diplomatique',
                    'ritual_available' => true,
                    'type' => 'Contextuelle (tu portes un mandat ou une lettre d’une cité)',
                    'style' => 'diplomate',
                    'effect' => 'Tant que tu agis au nom d’une cité ou d’une maison reconnue, on ne t’arrête pas et on ne te fouille pas sans un ordre écrit du pouvoir local. Tu as l’avantage aux jets de sauvegarde contre le charme et la peur pendant une négociation.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Analyse profonde',
                    'type' => $freeSlot,
                    'pa' => '2',
                    'effect' => 'Comme Analyse, mais tu tires trois faits, y compris une propriété magique cachée ou une faille d’un sort déjà lancé. 1 minute hors combat, 2 PA depuis la réserve de Wakfu en combat.',
                ],
                $link('Trouver un chemin', 'choix', 'archiviste'),
                $link('Protections et sceaux', 'choix', 'archiviste'),
                [
                    'name' => 'Téléportation',
                    'ritual_available' => true,
                    'type' => $freeSlot,
                    'style' => 'arcaniste',
                    'casting_time' => '1 minute',
                    'time_before_use_again' => '1×/semaine',
                    'is_magic' => true,
                    'effect' => 'Tu emmènes le groupe, six créatures, vers un lieu que tu connais, même sur un autre continent. Un lieu jamais vu demande un ancrage : un objet qui en vient, une carte précise ou un témoin. Une fois par semaine.',
                    'degrees' => [
                        [
                            'required_level' => 20,
                            'note' => 'Huit créatures, 2×/semaine',
                            'time_before_use_again' => '2×/semaine',
                            'effect' => 'Tu emmènes le groupe, huit créatures, vers un lieu que tu connais, même sur un autre continent. Un lieu jamais vu demande un ancrage : un objet qui en vient, une carte précise ou un témoin. Deux fois par semaine.',
                        ],
                    ],
                ],
                $link('Contingence', 'choix', 'arcaniste'),
                $link('Guérison', 'choix', 'naturaliste'),
                $link('Trouver un chemin', 'choix', 'naturaliste'),
                $link('Suggestion de groupe', 'choix', 'diplomate'),
                $link('Image projetée', 'choix', 'diplomate'),
                [
                    'name' => 'Manoir somptueux',
                    'ritual_available' => true,
                    'type' => $freeSlot,
                    'casting_time' => '10 minutes',
                    'duration' => '24 heures',
                    'time_before_use_again' => '1×/jour',
                    'is_magic' => true,
                    'effect' => 'Tu déplies un intérieur sûr pour vingt-quatre heures : portes, lits, table servie, silence dehors. Seul le groupe que tu désignes entre. Rien de ce qui y est créé ne survit à la fin. Une fois par jour.',
                ],
                $link('Vision suprême'),
            ],
        ],
        20 => [
            'gains' => '4 points de maîtrise · 2 achats parmi expertise, aptitude, capacité',
            'flavor' => 'Deux gestes de toujours, sans y penser. Le reste, tu l’as déjà donné.',
            'masteries' => [
                'Points' => 'Tu as 4 points. Tu achètes exactement deux des trois, 2 points chacun : une expertise de ton style, une aptitude, une capacité.',
            ],
            'style_masteries' => [
                'archiviste' => ['Expertise' => 'Une expertise parmi Histoire, Investigation, Religion ou Perception, sur une compétence que tu maîtrises déjà.'],
                'arcaniste' => ['Expertise' => 'Une expertise parmi Arcanes, Investigation, Histoire ou Perspicacité, sur une compétence que tu maîtrises déjà.'],
                'naturaliste' => ['Expertise' => 'Une expertise parmi Nature, Médecine, Survie ou Dressage, sur une compétence que tu maîtrises déjà.'],
                'diplomate' => ['Expertise' => 'Une expertise parmi Perspicacité, Persuasion, Supercherie ou Histoire, sur une compétence que tu maîtrises déjà.'],
            ],
            'aptitude_pick' => 1,
            'aptitudes' => [
                [
                    'name' => 'Second regard',
                    'type' => 'Réactive (tu rates un test d’Intelligence)',
                    'reuse' => '1×/jour',
                    'effect' => 'Une fois par jour, quand tu rates un test d’Intelligence, tu le relances et tu gardes le second résultat.',
                ],
                [
                    'name' => 'Bibliothèque intérieure',
                    'type' => 'Contextuelle (lieu, lignée ou objet ancien)',
                    'style' => 'archiviste',
                    'reuse' => '1×/jour',
                    'effect' => 'Une fois par jour, tu nommes un lieu, une lignée ou un objet ancien. Le MJ te donne un fait vrai que tu as lu un jour quelque part, même s’il est peu connu.',
                ],
                [
                    'name' => 'Œil du Wakfu',
                    'ritual_available' => true,
                    'type' => 'Passive',
                    'style' => 'arcaniste',
                    'range' => '18 m',
                    'effect' => 'Tu vois le Wakfu comme une couleur. À 18 m, tu sais si un sort ou un objet enchanté est actif, ce qu’il fait en gros, et qui l’a lancé si cette personne est dans ton champ de vision. Une protection contre la détection te le cache toujours.',
                ],
                [
                    'name' => 'Corps étudié',
                    'type' => 'Passive',
                    'style' => 'naturaliste',
                    'effect' => 'Tu ne contractes plus les maladies ordinaires, et tu as l’avantage aux jets de sauvegarde contre le poison. Quand tu soignes sans magie, la créature récupère 1d4 PV de plus.',
                ],
                [
                    'name' => 'Lettres de créance',
                    'type' => 'Contextuelle (cités et cours)',
                    'style' => 'diplomate',
                    'effect' => 'Dans toute cité du Monde des Douze, le pouvoir local te reçoit dans la journée si tu demandes audience. Tu as l’avantage au premier test de Persuasion de cette audience.',
                ],
            ],
            'capacity_pick' => 1,
            'capacities' => [
                [
                    'name' => 'Maîtrise des capacités',
                    'type' => $freeSlot,
                    'effect' => 'Choisis une capacité d’Érudit du niveau 1 et une du niveau 3 que tu connais. Tu les lances sans dépenser de PA ni de Wakfu. Huit heures d’étude pour échanger l’une ou les deux contre d’autres du même niveau.',
                ],
                [
                    'name' => 'Cabinet de poche',
                    'ritual_available' => true,
                    'type' => $freeSlot,
                    'style' => 'archiviste',
                    'casting_time' => '10 minutes',
                    'duration' => '8 heures',
                    'time_before_use_again' => '1×/semaine',
                    'is_magic' => true,
                    'effect' => 'Tu déplies un bureau hors du Monde pour huit heures : une table, les rayonnages de tes propres livres, le silence. Une heure de recherche y vaut une journée en bibliothèque. Rien de ce qui n’était pas à toi n’y survit. Une fois par semaine.',
                ],
                $link('Excavation', 'choix', 'archiviste'),
                [
                    'name' => 'Demi-plan',
                    'ritual_available' => true,
                    'type' => $freeSlot,
                    'style' => 'arcaniste',
                    'casting_time' => '1 minute',
                    'duration' => '24 heures',
                    'time_before_use_again' => '1×/mois',
                    'is_magic' => true,
                    'effect' => 'Tu ouvres une pièce hors du Monde, ancrée à toi, pour vingt-quatre heures. Ce qui y reste à la fermeture est perdu, sauf ce que tu tiens. Une fois par mois. Ce n’est pas un souhait.',
                ],
                $link('Portail', 'choix', 'arcaniste'),
                $link('Changement de forme', 'choix', 'naturaliste'),
                $link('Contrôle du climat', 'choix', 'naturaliste'),
                $link('Esprit impénétrable', 'choix', 'diplomate'),
                $link('Mot de pouvoir étourdissant', 'choix', 'diplomate'),
                $link('Arrêt du temps'),
            ],
        ],
    ],
];
