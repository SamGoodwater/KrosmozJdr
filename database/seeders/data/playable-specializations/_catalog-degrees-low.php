<?php

declare(strict_types=1);

/**
 * Paliers des capacités du catalogue proposées par les spécialisations (niveaux 1 à 5).
 * Lu par SpecializationSeeder::seedCatalogDegrees().
 *
 * @example $degrees = require __DIR__.'/_catalog-degrees-low.php'; // ['Lumière' => [['required_level' => 6, …]]]
 *
 * @return array<string, list<array<string, mixed>>>
 */
return [
    'Lumière' => [
        [
            'required_level' => 6,
            'note' => 'Deux objets',
            'effect' => 'Tu touches jusqu’à deux objets. Chacun émet une lumière vive sur 6 m et une lumière faible sur 6 m de plus, une heure. Tu choisis la couleur. Un objet porté par un hostile peut éviter l’effet avec un jet d’Agilité.',
        ],
        [
            'required_level' => 12,
            'note' => 'Lumière 12 m, 8 heures',
            'duration' => '8 heures',
            'effect' => 'Tu touches jusqu’à deux objets. Chacun émet une lumière vive sur 12 m et une lumière faible sur 12 m de plus, pendant 8 heures. Tu choisis la couleur. Un objet porté par un hostile peut éviter l’effet avec un jet d’Agilité.',
        ],
    ],
    'Main du mage' => [
        [
            'required_level' => 6,
            'note' => 'Portée 18 m, 10 kg',
            'po' => '18 m',
            'effect' => 'Une main spectrale apparaît en un point libre à portée. Elle ouvre, verse, déplace jusqu’à 10 kg. Elle n’attaque pas. Tu la déplaces jusqu’à 18 m. Si elle s’éloigne de plus de 18 m de toi ou si tu relances la capacité, elle disparaît.',
        ],
        [
            'required_level' => 12,
            'note' => 'Portée 36 m, 25 kg',
            'po' => '36 m',
            'effect' => 'Une main spectrale apparaît en un point libre à portée. Elle ouvre, verse, déplace jusqu’à 25 kg. Elle n’attaque pas. Tu la déplaces jusqu’à 36 m. Si elle s’éloigne de plus de 36 m de toi ou si tu relances la capacité, elle disparaît.',
        ],
    ],
    'Alarme' => [
        [
            'required_level' => 6,
            'note' => 'Zone 12 m',
            'effect' => 'Tu marques une porte, une fenêtre ou une zone d’au plus 12 m de côté. Pendant 8 heures, tu es averti dès qu’une créature de taille TP ou plus y entre. Tu choisis qui ne déclenche pas l’alarme, et si l’alerte est mentale (dans 1,5 km) ou audible (cloche locale).',
        ],
        [
            'required_level' => 12,
            'note' => '24 heures',
            'duration' => '24 heures',
            'effect' => 'Tu marques une porte, une fenêtre ou une zone d’au plus 12 m de côté. Pendant 24 heures, tu es averti dès qu’une créature de taille TP ou plus y entre. Tu choisis qui ne déclenche pas l’alarme, et si l’alerte est mentale (dans 1,5 km) ou audible (cloche locale).',
        ],
    ],
    'Réparation' => [
        [
            'required_level' => 6,
            'note' => 'Objet de 3 m',
            'effect' => 'Tu touches un objet brisé d’au plus 3 m dans chaque dimension. Une déchirure, une fissure ou une rupture simple se referme. Un mécanisme simple (serrure, charnière, rouage) se remet à fonctionner. Ça ne restaure pas les enchantements perdus, ni un objet réduit en poussière.',
        ],
        [
            'required_level' => 12,
            'note' => 'Réparation instantanée',
            'casting_time' => 'instantanée',
            'effect' => 'Tu touches un objet brisé d’au plus 3 m dans chaque dimension. La réparation est immédiate : pas besoin d’une minute. Une déchirure, une fissure ou une rupture simple se referme. Un mécanisme simple (serrure, charnière, rouage) se remet à fonctionner. Ça ne restaure pas les enchantements perdus, ni un objet réduit en poussière.',
        ],
    ],
    'Détection du poison et des maladies' => [
        [
            'required_level' => 6,
            'note' => 'Rayon 18 m',
            'effect' => 'Pendant dix minutes, tu perçois les poisons, les créatures venimeuses et les maladies dans un rayon de 18 m. Tu sais où ils sont et tu identifies chaque type. Ça traverse la plupart des obstacles, mais pas 30 cm de pierre, 2,5 cm de métal ordinaire, une mince feuille de plomb, ni 1 m de bois ou de terre.',
        ],
        [
            'required_level' => 12,
            'note' => 'Rayon 18 m, 1 heure',
            'duration' => '1 heure',
            'effect' => 'Pendant une heure, tu perçois les poisons, les créatures venimeuses et les maladies dans un rayon de 18 m. Tu sais où ils sont et tu identifies chaque type. Ça traverse la plupart des obstacles, mais pas 30 cm de pierre, 2,5 cm de métal ordinaire, une mince feuille de plomb, ni 1 m de bois ou de terre.',
        ],
    ],
    "Purification de la nourriture et de l'eau" => [
        [
            'required_level' => 6,
            'note' => 'Rayon 3 m',
            'effect' => 'Toute la nourriture et les boissons non magiques dans une sphère de 3 m de rayon, centrée sur un point à portée, sont purifiées. Poisons et maladies disparaissent.',
        ],
        [
            'required_level' => 12,
            'note' => 'Rayon 6 m, 2 PA',
            'pa' => '2',
            'effect' => 'Toute la nourriture et les boissons non magiques dans une sphère de 6 m de rayon, centrée sur un point à portée, sont purifiées. Poisons et maladies disparaissent.',
        ],
    ],
    'Agrandir/rétrécir' => [
        [
            'required_level' => 6,
            'note' => '10 minutes',
            'duration' => '10 minutes',
            'effect' => "Tu agrandis ou rétrécis une créature ou un objet que tu vois à portée, pendant dix minutes. L’objet ne doit être ni porté ni transporté. Une cible non consentante fait un jet de sauvegarde de Vitalité : si elle réussit, rien ne se passe. Ce que porte une créature change de taille avec elle. Un objet lâché reprend sa taille.\n- Agrandir : la cible double dans toutes les dimensions, son poids est multiplié par huit, sa taille monte d’un cran (M → G). Sans la place, elle prend la taille maximale possible. Avantage aux tests et jets de sauvegarde de Force. Ses armes et ses outils grandissent avec elle : elle atteint ce qui était hors de portée et porte deux fois plus.\n- Rétrécir : la cible est réduite de moitié, son poids est divisé par huit, sa taille baisse d’un cran (M → P). Désavantage aux tests et jets de sauvegarde de Force. Ses armes et ses outils rétrécissent avec elle : elle passe par un trou de souris et se cache dans une poche.",
        ],
        [
            'required_level' => 12,
            'note' => 'Deux cibles',
            'effect' => "Tu agrandis ou rétrécis jusqu’à deux créatures ou objets que tu vois à portée, pendant dix minutes. Tu choisis l’effet pour chaque cible. Un objet ne doit être ni porté ni transporté. Une cible non consentante fait un jet de sauvegarde de Vitalité : si elle réussit, rien ne se passe pour elle. Ce que porte une créature change de taille avec elle. Un objet lâché reprend sa taille.\n- Agrandir : la cible double dans toutes les dimensions, son poids est multiplié par huit, sa taille monte d’un cran (M → G). Sans la place, elle prend la taille maximale possible. Avantage aux tests et jets de sauvegarde de Force. Ses armes et ses outils grandissent avec elle : elle atteint ce qui était hors de portée et porte deux fois plus.\n- Rétrécir : la cible est réduite de moitié, son poids est divisé par huit, sa taille baisse d’un cran (M → P). Désavantage aux tests et jets de sauvegarde de Force. Ses armes et ses outils rétrécissent avec elle : elle passe par un trou de souris et se cache dans une poche.",
        ],
    ],
    'Serviteur invisible' => [
        [
            'required_level' => 6,
            'note' => 'Deux serviteurs',
            'effect' => "Deux forces invisibles, sans forme ni esprit, apparaissent au sol à portée. Elles font des tâches simples à ton ordre pendant une heure. Chacune a CA 10, 1 point de vie et Force 0. Elles n’attaquent pas. Un serviteur à 0 point de vie disparaît.\nEn combat, une fois par tour, 2 PA : tu ordonnes à tes serviteurs de bouger de 3 PM (4,5 m) et d’utiliser un objet. Hors combat, c’est gratuit. Ils rangent, portent, servent, allument le feu, comme des domestiques. Chacun finit sa tâche, puis attend l’ordre suivant.\nUn serviteur qui s’éloigne à plus de 18 m de toi disparaît.",
        ],
        [
            'required_level' => 12,
            'note' => 'Trois serviteurs, 8 heures',
            'duration' => '8 heures',
            'effect' => "Trois forces invisibles, sans forme ni esprit, apparaissent au sol à portée. Elles font des tâches simples à ton ordre pendant 8 heures. Chacune a CA 10, 1 point de vie et Force 0. Elles n’attaquent pas. Un serviteur à 0 point de vie disparaît.\nEn combat, une fois par tour, 2 PA : tu ordonnes à tes serviteurs de bouger de 3 PM (4,5 m) et d’utiliser un objet. Hors combat, c’est gratuit. Ils rangent, portent, servent, allument le feu, comme des domestiques. Chacun finit sa tâche, puis attend l’ordre suivant.\nUn serviteur qui s’éloigne à plus de 18 m de toi disparaît.",
        ],
    ],
    'Déguisement' => [
        [
            'required_level' => 6,
            'note' => '8 heures',
            'duration' => '8 heures',
            'effect' => 'Tu changes visage, voix et habits pendant 8 heures. Tu restes de la même morphologie, ±30 cm. Un examen physique ou un test de Perspicacité contre ta Supercherie peut percer le masque.',
        ],
        [
            'required_level' => 12,
            'note' => 'Un allié en plus',
            'po' => 'toucher',
            'effect' => 'Tu changes visage, voix et habits, pour toi et pour une créature consentante que tu touches, pendant 8 heures. Chacun reste de la même morphologie, ±30 cm. Un examen physique ou un test de Perspicacité contre ta Supercherie peut percer le masque.',
        ],
    ],
    'Message' => [
        [
            'required_level' => 6,
            'note' => 'Portée 90 m',
            'po' => '90 m',
            'effect' => 'Tu murmures un message court à une créature à portée. Elle seule l’entend et peut te répondre de la même façon. Tu peux viser à travers un mur si tu sais qu’elle est de l’autre côté. Un silence magique, 30 cm de pierre, une mince couche de plomb ou 90 cm de bois bloquent le message.',
        ],
        [
            'required_level' => 12,
            'note' => 'Portée 300 m, 3 cibles',
            'po' => '300 m',
            'effect' => 'Tu murmures un message court à jusqu’à trois créatures à portée. Elles seules l’entendent et chacune peut te répondre de la même façon. Tu peux viser à travers un mur si tu sais qu’une cible est de l’autre côté. Un silence magique, 30 cm de pierre, une mince couche de plomb ou 90 cm de bois bloquent le message.',
        ],
    ],
    'Injonction' => [
        [
            'required_level' => 6,
            'note' => '2 créatures',
            'effect' => "Tu lances un ordre d’un mot à jusqu’à deux créatures que tu vois à portée. C’est le même ordre pour toutes. Chacune fait un jet de sauvegarde de Sagesse. Si elle rate, elle obéit à son prochain tour en combat, tout de suite hors combat. Rien ne se passe pour une cible qui ne comprend pas ta langue ou que l’ordre met directement en danger. L’effet cesse si elle ne peut pas obéir.\nOrdres typiques (le MJ tranche pour les autres) :\n- Approche : elle vient vers toi par le chemin le plus court, pièges compris, et s’arrête à 1,5 m.\n- Arrête : elle ne bouge pas et ne dépense aucun PA. En vol, elle reste en l’air si elle peut.\n- Fuis : elle passe son tour à s’éloigner de toi au plus vite.\n- Lâche : elle lâche ce qu’elle tient et son tour finit.\n- Rampe : elle se met à terre et son tour finit.",
        ],
        [
            'required_level' => 12,
            'note' => '3 créatures',
            'effect' => "Tu lances un ordre d’un mot à jusqu’à trois créatures que tu vois à portée. C’est le même ordre pour toutes. Chacune fait un jet de sauvegarde de Sagesse. Si elle rate, elle obéit à son prochain tour en combat, tout de suite hors combat. Rien ne se passe pour une cible qui ne comprend pas ta langue ou que l’ordre met directement en danger. L’effet cesse si elle ne peut pas obéir.\nOrdres typiques (le MJ tranche pour les autres) :\n- Approche : elle vient vers toi par le chemin le plus court, pièges compris, et s’arrête à 1,5 m.\n- Arrête : elle ne bouge pas et ne dépense aucun PA. En vol, elle reste en l’air si elle peut.\n- Fuis : elle passe son tour à s’éloigner de toi au plus vite.\n- Lâche : elle lâche ce qu’elle tient et son tour finit.\n- Rampe : elle se met à terre et son tour finit.",
        ],
        [
            'required_level' => 20,
            'note' => '5 créatures',
            'effect' => "Tu lances un ordre d’un mot à jusqu’à cinq créatures que tu vois à portée. C’est le même ordre pour toutes. Chacune fait un jet de sauvegarde de Sagesse. Si elle rate, elle obéit à son prochain tour en combat, tout de suite hors combat. Rien ne se passe pour une cible qui ne comprend pas ta langue ou que l’ordre met directement en danger. L’effet cesse si elle ne peut pas obéir.\nOrdres typiques (le MJ tranche pour les autres) :\n- Approche : elle vient vers toi par le chemin le plus court, pièges compris, et s’arrête à 1,5 m.\n- Arrête : elle ne bouge pas et ne dépense aucun PA. En vol, elle reste en l’air si elle peut.\n- Fuis : elle passe son tour à s’éloigner de toi au plus vite.\n- Lâche : elle lâche ce qu’elle tient et son tour finit.\n- Rampe : elle se met à terre et son tour finit.",
        ],
    ],
    'Charme personne' => [
        [
            'required_level' => 6,
            'note' => '2 cibles',
            'effect' => 'Jusqu’à deux humanoïdes qui t’entendent et te voient, à portée, font chacun un jet de sauvegarde de Sagesse. Celui qui rate te traite comme un ami de confiance pendant une heure. Il n’est pas ton esclave. Blesser une cible rompt l’effet sur elle. Quand ça se termine, elle sait que tu l’as influencée.',
        ],
        [
            'required_level' => 12,
            'note' => '3 cibles',
            'effect' => 'Jusqu’à trois humanoïdes qui t’entendent et te voient, à portée, font chacun un jet de sauvegarde de Sagesse. Celui qui rate te traite comme un ami de confiance pendant une heure. Il n’est pas ton esclave. Blesser une cible rompt l’effet sur elle. Quand ça se termine, elle sait que tu l’as influencée.',
        ],
    ],
    'Illusion mineure' => [
        [
            'required_level' => 6,
            'note' => 'Son et image',
            'effect' => 'Tu crées un son, une image d’objet, ou les deux à la fois, dans un cube de 1,5 m. Ça ne blesse pas. Un examen attentif (Perspicacité ou Investigation, DD 12) perce l’illusion.',
        ],
        [
            'required_level' => 12,
            'note' => 'Cube 3 m, DD 15',
            'effect' => 'Tu crées un son, une image d’objet, ou les deux à la fois, dans un cube de 3 m. Ça ne blesse pas. Un examen attentif (Perspicacité ou Investigation, DD 15) perce l’illusion.',
        ],
        [
            'required_level' => 20,
            'note' => '10 minutes, DD 18',
            'duration' => '10 minutes',
            'effect' => 'Tu crées un son, une image d’objet, ou les deux à la fois, dans un cube de 3 m, pendant dix minutes. Ça ne blesse pas. Un examen attentif (Perspicacité ou Investigation, DD 18) perce l’illusion.',
        ],
    ],
    'Compréhension des langues' => [
        [
            'required_level' => 6,
            'note' => '8 heures, lecture rapide',
            'duration' => '8 heures',
            'effect' => 'Pendant 8 heures, tu comprends le sens littéral de tout langage parlé. Pour l’écrit, tu touches la surface. Une page = six secondes. Les codes et glyphes non linguistiques restent opaques.',
        ],
        [
            'required_level' => 12,
            'note' => 'Tu te fais comprendre',
            'effect' => 'Pendant 8 heures, tu comprends le sens littéral de tout langage parlé, et toute créature qui parle une langue comprend ce que tu dis. Pour l’écrit, tu touches la surface. Une page = six secondes. Les codes et glyphes non linguistiques restent opaques.',
        ],
    ],
    'Bénédiction' => [
        [
            'required_level' => 6,
            'note' => '4 créatures',
            'effect' => 'Jusqu’à quatre créatures à portée ajoutent 1d4 à un jet d’attaque ou de sauvegarde, une fois chacune, pendant une minute. Pas de cumul avec une autre Bénédiction.',
        ],
        [
            'required_level' => 12,
            'note' => '5 créatures',
            'effect' => 'Jusqu’à cinq créatures à portée ajoutent 1d4 à un jet d’attaque ou de sauvegarde, une fois chacune, pendant une minute. Pas de cumul avec une autre Bénédiction.',
        ],
        [
            'required_level' => 20,
            'note' => '6 créatures, dé 1d6',
            'effect' => 'Jusqu’à six créatures à portée ajoutent 1d6 à un jet d’attaque ou de sauvegarde, une fois chacune, pendant une minute. Pas de cumul avec une autre Bénédiction.',
        ],
    ],
    'Sanctuaire' => [
        [
            'required_level' => 6,
            'note' => '2 créatures',
            'effect' => 'Tu protèges jusqu’à deux créatures à portée. Une créature qui veut attaquer l’une d’elles ou la viser avec un effet néfaste doit d’abord réussir un jet de sauvegarde de Sagesse, sinon elle doit choisir une autre cible. Les effets de zone passent. L’effet cesse pour une créature protégée qui attaque.',
        ],
        [
            'required_level' => 15,
            'note' => '3 créatures',
            'effect' => 'Tu protèges jusqu’à trois créatures à portée. Une créature qui veut attaquer l’une d’elles ou la viser avec un effet néfaste doit d’abord réussir un jet de sauvegarde de Sagesse, sinon elle doit choisir une autre cible. Les effets de zone passent. L’effet cesse pour une créature protégée qui attaque.',
        ],
    ],
    'Assistance' => [
        [
            'required_level' => 6,
            'note' => 'Dé 1d6',
            'effect' => 'Tu touches une créature consentante (toi compris). Elle lance 1d6 et l’ajoute à un test de caractéristique de son choix, avant ou après le jet. Dix minutes pour s’en servir, une seule fois.',
        ],
        [
            'required_level' => 12,
            'note' => 'Deux créatures',
            'effect' => 'Tu touches jusqu’à deux créatures consentantes (toi compris). Chacune lance 1d6 et l’ajoute à un test de caractéristique de son choix, avant ou après le jet. Dix minutes pour s’en servir, une seule fois chacune.',
        ],
    ],
    'Détection de la magie' => [
        [
            'required_level' => 6,
            'note' => 'Rayon 18 m',
            'effect' => 'Pendant dix minutes, tu sens la présence de magie dans un rayon de 18 m. Tu vois une aura faible sur les objets et créatures magiques. Tu ne lis pas le sort exact : juste qu’il y a de la magie, et une idée vague de son école (illusion, abjuration…).',
        ],
        [
            'required_level' => 12,
            'note' => 'École précise',
            'effect' => 'Pendant dix minutes, tu sens la présence de magie dans un rayon de 18 m. Tu vois une aura faible sur les objets et créatures magiques. Tu ne lis pas le sort exact, mais tu connais son école (illusion, abjuration…) et tu sais s’il est néfaste.',
        ],
    ],
    'Saut' => [
        [
            'required_level' => 6,
            'note' => '10 minutes',
            'duration' => '10 minutes',
            'effect' => 'Tu touches une créature. Sa distance de saut est triplée pendant dix minutes.',
        ],
        [
            'required_level' => 12,
            'note' => 'Deux créatures',
            'effect' => 'Tu touches jusqu’à deux créatures. Leur distance de saut est triplée pendant dix minutes.',
        ],
    ],
    'Baies nourricières' => [
        [
            'required_level' => 6,
            'note' => '15 baies',
            'effect' => 'Jusqu’à quinze baies apparaissent dans ta main. Une baie rend 1 point de vie et nourrit pour la journée. Elles perdent leur magie après 24 heures.',
        ],
        [
            'required_level' => 12,
            'note' => '2 PV par baie',
            'effect' => 'Jusqu’à quinze baies apparaissent dans ta main. Une baie rend 2 points de vie et nourrit pour la journée. Elles perdent leur magie après 24 heures.',
        ],
    ],
    'Léger comme une plume' => [
        [
            'required_level' => 6,
            'note' => 'Portée 36 m',
            'po' => '0-24 (36m)',
            'effect' => 'Choisis jusqu’à cinq créatures en train de chuter, à portée. Tu concentres ton Wakfu et tu leur donnes le trait léger pendant 12 secondes (2 tours en combat). Une créature qui atterrit pendant ce temps ne subit pas de dégâts de chute et se reçoit sur ses pieds.',
        ],
        [
            'required_level' => 12,
            'note' => 'Dix créatures, 1 minute',
            'duration' => '1 minute',
            'effect' => 'Choisis jusqu’à dix créatures en train de chuter, à portée. Tu concentres ton Wakfu et tu leur donnes le trait léger pendant une minute (10 tours en combat). Une créature qui atterrit pendant ce temps ne subit pas de dégâts de chute et se reçoit sur ses pieds.',
        ],
    ],
    'Communication avec les animaux' => [
        [
            'required_level' => 6,
            'note' => '1 heure',
            'duration' => '1 heure',
            'effect' => 'Pendant une heure, tu comprends les bêtes et tu leur parles. Elles décrivent ce qu’elles voient à leur mesure. Une petite faveur, si le MJ l’accepte.',
        ],
        [
            'required_level' => 12,
            'note' => 'Les plantes aussi',
            'effect' => 'Pendant une heure, tu comprends les bêtes et les plantes, et tu leur parles. Elles décrivent ce qu’elles ont vu ou senti à leur mesure. Une bête peut te rendre une petite faveur, si le MJ l’accepte.',
        ],
    ],
    'Choc des titans' => [
        [
            'required_level' => 9,
            'note' => 'Il te vise en priorité',
            'effect' => 'Tu défies un adversaire à portée pendant une minute. Tant que tu n’attaques que lui, tu as l’avantage à ta première attaque à chacun de tes tours. Lui a un désavantage aux attaques contre une autre cible que toi.',
        ],
        [
            'required_level' => 15,
            'note' => 'Toute la scène',
            'effect' => 'Tu défies un adversaire à portée pendant une minute. Tant que tu n’attaques que lui, tu as l’avantage à ta première attaque à chacun de tes tours. Lui a un désavantage aux attaques contre une autre cible que toi, et il ne peut pas s’éloigner de toi sans réussir un jet de sauvegarde de Sagesse.',
        ],
    ],
    'Bouclier de la foi' => [
        [
            'required_level' => 9,
            'note' => 'Deux créatures',
            'effect' => 'Un champ scintillant entoure jusqu’à deux créatures de ton choix à portée. Chacune gagne +2 à la CA pendant dix minutes.',
        ],
        [
            'required_level' => 15,
            'note' => '+3 CA',
            'effect' => 'Un champ scintillant entoure jusqu’à deux créatures de ton choix à portée. Chacune gagne +3 à la CA pendant dix minutes.',
        ],
    ],
    'Amitié avec les animaux' => [
        [
            'required_level' => 6,
            'note' => 'Deux bêtes',
            'effect' => 'Jusqu’à deux bêtes qui t’entendent et te voient font chacune un jet de Sagesse. Celle qui rate te traite comme un ami pendant 24 heures. Intelligence 2 ou plus : l’effet échoue. Blesser une bête rompt l’effet sur elle.',
        ],
        [
            'required_level' => 12,
            'note' => 'Trois bêtes',
            'effect' => 'Jusqu’à trois bêtes qui t’entendent et te voient font chacune un jet de Sagesse. Celle qui rate te traite comme un ami pendant 24 heures. Intelligence 2 ou plus : l’effet échoue. Blesser une bête rompt l’effet sur elle.',
        ],
    ],
    'Texte illusoire' => [
        [
            'required_level' => 6,
            'note' => '30 jours',
            'duration' => '30 jours',
            'effect' => 'Tu écris un message sur un support. Pendant 30 jours, pour tout le monde sauf les destinataires que tu nommes, le texte paraît anodin ou illisible. Un lecteur autorisé voit le vrai message. Dispel ou examen magique peut le trahir.',
        ],
        [
            'required_level' => 12,
            'note' => '1 an',
            'duration' => '1 an',
            'effect' => 'Tu écris un message sur un support. Pendant un an, pour tout le monde sauf les destinataires que tu nommes, le texte paraît anodin ou illisible. Un lecteur autorisé voit le vrai message. Dispel ou examen magique peut le trahir.',
        ],
    ],
    'Corde enchantée' => [
        [
            'required_level' => 6,
            'note' => '8 heures',
            'duration' => '8 heures',
            'effect' => "Tu touches une corde d’au plus 18 m. Elle se dresse à la verticale. En haut, une entrée invisible donne sur un abri hors du monde, pendant 8 heures.\nOn y entre en grimpant à la corde. Huit créatures de taille M ou moins y tiennent. On peut remonter la corde à l’intérieur pour la cacher.\nAttaques, aptitudes et sorts ne traversent pas l’entrée, dans un sens comme dans l’autre. Une fenêtre de 90 cm sur 1,5 m, centrée sur la corde, permet de voir dehors.\nQuand l’effet se termine, tout ce qui est dedans tombe dehors.",
        ],
        [
            'required_level' => 12,
            'note' => '12 créatures',
            'effect' => "Tu touches une corde d’au plus 18 m. Elle se dresse à la verticale. En haut, une entrée invisible donne sur un abri hors du monde, pendant 8 heures.\nOn y entre en grimpant à la corde. Douze créatures de taille M ou moins y tiennent. On peut remonter la corde à l’intérieur pour la cacher.\nAttaques, aptitudes et sorts ne traversent pas l’entrée, dans un sens comme dans l’autre. Une fenêtre de 90 cm sur 1,5 m, centrée sur la corde, permet de voir dehors.\nQuand l’effet se termine, tout ce qui est dedans tombe dehors.",
        ],
    ],
    'Verrou magique' => [
        [
            'required_level' => 9,
            'note' => 'Deux ouvertures',
            'effect' => "Tu touches jusqu’à deux ouvertures fermées (porte, fenêtre, portail, coffre…). Elles se verrouillent jusqu’à ce qu’on dissipe l’effet. Toi et les créatures que tu désignes les ouvrez normalement. Tu peux fixer un mot de passe : prononcé à 1,5 m ou moins, il lève le verrou pendant 1 minute. Sinon, il faut briser l’objet ou dissiper l’effet. Un Déblocage suspend le verrou 10 minutes.\nTant que le verrou tient, le DD pour briser l’objet ou crocheter ses serrures augmente de 10.",
        ],
        [
            'required_level' => 15,
            'note' => 'Déblocage : 1 minute',
            'effect' => "Tu touches jusqu’à deux ouvertures fermées (porte, fenêtre, portail, coffre…). Elles se verrouillent jusqu’à ce qu’on dissipe l’effet. Toi et les créatures que tu désignes les ouvrez normalement. Tu peux fixer un mot de passe : prononcé à 1,5 m ou moins, il lève le verrou pendant 1 minute. Sinon, il faut briser l’objet ou dissiper l’effet. Un Déblocage ne suspend le verrou que 1 minute.\nTant que le verrou tient, le DD pour briser l’objet ou crocheter ses serrures augmente de 10.",
        ],
    ],
    'Collet magique' => [
        [
            'required_level' => 6,
            'note' => '+1 cible (2 PA)',
            'effect' => "Tu poses un piège dans une zone de 3 m de rayon autour d’un point à portée, pendant une heure. La zone doit être en terrain naturel (pas de route, pas de bâtiment). La première créature qui la traverse fait un jet de sauvegarde d’Agilité. Si elle réussit, elle est à terre. Si elle rate, elle est à terre et entravée.\nÀ terre : elle arrête son déplacement et perd l’action en cours. Entravée : elle peut dépenser tous ses PA à son tour pour un nouveau jet d’Agilité ou de Force (au choix) et se libérer.\nPour 2 PA de plus, le piège prend une créature de plus (les deux premières qui traversent).",
        ],
        [
            'required_level' => 12,
            'note' => 'Jusqu’à +3 cibles',
            'effect' => "Tu poses un piège dans une zone de 3 m de rayon autour d’un point à portée, pendant une heure. La zone doit être en terrain naturel (pas de route, pas de bâtiment). La première créature qui la traverse fait un jet de sauvegarde d’Agilité. Si elle réussit, elle est à terre. Si elle rate, elle est à terre et entravée.\nÀ terre : elle arrête son déplacement et perd l’action en cours. Entravée : elle peut dépenser tous ses PA à son tour pour un nouveau jet d’Agilité ou de Force (au choix) et se libérer.\nPour 2 PA de plus par créature, le piège prend jusqu’à trois créatures de plus (dans l’ordre où elles traversent).",
        ],
        [
            'required_level' => 20,
            'note' => 'Jusqu’à +5 cibles',
            'effect' => "Tu poses un piège dans une zone de 3 m de rayon autour d’un point à portée, pendant une heure. La zone doit être en terrain naturel (pas de route, pas de bâtiment). La première créature qui la traverse fait un jet de sauvegarde d’Agilité. Si elle réussit, elle est à terre. Si elle rate, elle est à terre et entravée.\nÀ terre : elle arrête son déplacement et perd l’action en cours. Entravée : elle peut dépenser tous ses PA à son tour pour un nouveau jet d’Agilité ou de Force (au choix) et se libérer.\nPour 2 PA de plus par créature, le piège prend jusqu’à cinq créatures de plus (dans l’ordre où elles traversent).",
        ],
    ],
    'Protection contre le poison' => [
        [
            'required_level' => 6,
            'note' => 'Deux créatures',
            'effect' => "Tu touches jusqu’à deux créatures (toi compris). Si l’une est empoisonnée, tu neutralises ce poison. Si elle en subit plusieurs, tu en neutralises un que tu as détecté, ou un au hasard.\nPendant une heure, chaque cible a l’avantage aux jets de sauvegarde contre le poison et résiste aux dégâts de poison.",
        ],
        [
            'required_level' => 12,
            'note' => '8 heures',
            'duration' => '8 heures',
            'effect' => "Tu touches jusqu’à deux créatures (toi compris). Si l’une est empoisonnée, tu neutralises ce poison. Si elle en subit plusieurs, tu en neutralises un que tu as détecté, ou un au hasard.\nPendant 8 heures, chaque cible a l’avantage aux jets de sauvegarde contre le poison et résiste aux dégâts de poison.",
        ],
    ],
    'Restauration inférieure' => [
        [
            'required_level' => 6,
            'note' => 'Maladie et états',
            'effect' => 'Tu touches une créature. Tu mets fin à une maladie qui l’affecte et tu lui retires ses états, négatifs comme positifs.',
        ],
        [
            'required_level' => 12,
            'note' => 'Deux créatures',
            'effect' => 'Tu touches jusqu’à deux créatures. Pour chacune, tu mets fin à une maladie qui l’affecte et tu lui retires ses états, négatifs comme positifs.',
        ],
    ],
    'Aide' => [
        [
            'required_level' => 6,
            'note' => '4 créatures',
            'effect' => 'Jusqu’à quatre créatures à portée gagnent des points de vie temporaires égaux à trois fois ton bonus de maîtrise. Ils ne se cumulent pas avec d’autres points de vie temporaires.',
        ],
        [
            'required_level' => 12,
            'note' => '4 × maîtrise',
            'effect' => 'Jusqu’à quatre créatures à portée gagnent des points de vie temporaires égaux à quatre fois ton bonus de maîtrise. Ils ne se cumulent pas avec d’autres points de vie temporaires.',
        ],
    ],
    'Localiser un objet' => [
        [
            'required_level' => 9,
            'note' => 'Portée 1,5 km',
            'po' => '1,5 km',
            'effect' => 'Tu nommes un objet que tu as déjà vu de près, ou un type d’objet. Pendant 10 minutes tu sens sa direction s’il est dans 1,5 km. Une couche de plomb bloque.',
        ],
        [
            'required_level' => 15,
            'note' => '1 heure',
            'duration' => '1 heure',
            'effect' => 'Tu nommes un objet que tu as déjà vu de près, ou un type d’objet. Pendant une heure tu sens sa direction et sa distance approximative s’il est dans 1,5 km. Une couche de plomb bloque.',
        ],
    ],
    'Bouche magique' => [
        [
            'required_level' => 6,
            'note' => '50 mots',
            'effect' => 'Tu poses un message d’au plus cinquante mots dans un objet que personne ne porte. Quand la condition que tu fixes arrive, la bouche le dit une fois (ou jusqu’à dix minutes si tu l’as prévu).',
        ],
        [
            'required_level' => 12,
            'note' => 'Déclenchements répétés',
            'effect' => 'Tu poses un message d’au plus cinquante mots dans un objet que personne ne porte. Chaque fois que la condition que tu fixes arrive, la bouche le dit (ou jusqu’à dix minutes si tu l’as prévu). Elle reste jusqu’à ce que tu la dissipes.',
        ],
    ],
    'Lévitation' => [
        [
            'required_level' => 6,
            'note' => 'Hauteur 12 m',
            'effect' => 'Une créature ou un objet à portée (jusqu’à 250 kg) s’élève jusqu’à 12 m et reste suspendu. Une cible non consentante résiste avec un jet de sauvegarde de Vitalité. Elle ne vole pas : elle se tracte sur une surface proche comme en escalade. Tu peux monter ou descendre la cible de 12 m à ton tour.',
        ],
        [
            'required_level' => 12,
            'note' => 'Deux cibles',
            'effect' => 'Jusqu’à deux créatures ou objets à portée (jusqu’à 250 kg chacun) s’élèvent jusqu’à 12 m et restent suspendus. Une cible non consentante résiste avec un jet de sauvegarde de Vitalité. Elle ne vole pas : elle se tracte sur une surface proche comme en escalade. Tu peux monter ou descendre chaque cible de 12 m à ton tour.',
        ],
    ],
    'Apaisement des émotions' => [
        [
            'required_level' => 6,
            'note' => 'Rayon 9 m',
            'effect' => 'Dans une sphère de 9 m de rayon, chaque humanoïde fait un jet de sauvegarde de Chance. En cas d’échec, tu retires charme ou terreur, ou tu le rends indifférent aux provocations pendant une minute.',
        ],
        [
            'required_level' => 12,
            'note' => '10 minutes',
            'duration' => '10 minutes',
            'effect' => 'Dans une sphère de 9 m de rayon, chaque humanoïde fait un jet de sauvegarde de Chance. En cas d’échec, tu retires charme ou terreur, ou tu le rends indifférent aux provocations pendant dix minutes.',
        ],
    ],
    'Détection des pensées' => [
        [
            'required_level' => 6,
            'note' => '10 minutes',
            'duration' => '10 minutes',
            'effect' => 'Pendant dix minutes, tu lis les pensées de surface d’une créature à portée qui parle au moins une langue. Tu peux passer à une autre créature à portée. Pour creuser plus loin, elle fait un jet de sauvegarde de Sagesse ; en cas d’échec tu sens une émotion ou une intention, en cas de succès elle te sent fouiller.',
        ],
        [
            'required_level' => 12,
            'note' => 'Souvenir récent',
            'effect' => 'Pendant dix minutes, tu lis les pensées de surface d’une créature à portée qui parle au moins une langue. Tu peux passer à une autre créature à portée. Pour creuser plus loin, elle fait un jet de sauvegarde de Sagesse ; en cas d’échec tu sens une émotion ou une intention, et tu vois un souvenir récent lié à ce qui l’occupe. En cas de succès, elle te sent fouiller.',
        ],
    ],
    'Suggestion' => [
        [
            'required_level' => 9,
            'note' => '24 heures',
            'duration' => '24 heures',
            'effect' => 'Tu proposes une conduite raisonnable, en une ou deux phrases, à une créature qui t’entend et te comprend. Elle doit réussir un jet de sauvegarde de Sagesse, sinon elle suit ta suggestion jusqu’à 24 heures. Une demande clairement suicidaire échoue. Les créatures immunisées au charme ne sont pas affectées.',
        ],
        [
            'required_level' => 15,
            'note' => 'Trois cibles',
            'effect' => 'Tu proposes une conduite raisonnable, en une ou deux phrases, à jusqu’à trois créatures qui t’entendent et te comprennent. Chacune doit réussir un jet de sauvegarde de Sagesse, sinon elle suit ta suggestion jusqu’à 24 heures. Une demande clairement suicidaire échoue. Les créatures immunisées au charme ne sont pas affectées.',
        ],
    ],
    'Zone de vérité' => [
        [
            'required_level' => 6,
            'note' => 'Rayon 9 m',
            'effect' => 'Tu poses une sphère de 9 m de rayon. Une créature qui y entre ou y commence son tour doit réussir un jet de sauvegarde de Chance, sinon elle ne peut pas mentir délibérément tant qu’elle reste dedans. Tu sais qui a réussi ou raté.',
        ],
        [
            'required_level' => 12,
            'note' => '1 heure',
            'duration' => '1 heure',
            'effect' => 'Tu poses une sphère de 9 m de rayon pendant une heure. Une créature qui y entre ou y commence son tour doit réussir un jet de sauvegarde de Chance, sinon elle ne peut pas mentir délibérément tant qu’elle reste dedans. Tu sais qui a réussi ou raté.',
        ],
    ],
    'Invisibilité' => [
        [
            'required_level' => 9,
            'note' => '2 cibles',
            'effect' => 'Tu touches jusqu’à deux créatures consentantes. Chacune devient invisible, avec tout ce qu’elle porte, pendant une heure ou jusqu’à ce qu’elle attaque ou lance une capacité néfaste. Voir l’invisible et certains sens la décèlent encore.',
        ],
        [
            'required_level' => 15,
            'note' => '3 cibles',
            'effect' => 'Tu touches jusqu’à trois créatures consentantes. Chacune devient invisible, avec tout ce qu’elle porte, pendant une heure ou jusqu’à ce qu’elle attaque ou lance une capacité néfaste. Voir l’invisible et certains sens la décèlent encore.',
        ],
    ],
    'Augure' => [
        [
            'required_level' => 9,
            'note' => 'Un indice en plus',
            'effect' => "Tu utilises la méthode de divination de ton choix pour recevoir un présage d’une entité d’un autre monde (souvent ton dieu). Il porte sur ce que tu comptes faire dans les 30 prochaines minutes. Le MJ choisit un présage (il peut lancer 1d4) :\n1. Bonheur : résultat positif.\n2. Malheur : résultat négatif.\n3. Bonheur et malheur : du positif et du négatif.\n4. Rien : ni positif ni négatif.\nEn plus, le MJ te donne un indice court : une phrase ou une image.\nLe présage ne tient pas compte d’un changement de circonstances (nouveaux sorts, compagnon perdu ou arrivé).\nSi tu relances Augure avant un long repos, chaque lancer en plus du premier a 25 % de chances de donner un présage aléatoire. Le MJ fait ce jet en secret.",
        ],
    ],
    'Silence' => [
        [
            'required_level' => 6,
            'note' => 'Rayon 9 m',
            'effect' => 'Tu poses une sphère de 9 m de rayon. Aucun son n’y entre ni n’en sort. On ne peut pas y lancer une capacité qui exige la parole. Tu restes concentré. Pas de dégâts.',
        ],
        [
            'required_level' => 12,
            'note' => 'Sans concentration, 1 heure',
            'duration' => '1 heure',
            'effect' => 'Tu poses une sphère de 9 m de rayon pendant une heure. Aucun son n’y entre ni n’en sort. On ne peut pas y lancer une capacité qui exige la parole. Tu n’as pas besoin de rester concentré. Pas de dégâts.',
        ],
    ],
    "Voir l'invisible" => [
        [
            'required_level' => 6,
            'note' => '8 heures',
            'duration' => '8 heures',
            'effect' => 'Pendant 8 heures, tu vois les créatures et objets invisibles dans ton champ de vision, comme une brume. Ça ne perce pas les murs ni l’obscurité magique.',
        ],
        [
            'required_level' => 12,
            'note' => 'Un allié en plus',
            'po' => 'toucher',
            'effect' => 'Pendant 8 heures, toi et une créature consentante que tu touches voyez les créatures et objets invisibles dans votre champ de vision, comme une brume. Ça ne perce pas les murs ni l’obscurité magique.',
        ],
    ],
    'Connais ta cible' => [
        [
            'required_level' => 9,
            'note' => 'Observation plus rapide',
            'pa' => '2',
            'effect' => "Tu observes une créature que tu vois. Tu restes concentré sur elle. Si tu regardes ailleurs, tu ne repars pas de zéro : tu refais seulement l’étape en cours.\n30 secondes : tu nommes une caractéristique. Tu sais si la sienne est supérieure, égale ou inférieure à la tienne.\n+30 secondes (1 minute en tout), seulement pour une caractéristique déjà comparée : tu apprends le chiffre.\n5 minutes : tu apprends un trait ou un état actuel. Le MJ le nomme. Pas une fiche complète.\nCoût : 2 PA depuis la réserve de Wakfu. Les secondes d’observation restent nécessaires hors combat ; en combat, les 2 PA ne remplacent pas l’observation.\nRituel (si ta spécialisation te le donne, sans PA) : 10 minutes pour le plus / moins / égal, 10 minutes et demie pour le chiffre, 15 minutes pour le trait ou l’état.",
        ],
        [
            'required_level' => 15,
            'note' => 'Comparaison en combat',
            'pa' => '2',
            'effect' => "Tu observes une créature que tu vois. Tu restes concentré sur elle. Si tu regardes ailleurs, tu ne repars pas de zéro : tu refais seulement l’étape en cours.\n30 secondes : tu nommes une caractéristique. Tu sais si la sienne est supérieure, égale ou inférieure à la tienne.\n+30 secondes (1 minute en tout), seulement pour une caractéristique déjà comparée : tu apprends le chiffre.\n5 minutes : tu apprends un trait ou un état actuel. Le MJ le nomme. Pas une fiche complète.\nCoût : 2 PA depuis la réserve de Wakfu. En combat, les 2 PA remplacent les 30 secondes de la comparaison (plus / moins / égal) : tu l’obtiens tout de suite. Les autres étapes gardent leur temps d’observation.\nRituel (si ta spécialisation te le donne, sans PA) : 10 minutes pour le plus / moins / égal, 10 minutes et demie pour le chiffre, 15 minutes pour le trait ou l’état.",
        ],
    ],
    'Localiser des animaux ou des plantes' => [
        [
            'required_level' => 6,
            'note' => 'Rayon 15 km',
            'po' => '15 km',
            'effect' => 'Tu décris ou tu nommes un type précis de bête ou de plante. Tu écoutes la nature autour de toi et tu sais dans quelle direction et à quelle distance se trouve le spécimen le plus proche, s’il y en a un dans un rayon de 15 km.',
        ],
        [
            'required_level' => 12,
            'note' => 'Les trois plus proches',
            'effect' => 'Tu décris ou tu nommes un type précis de bête ou de plante. Tu écoutes la nature autour de toi et tu sais dans quelle direction et à quelle distance se trouvent les trois spécimens les plus proches, s’il y en a dans un rayon de 15 km.',
        ],
    ],
    "Pattes d'araignée" => [
        [
            'required_level' => 6,
            'note' => 'Deux créatures',
            'effect' => 'Tu touches jusqu’à deux créatures consentantes (toi compris). Pendant une heure, chacune se déplace sur les murs et au plafond, tête en bas, les mains libres. Sa vitesse d’escalade est égale à sa vitesse de marche.',
        ],
        [
            'required_level' => 12,
            'note' => '8 heures',
            'duration' => '8 heures',
            'effect' => 'Tu touches jusqu’à deux créatures consentantes (toi compris). Pendant 8 heures, chacune se déplace sur les murs et au plafond, tête en bas, les mains libres. Sa vitesse d’escalade est égale à sa vitesse de marche.',
        ],
    ],
    'Passage sans trace' => [
        [
            'required_level' => 9,
            'note' => '8 heures',
            'duration' => '8 heures',
            'effect' => 'Pendant 8 heures, toi et les alliés que tu choisis dans 9 m : +10 aux tests de Discrétion, aucune trace évidente. Une piste magique peut encore vous suivre.',
        ],
        [
            'required_level' => 15,
            'note' => 'Piste magique brouillée',
            'effect' => 'Pendant 8 heures, toi et les alliés que tu choisis dans 9 m : +10 aux tests de Discrétion, aucune trace évidente. Une piste magique qui vous cherche doit réussir un jet de Sagesse DD 18, sinon elle perd votre trace.',
        ],
    ],
    'Vision dans le noir' => [
        [
            'required_level' => 6,
            'note' => 'Deux créatures',
            'effect' => 'Tu touches jusqu’à deux créatures consentantes (toi compris). Pendant 8 heures, chacune voit dans le noir jusqu’à 18 m.',
        ],
        [
            'required_level' => 12,
            'note' => 'Portée 36 m',
            'effect' => 'Tu touches jusqu’à deux créatures consentantes (toi compris). Pendant 8 heures, chacune voit dans le noir jusqu’à 36 m.',
        ],
    ],
    'Trouver les pièges' => [
        [
            'required_level' => 6,
            'note' => 'Direction du piège',
            'effect' => "Tu perçois la présence de tout piège à portée et dans ton champ de vision. Un piège, ici, c’est ce qui a été conçu pour nuire par surprise : alarme, glyphe de garde, fosse piégée. Pas un plancher pourri, un plafond instable ou un trou naturel caché.\nTu connais la direction de chaque piège et la nature générale du danger, pas son emplacement exact.",
        ],
        [
            'required_level' => 12,
            'note' => 'Emplacement exact',
            'effect' => "Tu perçois la présence de tout piège à portée et dans ton champ de vision. Un piège, ici, c’est ce qui a été conçu pour nuire par surprise : alarme, glyphe de garde, fosse piégée. Pas un plancher pourri, un plafond instable ou un trou naturel caché.\nTu connais l’emplacement exact de chaque piège, son déclencheur et la nature générale du danger.",
        ],
    ],
    'Bourrasque' => [
        [
            'required_level' => 6,
            'note' => 'Poussée 10 m',
            'effect' => 'Un vent fort souffle dans une ligne de 18 m de long et 3 m de large. Les créatures de taille M ou moins qui démarrent leur tour dans la ligne ou y entrent doivent réussir un jet de Force, sinon elles sont poussées de 10 m dans le sens du vent. Le vent éteint les flammes non protégées. Pas de dégâts.',
        ],
        [
            'required_level' => 12,
            'note' => 'Ligne 36 m, taille G',
            'po' => '36 m',
            'effect' => 'Un vent fort souffle dans une ligne de 36 m de long et 3 m de large. Les créatures de taille G ou moins qui démarrent leur tour dans la ligne ou y entrent doivent réussir un jet de Force, sinon elles sont poussées de 10 m dans le sens du vent. Le vent éteint les flammes non protégées. Pas de dégâts.',
        ],
    ],
    'Cécité/Surdité' => [
        [
            'required_level' => 6,
            'note' => '2 cibles',
            'effect' => 'Jusqu’à deux créatures à portée font chacune un jet de sauvegarde de Vitalité, sinon elles sont aveuglées ou assourdies pendant une minute (ton choix pour chacune). Chacune peut retenter le jet à la fin de chacun de ses tours. Pas de dégâts.',
        ],
        [
            'required_level' => 12,
            'note' => '3 cibles',
            'effect' => 'Jusqu’à trois créatures à portée font chacune un jet de sauvegarde de Vitalité, sinon elles sont aveuglées ou assourdies pendant une minute (ton choix pour chacune). Chacune peut retenter le jet à la fin de chacun de ses tours. Pas de dégâts.',
        ],
    ],
    'Déblocage' => [
        [
            'required_level' => 6,
            'note' => 'Deux serrures',
            'effect' => "Choisis un objet à portée que tu vois : porte, boîte, coffre, menottes, cadenas, ou tout objet fermé, par un système ordinaire ou magique.\nUne serrure ordinaire, une porte coincée ou bloquée par une barre se déverrouille. Si l’objet a plusieurs serrures, tu en ouvres deux. Un Verrou magique est suspendu pendant 10 minutes : on ouvre et on ferme normalement.\nUn cliquetis très fort sort de l’objet. On l’entend à 90 m.",
        ],
        [
            'required_level' => 12,
            'note' => 'Rituel possible',
            'ritual_available' => true,
            'effect' => "Choisis un objet à portée que tu vois : porte, boîte, coffre, menottes, cadenas, ou tout objet fermé, par un système ordinaire ou magique.\nUne serrure ordinaire, une porte coincée ou bloquée par une barre se déverrouille. Si l’objet a plusieurs serrures, tu en ouvres deux. Un Verrou magique est suspendu pendant 10 minutes : on ouvre et on ferme normalement.\nUn cliquetis très fort sort de l’objet. On l’entend à 90 m.\nTu peux lancer cette capacité en rituel.",
        ],
    ],
    'Ténèbres' => [
        [
            'required_level' => 6,
            'note' => 'Rayon 6 m',
            'effect' => "Des ténèbres magiques se répandent depuis un point à portée, dans une sphère de 6 m de rayon, pendant dix minutes. Elles contournent les angles. La vision dans le noir ne les perce pas et une lumière non magique ne les éclaire pas.\nSi tu choisis un objet que tu tiens, ou que personne ne porte, les ténèbres en sortent et le suivent. Le couvrir entièrement (bol, heaume) les bloque.\nSi la zone touche une lumière issue d’une capacité de niveau égal ou inférieur, cette lumière est dissipée.",
        ],
        [
            'required_level' => 12,
            'note' => 'Rayon 6 m, 1 heure',
            'duration' => '1 heure',
            'effect' => "Des ténèbres magiques se répandent depuis un point à portée, dans une sphère de 6 m de rayon, pendant une heure. Elles contournent les angles. La vision dans le noir ne les perce pas et une lumière non magique ne les éclaire pas.\nSi tu choisis un objet que tu tiens, ou que personne ne porte, les ténèbres en sortent et le suivent. Le couvrir entièrement (bol, heaume) les bloque.\nSi la zone touche une lumière issue d’une capacité de niveau égal ou inférieur, cette lumière est dissipée.",
        ],
    ],
    'Comédien·ne' => [
        [
            'required_level' => 12,
            'note' => 'Six secondes d’écoute',
            'effect' => 'Tu imites la voix ou le son d’une créature que tu as écoutée au moins six secondes.',
        ],
    ],
    'Non-détection' => [
        [
            'required_level' => 9,
            'note' => 'Deux cibles',
            'effect' => 'Pendant 8 heures, tu caches jusqu’à deux cibles que tu touches (toi compris) à la magie de divination. Une cible peut être une créature consentante, un endroit ou un objet d’au plus 3 m. La divination ne peut plus la viser et les organes de scrutation magiques ne la perçoivent plus.',
        ],
        [
            'required_level' => 15,
            'note' => '24 heures',
            'duration' => '24 heures',
            'effect' => 'Pendant 24 heures, tu caches jusqu’à deux cibles que tu touches (toi compris) à la magie de divination. Une cible peut être une créature consentante, un endroit ou un objet d’au plus 3 m. La divination ne peut plus la viser et les organes de scrutation magiques ne la perçoivent plus.',
        ],
    ],
    "Lueur d'espoir" => [
        [
            'required_level' => 9,
            'note' => 'Jets de Vitalité aussi',
            'effect' => 'Choisis autant de créatures consentantes à portée que tu veux. Pendant une minute, elles ont l’avantage aux jets de sauvegarde de Sagesse, de Vitalité et contre la mort. Quand elles reçoivent des soins, elles récupèrent le maximum de points de vie possible.',
        ],
        [
            'required_level' => 15,
            'note' => '10 minutes',
            'duration' => '10 minutes',
            'effect' => 'Choisis autant de créatures consentantes à portée que tu veux. Pendant dix minutes, elles ont l’avantage aux jets de sauvegarde de Sagesse, de Vitalité et contre la mort. Quand elles reçoivent des soins, elles récupèrent le maximum de points de vie possible.',
        ],
    ],
    'Revigorer' => [
        [
            'required_level' => 9,
            'note' => 'Mort depuis 10 minutes',
            'effect' => 'Tu touches une créature morte depuis dix minutes au plus. Elle revient à la vie avec 1 point de vie. Ça ne marche pas sur une créature morte de vieillesse et ça ne rend pas les parties du corps manquantes.',
        ],
        [
            'required_level' => 15,
            'note' => 'Retour à 1d8 PV',
            'effect' => 'Tu touches une créature morte depuis dix minutes au plus. Elle revient à la vie avec 1d8 points de vie. Ça ne marche pas sur une créature morte de vieillesse et ça ne rend pas les parties du corps manquantes.',
        ],
    ],
    "Création de nourriture et d'eau" => [
        [
            'required_level' => 9,
            'note' => '30 humanoïdes',
            'effect' => 'Tu crées 50 kg de nourriture et 240 litres d’eau, par terre ou dans des récipients à portée. Ça nourrit et abreuve trente humanoïdes ou dix montures pendant 24 heures. C’est fade mais nourrissant. La nourriture se gâte si personne ne la mange dans les 24 heures. L’eau est claire et ne croupit pas.',
        ],
        [
            'required_level' => 15,
            'note' => '45 humanoïdes',
            'effect' => 'Tu crées 75 kg de nourriture et 360 litres d’eau, par terre ou dans des récipients à portée. Ça nourrit et abreuve quarante-cinq humanoïdes ou quinze montures pendant 24 heures. C’est fade mais nourrissant. La nourriture se gâte si personne ne la mange dans les 24 heures. L’eau est claire et ne croupit pas.',
        ],
    ],
    'Monture fantôme' => [
        [
            'required_level' => 9,
            'note' => '8 heures',
            'duration' => '8 heures',
            'effect' => "Une monture de taille G, presque réelle, apparaît au sol à portée, pendant 8 heures. Tu choisis son apparence. Elle a toujours selle, mors et bride. Cet équipement part en fumée si on l’emporte à plus de 3 m d’elle.\nToi ou une créature de ton choix pouvez la chevaucher. Elle a le profil d’une monture de ton choix que tu peux monter (de ton niveau ou moins). Elle parcourt 15 km par heure, 20 km au galop.\nÀ la fin, elle s’efface en une minute : le temps de descendre. Elle disparaît aussi si tu la renvoies ou si elle subit le moindre dégât.\nEn rituel, tu n’invoques qu’une monture. Pour en invoquer plus, dépense des PA.",
        ],
        [
            'required_level' => 15,
            'note' => 'Résiste au premier coup',
            'effect' => "Une monture de taille G, presque réelle, apparaît au sol à portée, pendant 8 heures. Tu choisis son apparence. Elle a toujours selle, mors et bride. Cet équipement part en fumée si on l’emporte à plus de 3 m d’elle.\nToi ou une créature de ton choix pouvez la chevaucher. Elle a le profil d’une monture de ton choix que tu peux monter (de ton niveau ou moins). Elle parcourt 15 km par heure, 20 km au galop.\nÀ la fin, elle s’efface en une minute : le temps de descendre. Elle disparaît si tu la renvoies, ou au deuxième dégât qu’elle subit : elle ignore le premier.\nEn rituel, tu n’invoques qu’une monture. Pour en invoquer plus, dépense des PA.",
        ],
    ],
    'Détection des vivants' => [
        [
            'required_level' => 9,
            'note' => 'Rayon 18 m',
            'effect' => 'Pendant dix minutes, tu sens où se trouve chaque créature vivante non invoquée dans un rayon de 18 m, quels que soient les obstacles à tes autres sens. Les créatures mortes ne sont pas détectées. Une créature qui veut cacher sa force vitale fait un jet de sauvegarde de Chance (DD 10 + ta Chance). Si elle réussit, tu ne la sens pas. Si tu relances la capacité, elle refait son jet.',
        ],
        [
            'required_level' => 15,
            'note' => 'Rayon 36 m, 1 heure',
            'duration' => '1 heure',
            'effect' => 'Pendant une heure, tu sens où se trouve chaque créature vivante non invoquée dans un rayon de 36 m, quels que soient les obstacles à tes autres sens. Les créatures mortes ne sont pas détectées. Une créature qui veut cacher sa force vitale fait un jet de sauvegarde de Chance (DD 10 + ta Chance). Si elle réussit, tu ne la sens pas. Si tu relances la capacité, elle refait son jet.',
        ],
    ],
    'Clairvoyance' => [
        [
            'required_level' => 9,
            'note' => 'Vue et ouïe',
            'effect' => "Tu crées un organe sensoriel invisible à portée, pendant dix minutes. Il doit être dans un endroit que tu connais (déjà vu ou visité) ou dans un endroit évident (derrière une porte, un angle de mur, dans un bosquet). On ne peut ni l’attaquer ni interagir avec.\nTu vois et tu entends à travers lui comme si tu étais à sa place.\nUne créature qui voit l’invisible le perçoit comme un orbe lumineux, de la taille d’un poing.",
        ],
        [
            'required_level' => 15,
            'note' => 'Portée 15 km',
            'po' => '15 km',
            'effect' => "Tu crées un organe sensoriel invisible à portée, pendant dix minutes. Il doit être dans un endroit que tu connais (déjà vu ou visité) ou dans un endroit évident (derrière une porte, un angle de mur, dans un bosquet). On ne peut ni l’attaquer ni interagir avec.\nTu vois et tu entends à travers lui comme si tu étais à sa place.\nUne créature qui voit l’invisible le perçoit comme un orbe lumineux, de la taille d’un poing.",
        ],
    ],
    'Fusion dans la pierre' => [
        [
            'required_level' => 12,
            'note' => 'Tu sors où tu veux',
            'effect' => "Tu entres dans un bloc ou une paroi de pierre assez grand pour toi et ton équipement, pendant 8 heures. Tu utilises ton déplacement pour y entrer par un point que tu touches. Rien de visible ni de détectable par des sens non magiques ne trahit ta présence.\nDedans, tu ne vois pas l’extérieur et tu as un désavantage aux tests de Perception pour entendre dehors. Tu sens le temps passer et tu peux lancer des sorts et des aptitudes sur toi. Tu peux utiliser ton déplacement pour ressortir par n’importe quel point de la surface de la pierre, ce qui met fin à l’effet. Sinon, tu ne peux pas bouger.\nDes dégâts mineurs à la pierre ne te blessent pas. Si elle est en partie détruite ou change de forme au point que tu n’y tiens plus, elle t’expulse et tu subis 6d6 dégâts neutre. Si elle est détruite ou transmutée, tu subis 50 dégâts neutre. Expulsé, tu te retrouves à terre dans l’emplacement libre le plus proche de ton point de sortie.",
        ],
    ],
    'Cercle magique' => [
        [
            'required_level' => 12,
            'note' => '4 heures',
            'duration' => '4 heures',
            'effect' => "Tu crées un cylindre d’énergie de 3 m de rayon et 6 m de haut, centré sur un point au sol que tu vois à portée, pendant 4 heures. Des runes luisent là où il touche le sol ou une surface.\nChoisis une classe du Monde des Douze (Iop, Féca, Osamodas…). Une créature de cette classe :\n- ne peut pas entrer de son plein gré dans le cylindre par des moyens non magiques. Pour s’y téléporter ou y entrer par magie, elle doit d’abord réussir un jet de sauvegarde de Chance (DD 10 + ta Chance) ;\n- a un désavantage aux attaques contre les créatures dans le cylindre.\nLes créatures dans le cylindre ne peuvent pas subir d’états négatifs.\nTu peux inverser le cercle : il empêche alors les créatures de la classe choisie d’en sortir et protège celles qui sont dehors.",
        ],
        [
            'required_level' => 15,
            'note' => '8 heures',
            'duration' => '8 heures',
            'effect' => "Tu crées un cylindre d’énergie de 3 m de rayon et 6 m de haut, centré sur un point au sol que tu vois à portée, pendant 8 heures. Des runes luisent là où il touche le sol ou une surface.\nChoisis une classe du Monde des Douze (Iop, Féca, Osamodas…). Une créature de cette classe :\n- ne peut pas entrer de son plein gré dans le cylindre par des moyens non magiques. Pour s’y téléporter ou y entrer par magie, elle doit d’abord réussir un jet de sauvegarde de Chance (DD 10 + ta Chance) ;\n- a un désavantage aux attaques contre les créatures dans le cylindre.\nLes créatures dans le cylindre ne peuvent pas subir d’états négatifs.\nTu peux inverser le cercle : il empêche alors les créatures de la classe choisie d’en sortir et protège celles qui sont dehors.",
        ],
        [
            'required_level' => 20,
            'note' => '24 heures',
            'duration' => '24 heures',
            'effect' => "Tu crées un cylindre d’énergie de 3 m de rayon et 6 m de haut, centré sur un point au sol que tu vois à portée, pendant 24 heures. Des runes luisent là où il touche le sol ou une surface.\nChoisis une classe du Monde des Douze (Iop, Féca, Osamodas…). Une créature de cette classe :\n- ne peut pas entrer de son plein gré dans le cylindre par des moyens non magiques. Pour s’y téléporter ou y entrer par magie, elle doit d’abord réussir un jet de sauvegarde de Chance (DD 10 + ta Chance) ;\n- a un désavantage aux attaques contre les créatures dans le cylindre.\nLes créatures dans le cylindre ne peuvent pas subir d’états négatifs.\nTu peux inverser le cercle : il empêche alors les créatures de la classe choisie d’en sortir et protège celles qui sont dehors.",
        ],
    ],
    "Aura magique de l'arcaniste" => [
        [
            'required_level' => 9,
            'note' => 'Masque',
            'effect' => "Tu touches une créature consentante ou un objet que personne d’autre ne porte. Pendant 24 heures, une illusion fausse ce que la divination révèle sur elle. Si tu relances l’effet sur la même cible chaque jour pendant 30 jours, avec le même choix, l’illusion reste jusqu’à ce qu’on la dissipe.\nChoisis un ou les deux effets :\n- Aura factice : tu changes l’aura de Wakfu de la cible face aux détections (comme Détection de la magie). Un objet magique paraît ordinaire, un objet ordinaire paraît magique, ou l’aura semble d’un élément de ton choix. Sur un objet, tu peux faire sentir ce faux Wakfu à quiconque le manipule.\n- Masque : face à la divination, la cible paraît d’une autre classe ou d’un autre type de créature, au choix.",
        ],
        [
            'required_level' => 15,
            'note' => 'Permanente en 10 jours',
            'effect' => "Tu touches une créature consentante ou un objet que personne d’autre ne porte. Pendant 24 heures, une illusion fausse ce que la divination révèle sur elle. Si tu relances l’effet sur la même cible chaque jour pendant 10 jours, avec le même choix, l’illusion reste jusqu’à ce qu’on la dissipe.\nChoisis un ou les deux effets :\n- Aura factice : tu changes l’aura de Wakfu de la cible face aux détections (comme Détection de la magie). Un objet magique paraît ordinaire, un objet ordinaire paraît magique, ou l’aura semble d’un élément de ton choix. Sur un objet, tu peux faire sentir ce faux Wakfu à quiconque le manipule.\n- Masque : face à la divination, la cible paraît d’une autre classe ou d’un autre type de créature, au choix.",
        ],
    ],
    'Trouver une monture' => [
        [
            'required_level' => 9,
            'note' => 'Sens partagés, 15 km',
            'effect' => "Tu invoques un esprit qui prend la forme d’une monture intelligente, puissante et loyale, et tu crées un lien durable avec lui. Elle apparaît dans un emplacement libre à portée, sous la forme de ton choix : dragodinde, volkorne, muldos, ou une autre monture que le MJ accepte. Elle a le profil de cette forme. Si son Intelligence est de 0 ou moins, elle passe à 1 et elle comprend une langue que tu parles. Elle ne peut pas être de niveau supérieur au tien.\nTu la montes en combat ou hors combat, et vous vous battez comme une seule entité. Quand tu la montes, un sort qui ne vise que toi peut aussi l’affecter, si tu veux.\nÀ 0 point de vie, elle disparaît sans laisser de corps. Tu peux la renvoyer quand tu veux. Si tu relances la capacité, c’est la même monture qui revient, avec tous ses points de vie.\nVous communiquez par télépathie jusqu’à 15 km. Pour 1 PA, tu vois et entends par ses sens jusqu’au début de ton prochain tour.\nUne seule monture liée à la fois. Tu peux rompre le lien quand tu veux : elle disparaît.",
        ],
        [
            'required_level' => 15,
            'note' => 'Monture volante',
            'effect' => "Tu invoques un esprit qui prend la forme d’une monture intelligente, puissante et loyale, et tu crées un lien durable avec lui. Elle apparaît dans un emplacement libre à portée, sous la forme de ton choix : dragodinde, volkorne, muldos, ou une autre monture que le MJ accepte, y compris une monture volante. Elle a le profil de cette forme. Si son Intelligence est de 0 ou moins, elle passe à 1 et elle comprend une langue que tu parles. Elle ne peut pas être de niveau supérieur au tien.\nTu la montes en combat ou hors combat, et vous vous battez comme une seule entité. Quand tu la montes, un sort qui ne vise que toi peut aussi l’affecter, si tu veux.\nÀ 0 point de vie, elle disparaît sans laisser de corps. Tu peux la renvoyer quand tu veux. Si tu relances la capacité, c’est la même monture qui revient, avec tous ses points de vie.\nVous communiquez par télépathie jusqu’à 15 km. Pour 1 PA, tu vois et entends par ses sens jusqu’au début de ton prochain tour.\nUne seule monture liée à la fois. Tu peux rompre le lien quand tu veux : elle disparaît.",
        ],
    ],
    'Communication avec les morts' => [
        [
            'required_level' => 9,
            'note' => 'Dix questions',
            'effect' => "Tu donnes un semblant de vie et d’esprit à un cadavre à portée. Pendant dix minutes, il répond à tes questions. Il lui faut encore une bouche. Ça échoue si ce cadavre a déjà subi cet effet dans les 10 jours précédents.\nTu poses jusqu’à dix questions. Il ne sait que ce qu’il savait de son vivant, et ne parle que les langues qu’il connaissait. Ses réponses sont souvent brèves, cryptiques ou répétitives. S’il te voit comme un ennemi, il n’est pas tenu d’être sincère.\nSon âme ne revient pas, seulement l’esprit qui l’animait : il n’apprend rien de neuf, ignore ce qui s’est passé après sa mort et ne devine pas l’avenir.",
        ],
        [
            'required_level' => 15,
            'note' => 'Il ne peut plus mentir',
            'effect' => "Tu donnes un semblant de vie et d’esprit à un cadavre à portée. Pendant dix minutes, il répond à tes questions. Il lui faut encore une bouche. Ça échoue si ce cadavre a déjà subi cet effet dans les 10 jours précédents.\nTu poses jusqu’à dix questions. Il ne sait que ce qu’il savait de son vivant, et ne parle que les langues qu’il connaissait. Ses réponses sont souvent brèves, cryptiques ou répétitives. Même s’il te voit comme un ennemi, il ne peut pas mentir : il peut seulement se taire.\nSon âme ne revient pas, seulement l’esprit qui l’animait : il n’apprend rien de neuf, ignore ce qui s’est passé après sa mort et ne devine pas l’avenir.",
        ],
    ],
];
