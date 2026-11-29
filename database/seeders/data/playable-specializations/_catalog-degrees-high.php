<?php

declare(strict_types=1);

/**
 * Paliers des capacités du catalogue proposées par les spécialisations (niveaux 6 à 20).
 * Lu par SpecializationSeeder::seedCatalogDegrees().
 *
 * @return array<string, list<array<string, mixed>>>
 */
return [
    // NIVEAU 6
    'Envoi de message' => [
        [
            'required_level' => 12,
            'note' => '50 mots',
            'effect' => 'Tu envoies un message d’environ cinquante mots à une créature que tu as déjà rencontrée, où qu’elle soit dans le même monde. Elle peut répondre de la même façon immédiatement. Si elle est sur un autre plan, le message a une chance d’échouer.',
        ],
        [
            'required_level' => 20,
            'note' => '3 destinataires, autres plans',
            'effect' => 'Tu envoies un message d’environ cinquante mots à jusqu’à trois créatures que tu as déjà rencontrées, où qu’elles soient. Chacune peut répondre de la même façon immédiatement. Le message passe aussi vers un autre plan, sans risque d’échec.',
        ],
    ],
    'Marche sur l\'eau' => [
        [
            'required_level' => 12,
            'note' => '4 heures',
            'duration' => '4 heures',
            'effect' => 'Jusqu’à un nombre de créatures égal à ta Chance + ton bonus de maîtrise marchent sur une surface liquide comme sur un sol ferme, pendant quatre heures. La lave brûle encore.',
        ],
        [
            'required_level' => 20,
            'note' => '8 heures, portée 18 m',
            'po' => '18 m',
            'duration' => '8 heures',
            'effect' => 'Jusqu’à un nombre de créatures égal à ta Chance + ton bonus de maîtrise, à 18 m, marchent sur une surface liquide comme sur un sol ferme, pendant huit heures. Boue et neige profonde comptent aussi. La lave brûle encore.',
        ],
    ],
    'Petite hutte' => [
        [
            'required_level' => 12,
            'note' => 'Rayon 4,5 m, 12 créatures',
            'effect' => 'Un dôme de 4,5 m de rayon apparaît autour de toi. Jusqu’à douze créatures de taille M avec toi. L’air y est sec. Les créatures du dehors n’entrent pas. Tu quittes le dôme : il disparaît.',
        ],
        [
            'required_level' => 20,
            'note' => '24 heures, opaque',
            'duration' => '24 heures',
            'effect' => 'Un dôme de 4,5 m de rayon apparaît autour de toi, pour vingt-quatre heures. Jusqu’à douze créatures de taille M avec toi. L’air y est sec. Les créatures du dehors n’entrent pas et ne voient pas l’intérieur. Tu peux sortir sans le faire disparaître tant que tu restes à moins de 30 m.',
        ],
    ],
    'Vol' => [
        [
            'required_level' => 9,
            'note' => '2 cibles',
            'effect' => 'Tu touches jusqu’à deux créatures consentantes. Chacune gagne une vitesse de vol de 18 m (12 cases en combat) pendant dix minutes. Si l’effet s’arrête en l’air, elle tombe. Pas d’attaque magique : c’est un déplacement.',
        ],
        [
            'required_level' => 15,
            'note' => '3 cibles, 1 heure',
            'duration' => '1 heure',
            'effect' => 'Tu touches jusqu’à trois créatures consentantes. Chacune gagne une vitesse de vol de 18 m (12 cases en combat) pendant une heure. Si l’effet s’arrête en l’air, elle tombe. Pas d’attaque magique : c’est un déplacement.',
        ],
        [
            'required_level' => 20,
            'note' => '4 cibles',
            'duration' => '1 heure',
            'effect' => 'Tu touches jusqu’à quatre créatures consentantes. Chacune gagne une vitesse de vol de 18 m (12 cases en combat) pendant une heure. Si l’effet s’arrête en l’air, elle tombe. Pas d’attaque magique : c’est un déplacement.',
        ],
    ],
    'Respiration aquatique' => [
        [
            'required_level' => 12,
            'note' => 'Nage',
            'effect' => 'Jusqu’à un nombre de créatures égal à ta Vitalité + ton bonus de maîtrise, à portée, respirent sous l’eau tout en gardant leur respiration normale. Elles gagnent aussi une vitesse de nage égale à leur vitesse de marche.',
        ],
        [
            'required_level' => 20,
            'note' => 'Portée 18 m, vision sous l’eau',
            'po' => '18 m',
            'effect' => 'Jusqu’à un nombre de créatures égal à ta Vitalité + ton bonus de maîtrise, à 18 m, respirent sous l’eau tout en gardant leur respiration normale. Elles gagnent une vitesse de nage égale à leur vitesse de marche, voient normalement sous l’eau sur 18 m et ne souffrent pas de la pression des grands fonds.',
        ],
    ],
    'Image majeure' => [
        [
            'required_level' => 12,
            'note' => 'Cube de 9 m',
            'effect' => 'Tu crées l’image d’un objet, d’une créature ou d’un phénomène dans un cube de 9 m. Sons, odeurs et température suivent. Ça ne blesse pas. Tu peux la déplacer tant que tu te concentres.',
        ],
        [
            'required_level' => 20,
            'note' => 'Sans concentration, jusqu’à dissipation',
            'duration' => 'jusqu\'à dissipation',
            'effect' => 'Tu crées l’image d’un objet, d’une créature ou d’un phénomène dans un cube de 9 m. Sons, odeurs et température suivent. Ça ne blesse pas. L’image tient jusqu’à ce qu’on la dissipe, sans concentration. Tu peux la déplacer tant que tu te concentres.',
        ],
    ],
    'Communication avec les plantes' => [
        [
            'required_level' => 12,
            'note' => 'Rayon 18 m',
            'effect' => 'Pendant dix minutes tu parles aux plantes dans un rayon de 18 m. Elles décrivent ce qu’elles ont « vu » à leur mesure (passage, feu, coupe). Une petite faveur : ouvrir un sentier, signaler un danger. Elles ne se battent pas pour toi.',
        ],
        [
            'required_level' => 15,
            'note' => '1 heure',
            'duration' => '1 heure',
            'effect' => 'Pendant une heure tu parles aux plantes dans un rayon de 18 m. Elles décrivent ce qu’elles ont « vu » à leur mesure (passage, feu, coupe). Jusqu’à deux petites faveurs : ouvrir un sentier, signaler un danger, cacher une entrée. Elles ne se battent pas pour toi.',
        ],
    ],
    // NIVEAU 8
    'Façonnage de la pierre' => [
        [
            'required_level' => 12,
            'note' => 'Section de 3 m',
            'effect' => 'Tu touches un objet de pierre de taille G ou moins, ou une section de pierre d’au plus 3 m dans chaque dimension, et tu lui donnes la forme que tu veux : arme, idole, coffre, passage dans un mur d’au plus 3 m d’épaisseur. Tu peux sceller une porte de pierre ou son chambranle. Au plus deux charnières et un loquet : pas de mécanisme plus complexe.',
        ],
        [
            'required_level' => 20,
            'note' => 'Section de 6 m, portée 9 m',
            'po' => '0-6 (9m)',
            'effect' => 'Tu vises un objet de pierre ou une section de pierre d’au plus 6 m dans chaque dimension, à 9 m. Tu lui donnes la forme que tu veux : arme, idole, coffre, escalier, passage dans un mur d’au plus 6 m d’épaisseur. Tu peux sceller une porte de pierre ou son chambranle. Au plus deux charnières et un loquet : pas de mécanisme plus complexe.',
        ],
    ],
    'Panacée' => [
        [
            'required_level' => 12,
            'note' => 'Zone 6 m',
            'po' => '0-4 (6m)',
            'effect' => 'Tu libères une vague d’énergie purificatrice dans un rayon de 6 m (4 cases). Chez tes allié·e·s dans la zone, elle met fin aux maladies, aux poisons et aux états suivants : assourdi, aveuglé, charmé, empoisonné, étourdi, neutralisé, pétrifié, terrorisé. Elle annule aussi les effets de sommeil.',
        ],
        [
            'required_level' => 20,
            'note' => 'Zone 9 m, épuisement',
            'po' => '0-6 (9m)',
            'effect' => 'Tu libères une vague d’énergie purificatrice dans un rayon de 9 m (6 cases). Chez tes allié·e·s dans la zone, elle met fin aux maladies, aux poisons et aux états suivants : assourdi, aveuglé, charmé, empoisonné, étourdi, neutralisé, pétrifié, terrorisé. Elle annule aussi les effets de sommeil et réduit l’épuisement d’un cran.',
        ],
    ],
    'Coffre secret' => [
        [
            'required_level' => 12,
            'note' => 'Volume doublé',
            'effect' => 'Il te faut deux coffres : un grand coffre et sa petite réplique. Tu touches les deux et tu caches le grand coffre et son contenu sur le plan éthéré. Il contient au plus 650 dm³ (120 × 90 × 60 cm) de matière non vivante. Tant qu’il y est, 1 PA en touchant la réplique le fait apparaître au sol à 1,5 m de toi ; 1 PA en touchant les deux le renvoie. Au bout de 60 jours, 5 % de chances cumulatives par jour que l’effet prenne fin. Il prend fin aussi si tu relances l’aptitude, si la réplique est détruite ou si tu le décides. Si le coffre est encore sur le plan éthéré à ce moment, il est perdu.',
        ],
        [
            'required_level' => 20,
            'note' => 'Stable 1 an',
            'effect' => 'Il te faut deux coffres : un grand coffre et sa petite réplique. Tu touches les deux et tu caches le grand coffre et son contenu sur le plan éthéré. Il contient au plus 650 dm³ (120 × 90 × 60 cm) de matière non vivante. Tant qu’il y est, 1 PA en touchant la réplique le fait apparaître au sol à 1,5 m de toi ; 1 PA en touchant les deux le renvoie. Au bout d’un an, 5 % de chances cumulatives par jour que l’effet prenne fin. Il prend fin aussi si tu relances l’aptitude, si la réplique est détruite ou si tu le décides. Si le coffre est encore sur le plan éthéré à ce moment, il est perdu.',
        ],
    ],
    'Modifier son apparence' => [
        [
            'required_level' => 12,
            'note' => '2 options à la fois',
            'effect' => 'Tu prends une autre forme pendant une heure. Choisis deux options parmi les suivantes ; tu peux en échanger une contre une autre pendant la durée. Adaptation aquatique : branchies et palmures, tu respires sous l’eau et tu nages à ta vitesse de marche. Corps de grimpeur : griffes et ventouses, tu grimpes à ta vitesse de marche, même au plafond. Changer d’apparence : taille, poids, traits, voix, cheveux, peau. Même catégorie de taille, même silhouette générale, caractéristiques inchangées. 2 PA pour changer à nouveau d’apparence.',
        ],
        [
            'required_level' => 20,
            'note' => '8 heures',
            'duration' => '8h',
            'effect' => 'Tu prends une autre forme pendant huit heures. Choisis deux options parmi les suivantes ; tu peux en échanger une contre une autre pendant la durée. Adaptation aquatique : branchies et palmures, tu respires sous l’eau et tu nages à ta vitesse de marche. Corps de grimpeur : griffes et ventouses, tu grimpes à ta vitesse de marche, même au plafond. Changer d’apparence : taille, poids, traits, voix, cheveux, peau. Même catégorie de taille, même silhouette générale, caractéristiques inchangées. 2 PA pour changer à nouveau d’apparence.',
        ],
    ],
    'Protection contre la mort' => [
        [
            'required_level' => 12,
            'note' => '2 cibles',
            'effect' => 'Tu touches jusqu’à deux créatures. Pendant huit heures, la première fois qu’une cible devrait tomber à 0 PV suite à des dégâts, elle tombe à 1 PV et l’effet se termine pour elle. Si un effet devrait la tuer sur le coup sans dégâts, il est annulé et l’effet se termine pour elle.',
        ],
        [
            'required_level' => 20,
            'note' => '3 cibles, 24 heures',
            'duration' => '24h',
            'effect' => 'Tu touches jusqu’à trois créatures. Pendant vingt-quatre heures, la première fois qu’une cible devrait tomber à 0 PV suite à des dégâts, elle tombe à 1 PV et l’effet se termine pour elle. Si un effet devrait la tuer sur le coup sans dégâts, il est annulé et l’effet se termine pour elle.',
        ],
    ],
    'Terrain hallucinatoire' => [
        [
            'required_level' => 12,
            'note' => 'Cube de 90 m',
            'effect' => 'Tu maquilles le terrain naturel dans un cube de 90 m d’arête à portée. Il prend l’apparence, les bruits et les odeurs d’un autre terrain naturel : un champ devient un marais, un précipice une pente douce. Les constructions, l’équipement et les créatures ne changent pas. Au toucher, rien ne change. Une créature qui examine la zone fait un test d’Intelligence (Investigation) DD 15 ; si elle réussit, elle voit l’illusion comme une image floue sur le vrai terrain.',
        ],
        [
            'required_level' => 20,
            'note' => 'Constructions, 10 jours',
            'duration' => '10 jours',
            'effect' => 'Tu maquilles le terrain dans un cube de 90 m d’arête à portée, pendant dix jours. Il prend l’apparence, les bruits et les odeurs d’un autre terrain : un champ devient un marais, un précipice une pente douce. Tu peux aussi changer l’aspect des constructions (un fort devient une colline, une route un mur). L’équipement et les créatures ne changent pas. Au toucher, rien ne change. Une créature qui examine la zone fait un test d’Intelligence (Investigation) DD 18 ; si elle réussit, elle voit l’illusion comme une image floue sur le vrai terrain.',
        ],
    ],
    'Apparence trompeuse' => [
        [
            'required_level' => 12,
            'note' => 'Portée 18 m',
            'po' => '0-12 (18m)',
            'effect' => 'Tu changes l’apparence d’autant de créatures que tu veux, à 18 m et dans ton champ de vision, pendant huit heures. Corps, vêtements et équipement : jusqu’à 30 cm de plus ou de moins, corpulence au choix, même conformation. Une cible non consentante fait un jet de sauvegarde de Chance DD 15 pour l’ignorer. Au toucher, l’illusion ne tient pas. Une créature qui examine une cible fait un test d’Intelligence (Investigation) DD 15 pour voir le déguisement.',
        ],
        [
            'required_level' => 20,
            'note' => '24 heures, DD 18',
            'po' => '0-12 (18m)',
            'duration' => '24h',
            'effect' => 'Tu changes l’apparence d’autant de créatures que tu veux, à 18 m et dans ton champ de vision, pendant vingt-quatre heures. Corps, vêtements et équipement : jusqu’à 30 cm de plus ou de moins, corpulence au choix, même conformation. Une cible non consentante fait un jet de sauvegarde de Chance DD 18 pour l’ignorer. Au toucher, l’illusion ne tient pas. Une créature qui examine une cible fait un test d’Intelligence (Investigation) DD 18 pour voir le déguisement.',
        ],
    ],
    // NIVEAU 9
    'Fabrication' => [
        [
            'required_level' => 12,
            'note' => 'Objet de 4,5 m',
            'effect' => 'Tu transformes de la matière brute que tu vois (bois, pierre, métal, tissu…) en un objet fini de même matière, d’au plus 4,5 m dans chaque dimension. Tu as besoin de la matière en quantité suffisante. Pas d’objet magique, pas de mécanisme complexe inconnu.',
        ],
        [
            'required_level' => 20,
            'note' => 'Objet de 6 m, 1 minute',
            'casting_time' => '1 minute',
            'effect' => 'En une minute, tu transformes de la matière brute que tu vois (bois, pierre, métal, tissu…) en un objet fini de même matière, d’au plus 6 m dans chaque dimension. Tu as besoin de la matière en quantité suffisante. Pas d’objet magique, pas de mécanisme complexe inconnu.',
        ],
    ],
    'Œil magique' => [
        [
            'required_level' => 12,
            'note' => 'Vision dans le noir 18 m',
            'effect' => 'Tu crées un œil invisible qui vole à 18 m par round (12 cases en combat). Tu vois par lui, avec vision dans le noir sur 18 m. Il passe par un trou de 2 cm. Tant que tu te concentres, tu le diriges ; tu es aveugle et sourd pour ton corps pendant ce temps.',
        ],
        [
            'required_level' => 20,
            'note' => '2 yeux',
            'effect' => 'Tu crées deux yeux invisibles qui volent à 18 m par round (12 cases en combat). Tu vois par l’un ou l’autre, avec vision dans le noir sur 18 m ; changer d’œil ne coûte rien. Ils passent par un trou de 2 cm. Tant que tu te concentres, tu les diriges ; tu es aveugle et sourd pour ton corps pendant ce temps.',
        ],
    ],
    'Scrutation' => [
        [
            'required_level' => 12,
            'note' => '1 heure',
            'duration' => '1 heure',
            'effect' => 'Tu vois et entends une créature que tu nommes, sur le même monde. Elle fait un jet de sauvegarde de Sagesse DD 15 ; ton degré de connaissance et un lien physique (cheveu, objet) aident. Tu observes une heure.',
        ],
        [
            'required_level' => 20,
            'note' => 'Créature ou lieu, DD 18',
            'duration' => '1 heure',
            'effect' => 'Tu vois et entends une créature que tu nommes, ou un lieu que tu as déjà vu, sur le même monde. Une créature fait un jet de sauvegarde de Sagesse DD 18 ; ton degré de connaissance et un lien physique (cheveu, objet) aident. Un lieu ne résiste pas. Tu observes une heure.',
        ],
    ],
    'Divination' => [
        [
            'required_level' => 15,
            'note' => '2 questions',
            'effect' => 'Avec une offrande d’au moins 100 kamas (consommée), tu poses deux questions sur des événements des sept prochains jours. Le MJ répond à chacune en une courte phrase ou un présage. Une seule Divination par jour.',
        ],
        [
            'required_level' => 20,
            'note' => '30 jours',
            'effect' => 'Avec une offrande d’au moins 100 kamas (consommée), tu poses deux questions sur des événements des trente prochains jours. Le MJ répond à chacune en une courte phrase ou un présage. Une seule Divination par jour.',
        ],
    ],
    'Métamorphose' => [
        [
            'required_level' => 15,
            'note' => '2 cibles, DD 18',
            'effect' => 'Tu transformes jusqu’à deux créatures, consentantes ou qui ratent un jet de sauvegarde de Vitalité DD 18, en une autre forme de même taille approximative, sans pouvoirs magiques nouveaux. Leurs PV suivent la nouvelle forme ; à 0 PV ou à la fin, elles reprennent leur forme.',
        ],
        [
            'required_level' => 20,
            'note' => '3 cibles',
            'effect' => 'Tu transformes jusqu’à trois créatures, consentantes ou qui ratent un jet de sauvegarde de Vitalité DD 18, en une autre forme de même taille approximative, sans pouvoirs magiques nouveaux. Leurs PV suivent la nouvelle forme ; à 0 PV ou à la fin, elles reprennent leur forme.',
        ],
    ],
    'Localiser une créature' => [
        [
            'required_level' => 12,
            'note' => 'Portée 1,5 km',
            'po' => '1,5 km',
            'effect' => 'Tu nommes une créature que tu as déjà vue de près, ou un type. Pendant une heure tu sens sa direction dans 1,5 km. Une métamorphose en cours te la fait perdre.',
        ],
        [
            'required_level' => 20,
            'note' => 'Portée 7,5 km, 8 heures',
            'po' => '7,5 km',
            'duration' => '8 heures',
            'effect' => 'Tu nommes une créature que tu as déjà vue de près, ou un type. Pendant huit heures tu sens sa direction et sa distance approximative dans 7,5 km. Une métamorphose en cours te la fait perdre.',
        ],
    ],
    'Liberté de mouvement' => [
        [
            'required_level' => 12,
            'note' => '2 cibles',
            'effect' => 'Jusqu’à deux créatures touchées ignorent les terrains difficiles et ne sont pas ralenties par la magie. Chacune peut dépenser 1,5 m de mouvement pour sortir d’une entrave non magique (grappin, filet, paralysie non magique). Sous l’eau, elles n’ont pas de malus de combat liés au milieu.',
        ],
        [
            'required_level' => 20,
            'note' => '4 cibles, 8 heures',
            'duration' => '8 heures',
            'effect' => 'Jusqu’à quatre créatures touchées ignorent les terrains difficiles et ne sont pas ralenties par la magie, pendant huit heures. Chacune peut dépenser 1,5 m de mouvement pour sortir d’une entrave non magique (grappin, filet, paralysie non magique). Sous l’eau, elles n’ont pas de malus de combat liés au milieu.',
        ],
    ],
    'Banissement' => [
        [
            'required_level' => 12,
            'note' => '2 cibles',
            'effect' => 'Jusqu’à deux créatures à portée font chacune un jet de sauvegarde de Charisme (Chance) DD 15. En cas d’échec, elle disparaît dans un demi-plan inoffensif pendant une minute, ou jusqu’à ce que tu rompes la concentration. Elle revient à l’endroit où elle était, ou au plus près. Pas de dégâts.',
        ],
        [
            'required_level' => 15,
            'note' => '3 cibles, DD 18',
            'effect' => 'Jusqu’à trois créatures à portée font chacune un jet de sauvegarde de Charisme (Chance) DD 18. En cas d’échec, elle disparaît dans un demi-plan inoffensif pendant une minute, ou jusqu’à ce que tu rompes la concentration. Elle revient à l’endroit où elle était, ou au plus près. Pas de dégâts.',
        ],
        [
            'required_level' => 20,
            'note' => '4 cibles',
            'effect' => 'Jusqu’à quatre créatures à portée font chacune un jet de sauvegarde de Charisme (Chance) DD 18. En cas d’échec, elle disparaît dans un demi-plan inoffensif pendant une minute, ou jusqu’à ce que tu rompes la concentration. Elle revient à l’endroit où elle était, ou au plus près. Pas de dégâts.',
        ],
    ],
    'Confusion' => [
        [
            'required_level' => 12,
            'note' => 'Rayon 4,5 m',
            'effect' => 'Chaque créature dans une sphère de 4,5 m de rayon (3 cases) centrée à portée fait un jet de sauvegarde de Sagesse DD 15. En cas d’échec, elle est confuse pendant une minute : à son tour, elle hésite, va n’importe où, ou agit au hasard (table du MJ). Elle retente le jet à la fin de chacun de ses tours. Pas de dégâts.',
        ],
        [
            'required_level' => 20,
            'note' => 'Rayon 6 m, DD 18',
            'effect' => 'Chaque créature dans une sphère de 6 m de rayon (4 cases) centrée à portée fait un jet de sauvegarde de Sagesse DD 18. En cas d’échec, elle est confuse pendant une minute : à son tour, elle hésite, va n’importe où, ou agit au hasard (table du MJ). Elle retente le jet à la fin de chacun de ses tours. Pas de dégâts.',
        ],
    ],
    'Cercle de téléportation' => [
        [
            'required_level' => 15,
            'note' => '2 rounds, 2×/jour',
            'duration' => '2 rounds',
            'time_before_use_again' => '2×/jour',
            'effect' => 'Tu traces un cercle de 3 m de diamètre. Pendant deux rounds, toute créature qui y entre est téléportée vers un autre cercle de téléportation permanent que tu as déjà vu, sur le même monde. Tu dois en connaître la séquence de runes. 2×/jour.',
        ],
        [
            'required_level' => 20,
            'note' => 'Cercle permanent',
            'duration' => '2 rounds',
            'time_before_use_again' => '2×/jour',
            'effect' => 'Tu traces un cercle de 3 m de diamètre. Pendant deux rounds, toute créature qui y entre est téléportée vers un autre cercle de téléportation permanent que tu as déjà vu, sur le même monde. Tu dois en connaître la séquence de runes. 2×/jour. Si tu traces le cercle au même endroit chaque jour pendant un an, il devient permanent et reçoit sa propre séquence de runes.',
        ],
    ],
    // NIVEAU 10
    'Restauration supérieure' => [
        [
            'required_level' => 12,
            'note' => 'Incantation 1 heure',
            'casting_time' => '1h',
            'effect' => 'En une heure d’incantation, tu touches une créature et tu la débarrasses d’un effet débilitant. Tu réduis son épuisement d’un cran et tu mets fin à tous ses effets négatifs.',
        ],
        [
            'required_level' => 20,
            'note' => '2 cibles, 10 minutes, 2 crans',
            'casting_time' => '10m',
            'effect' => 'En dix minutes d’incantation, tu touches jusqu’à deux créatures. Pour chacune, tu réduis l’épuisement de deux crans et tu mets fin à tous ses effets négatifs.',
        ],
    ],
    'Lien télépathique' => [
        [
            'required_level' => 12,
            'note' => '+4 h par PA',
            'effect' => 'Tu crées un lien télépathique entre au plus huit créatures consentantes à portée, pour une heure. Elles se parlent par la pensée, avec ou sans langue commune, quelle que soit la distance, mais pas d’un plan à l’autre. Chaque PA en plus prolonge le lien de 4 heures (le rituel n’économise que les PA de base).',
        ],
        [
            'required_level' => 15,
            'note' => '+12 h par PA, sensations',
            'effect' => 'Tu crées un lien télépathique entre au plus huit créatures consentantes à portée, pour une heure. Elles se parlent par la pensée, avec ou sans langue commune, quelle que soit la distance, mais pas d’un plan à l’autre. Elles se transmettent aussi images, sons et autres sensations. Chaque PA en plus prolonge le lien de 12 heures (le rituel n’économise que les PA de base).',
        ],
        [
            'required_level' => 20,
            'note' => 'Durée illimitée pour +6 PA',
            'effect' => 'Tu crées un lien télépathique entre au plus huit créatures consentantes à portée, pour une heure. Elles se parlent par la pensée, avec ou sans langue commune, quelle que soit la distance, mais pas d’un plan à l’autre. Elles se transmettent aussi images, sons et autres sensations. Chaque PA en plus prolonge le lien de 12 heures. Pour 6 PA en plus, le lien dure tant que tu restes sur le même plan (le rituel n’économise que les PA de base).',
        ],
    ],
    'Rêve' => [
        [
            'required_level' => 15,
            'note' => 'DD 18, cauchemar',
            'effect' => 'Tu vises une créature que tu connais et qui dort parfois. Tu entres en transe (ou une créature consentante le fait à ta place) et sers de messager : tu sens ce qui t’entoure, mais tu ne bouges pas et tu n’agis pas. Si la cible dort, le messager apparaît dans son rêve, lui parle et modèle le décor jusqu’à la fin de l’effet. Elle s’en souvient au réveil. Si elle est éveillée, le messager attend qu’elle s’endorme ou sort de transe. Tu peux donner au messager un aspect terrifiant : message de dix mots au plus, jet de sauvegarde de Sagesse DD 18. En cas d’échec, cauchemar : la nuit ne compte pas comme un repos long, et la cible se réveille effrayée par toi jusqu’à la fin de la journée. Avec un morceau de la cible (cheveux, ongles), elle a désavantage.',
        ],
        [
            'required_level' => 20,
            'note' => '2 cibles',
            'effect' => 'Tu vises jusqu’à deux créatures que tu connais et qui dorment parfois. Tu entres en transe (ou une créature consentante le fait à ta place) et sers de messager dans les deux rêves : tu sens ce qui t’entoure, mais tu ne bouges pas et tu n’agis pas. Si une cible dort, le messager apparaît dans son rêve, lui parle et modèle le décor jusqu’à la fin de l’effet. Elle s’en souvient au réveil. Si elle est éveillée, le messager attend qu’elle s’endorme. Tu peux donner au messager un aspect terrifiant : message de dix mots au plus, jet de sauvegarde de Sagesse DD 18. En cas d’échec, cauchemar : la nuit ne compte pas comme un repos long, et la cible se réveille effrayée par toi jusqu’à la fin de la journée. Avec un morceau de la cible (cheveux, ongles), elle a désavantage.',
        ],
    ],
    'Dominer un humanoïde' => [
        [
            'required_level' => 12,
            'note' => '10 minutes',
            'duration' => '10m',
            'effect' => 'Un humanoïde à portée et en vue fait un jet de sauvegarde de Sagesse DD 15, avec avantage si toi ou tes allié·e·s le combattez. En cas d’échec, il est charmé pendant dix minutes. Un lien télépathique vous relie tant que vous êtes sur le même plan. Tu lui donnes des ordres simples (« attaque-le », « va là-bas », « rapporte ça ») ; sans nouvel ordre, il se défend. Tu peux aussi prendre le contrôle total : il ne fait que ce que tu choisis. À chaque fois qu’il subit des dégâts, il refait le jet ; s’il réussit, l’effet prend fin.',
        ],
        [
            'required_level' => 15,
            'note' => '1 heure, DD 18',
            'duration' => '1h',
            'effect' => 'Un humanoïde à portée et en vue fait un jet de sauvegarde de Sagesse DD 18, avec avantage si toi ou tes allié·e·s le combattez. En cas d’échec, il est charmé pendant une heure. Un lien télépathique vous relie tant que vous êtes sur le même plan. Tu lui donnes des ordres simples (« attaque-le », « va là-bas », « rapporte ça ») ; sans nouvel ordre, il se défend. Tu peux aussi prendre le contrôle total : il ne fait que ce que tu choisis. À chaque fois qu’il subit des dégâts, il refait le jet ; s’il réussit, l’effet prend fin.',
        ],
        [
            'required_level' => 20,
            'note' => '8 heures',
            'duration' => '8h',
            'effect' => 'Un humanoïde à portée et en vue fait un jet de sauvegarde de Sagesse DD 18, avec avantage si toi ou tes allié·e·s le combattez. En cas d’échec, il est charmé pendant huit heures. Un lien télépathique vous relie tant que vous êtes sur le même plan. Tu lui donnes des ordres simples (« attaque-le », « va là-bas », « rapporte ça ») ; sans nouvel ordre, il se défend. Tu peux aussi prendre le contrôle total : il ne fait que ce que tu choisis. À chaque fois qu’il subit des dégâts, il refait le jet ; s’il réussit, l’effet prend fin.',
        ],
    ],
    'Modification de mémoire' => [
        [
            'required_level' => 12,
            'note' => 'Souvenirs de 7 jours',
            'effect' => 'Une créature en vue fait un jet de sauvegarde de Sagesse DD 15, avec avantage si tu la combats. En cas d’échec, elle est charmée et neutralisée pendant une minute : elle ne perçoit plus rien, mais elle t’entend. Le moindre dégât ou une autre aptitude sur elle met fin à l’effet sans rien changer. Pendant ce temps, tu modifies ses souvenirs d’un événement des 7 derniers jours, qui a duré au plus 10 minutes : l’effacer, le rendre parfaitement clair, en changer les détails ou en inventer un autre. Tu dois lui décrire les changements dans une langue qu’elle comprend, avant la fin de l’effet. Un souvenir absurde est pris pour un mauvais rêve. Lever une malédiction ou Restauration supérieure rend les vrais souvenirs.',
        ],
        [
            'required_level' => 15,
            'note' => 'Souvenirs de 30 jours, DD 18',
            'effect' => 'Une créature en vue fait un jet de sauvegarde de Sagesse DD 18, avec avantage si tu la combats. En cas d’échec, elle est charmée et neutralisée pendant une minute : elle ne perçoit plus rien, mais elle t’entend. Le moindre dégât ou une autre aptitude sur elle met fin à l’effet sans rien changer. Pendant ce temps, tu modifies ses souvenirs d’un événement des 30 derniers jours, qui a duré au plus 10 minutes : l’effacer, le rendre parfaitement clair, en changer les détails ou en inventer un autre. Tu dois lui décrire les changements dans une langue qu’elle comprend, avant la fin de l’effet. Un souvenir absurde est pris pour un mauvais rêve. Lever une malédiction ou Restauration supérieure rend les vrais souvenirs.',
        ],
        [
            'required_level' => 20,
            'note' => 'Tout le passé',
            'effect' => 'Une créature en vue fait un jet de sauvegarde de Sagesse DD 18, avec avantage si tu la combats. En cas d’échec, elle est charmée et neutralisée pendant une minute : elle ne perçoit plus rien, mais elle t’entend. Le moindre dégât ou une autre aptitude sur elle met fin à l’effet sans rien changer. Pendant ce temps, tu modifies ses souvenirs d’un événement de n’importe quelle période de son passé, qui a duré au plus 10 minutes : l’effacer, le rendre parfaitement clair, en changer les détails ou en inventer un autre. Tu dois lui décrire les changements dans une langue qu’elle comprend, avant la fin de l’effet. Un souvenir absurde est pris pour un mauvais rêve. Lever une malédiction ou Restauration supérieure rend les vrais souvenirs.',
        ],
    ],
    'Communion' => [
        [
            'required_level' => 15,
            'note' => '5 questions',
            'effect' => 'Tu contactes ta divinité ou l’un·e de ses représentant·e·s et tu poses jusqu’à cinq questions fermées avant la fin de l’effet. Chaque réponse est oui, non, ou « incertain » si ça dépasse ce que sait la divinité. Si un seul mot risque de tromper, le MJ peut donner une courte phrase. Chaque nouvelle Communion avant un repos long a 25 % de chances cumulatives de rester sans réponse (jet secret du MJ).',
        ],
        [
            'required_level' => 20,
            'note' => '5 questions, 2e sans risque',
            'effect' => 'Tu contactes ta divinité ou l’un·e de ses représentant·e·s et tu poses jusqu’à cinq questions fermées avant la fin de l’effet. Chaque réponse est oui, non, ou « incertain » si ça dépasse ce que sait la divinité. Si un seul mot risque de tromper, le MJ peut donner une courte phrase. La deuxième Communion avant un repos long répond toujours ; à partir de la troisième, 25 % de chances cumulatives de rester sans réponse (jet secret du MJ).',
        ],
    ],
    'Communion avec la nature' => [
        [
            'required_level' => 15,
            'note' => 'Rayon 7,5 km, 2 sujets',
            'effect' => 'Un instant, tu ne fais qu’un avec la nature. En extérieur, tu obtiens des informations sur le terrain dans un rayon de 7,5 km ; sous terre en milieu naturel, 150 m. Ça ne marche pas là où les constructions ont remplacé la nature (ville, donjon artificiel). Choisis deux sujets : terrain et étendues d’eau ; plantes, minéraux, animaux et peuples majoritaires ; constructions. Exemple : où vit une puissante créature, où sont l’eau potable et les villages proches.',
        ],
        [
            'required_level' => 20,
            'note' => 'Rayon 15 km, tous les sujets',
            'effect' => 'Un instant, tu ne fais qu’un avec la nature. En extérieur, tu obtiens des informations sur le terrain dans un rayon de 15 km ; sous terre en milieu naturel, 300 m. Ça ne marche pas là où les constructions ont remplacé la nature (ville, donjon artificiel). Tu apprends tout à la fois : terrain et étendues d’eau ; plantes, minéraux, animaux et peuples majoritaires ; constructions. Exemple : où vit une puissante créature, où sont l’eau potable et les villages proches.',
        ],
    ],
    'Éveil' => [
        [
            'required_level' => 15,
            'note' => 'Incantation 1 heure',
            'casting_time' => '1h',
            'effect' => 'Pendant une heure, tu traces des sentiers de Wakfu dans une pierre précieuse ou semi-précieuse. Puis tu touches un animal ou une plante de taille TG ou moins, sans Intelligence ou avec une Intelligence de -1 ou moins. La cible reçoit une Intelligence égale à la moitié de la tienne (minimum 1) et parle une langue que tu connais. Une plante bouge avec ses branches, racines ou lianes et gagne des sens proches des tiens ; le MJ fixe ses caractéristiques. Elle est charmée par toi pendant 30 jours, ou jusqu’à ce que toi ou un·e allié·e la blessiez. Ensuite, elle décide seule si elle reste amicale, selon la façon dont tu l’as traitée. Une seule entité éveillée à la fois.',
        ],
        [
            'required_level' => 20,
            'note' => '2 entités',
            'casting_time' => '1h',
            'effect' => 'Pendant une heure, tu traces des sentiers de Wakfu dans une pierre précieuse ou semi-précieuse. Puis tu touches un animal ou une plante de taille TG ou moins, sans Intelligence ou avec une Intelligence de -1 ou moins. La cible reçoit une Intelligence égale à la moitié de la tienne (minimum 1) et parle une langue que tu connais. Une plante bouge avec ses branches, racines ou lianes et gagne des sens proches des tiens ; le MJ fixe ses caractéristiques. Elle est charmée par toi pendant 30 jours, ou jusqu’à ce que toi ou un·e allié·e la blessiez. Ensuite, elle décide seule si elle reste amicale, selon la façon dont tu l’as traitée. Deux entités éveillées à la fois au plus.',
        ],
    ],
    'Tromperie' => [
        [
            'required_level' => 15,
            'note' => 'Double à 1 PA',
            'effect' => 'Tu deviens invisible au moment où un double illusoire de toi apparaît à ta place. Le double reste toute la durée de l’effet ; ton invisibilité prend fin dès que tu lances un sort, une aptitude ou que tu attaques. En combat, 1 PA pour déplacer le double jusqu’à deux fois ta vitesse et le faire bouger, parler, agir à ta guise ; hors combat, c’est gratuit. Le double a tes caractéristiques. Tu peux voir et entendre par lui ; pendant ce temps, tu es aveugle et sourd autour de toi.',
        ],
        [
            'required_level' => 20,
            'note' => 'Invisibilité tenace',
            'effect' => 'Tu deviens invisible au moment où un double illusoire de toi apparaît à ta place. Le double reste toute la durée de l’effet ; ton invisibilité prend fin seulement quand tu attaques, pas quand tu lances un sort ou une aptitude. En combat, 1 PA pour déplacer le double jusqu’à deux fois ta vitesse et le faire bouger, parler, agir à ta guise ; hors combat, c’est gratuit. Le double a tes caractéristiques. Tu peux voir et entendre par lui ; pendant ce temps, tu es aveugle et sourd autour de toi.',
        ],
    ],
    // NIVEAU 13
    'Guérison' => [
        [
            'required_level' => 15,
            'note' => 'Incantation 6 s',
            'casting_time' => '6s',
            'effect' => 'Une créature à portée et en vue récupère 5 × ton niveau en PV. L’aptitude met aussi fin à tous ses états (positifs et négatifs) et à toutes ses maladies.',
        ],
        [
            'required_level' => 20,
            'note' => '7 × niveau',
            'casting_time' => '6s',
            'effect' => 'Une créature à portée et en vue récupère 7 × ton niveau en PV. L’aptitude met aussi fin à tous ses états (positifs et négatifs) et à toutes ses maladies.',
        ],
    ],
    'Protections et sceaux' => [
        [
            'required_level' => 15,
            'note' => 'Zone de 450 m²',
            'effect' => 'Tu poses un sceau sur une zone au sol de 450 m² au plus, haute de 6 m, de la forme de ton choix. Tu peux la répartir sur plusieurs étages reliés à pied. Tu choisis qui n’est pas affecté, et tu peux fixer un mot de passe qui protège qui le dit à voix haute. Pendant 24 heures, dans la zone : les couloirs sont noyés de brouillard (visibilité nulle) et, à chaque embranchement, 50 % de chances qu’une autre créature que toi parte à l’opposé ; les escaliers sont remplis de toiles d’araignées, qui repoussent en 10 minutes ; les portes sont scellées par du Wakfu et jusqu’à dix peuvent passer pour un mur. Choisis aussi un effet : lumières dansantes dans quatre couloirs, bouche magique en deux endroits, bourrasque constante dans une pièce, ou suggestion sur une case de 1,5 m. Dissiper un effet n’enlève que celui-là. Relancée chaque jour pendant un an, la protection devient permanente.',
        ],
        [
            'required_level' => 20,
            'note' => 'Zone de 900 m², 2 effets',
            'effect' => 'Tu poses un sceau sur une zone au sol de 900 m² au plus, haute de 9 m, de la forme de ton choix. Tu peux la répartir sur plusieurs étages reliés à pied. Tu choisis qui n’est pas affecté, et tu peux fixer un mot de passe qui protège qui le dit à voix haute. Pendant 24 heures, dans la zone : les couloirs sont noyés de brouillard (visibilité nulle) et, à chaque embranchement, 50 % de chances qu’une autre créature que toi parte à l’opposé ; les escaliers sont remplis de toiles d’araignées, qui repoussent en 10 minutes ; les portes sont scellées par du Wakfu et jusqu’à vingt peuvent passer pour un mur. Choisis aussi deux effets : lumières dansantes dans quatre couloirs, bouche magique en deux endroits, bourrasque constante dans une pièce, ou suggestion sur une case de 1,5 m. Dissiper un effet n’enlève que celui-là. Relancée chaque jour pendant un an, la protection devient permanente.',
        ],
    ],
    'Trouver un chemin' => [
        [
            'required_level' => 15,
            'note' => 'Partagé avec le groupe',
            'effect' => 'Tu nommes un lieu fixe que tu connais, sur le même plan. Pendant 24 heures, tu sais dans quelle direction et à quelle distance il se trouve. À chaque choix d’itinéraire, tu sais lequel est le plus court et le plus direct (pas forcément le plus sûr). Jusqu’à six allié·e·s à 9 m de toi au lancement le savent aussi. Ça échoue pour un autre plan, une destination mobile ou trop vague. Nouvelle destination : tu relances.',
        ],
        [
            'required_level' => 20,
            'note' => '7 jours',
            'duration' => '7 jours',
            'effect' => 'Tu nommes un lieu fixe que tu connais, sur le même plan. Pendant sept jours, tu sais dans quelle direction et à quelle distance il se trouve. À chaque choix d’itinéraire, tu sais lequel est le plus court et le plus direct (pas forcément le plus sûr). Jusqu’à six allié·e·s à 9 m de toi au lancement le savent aussi. Ça échoue pour un autre plan, une destination mobile ou trop vague. Nouvelle destination : tu relances.',
        ],
    ],
    'Vision suprême' => [
        [
            'required_level' => 15,
            'note' => '2 cibles',
            'effect' => 'Jusqu’à deux créatures consentantes que tu touches voient les choses telles qu’elles sont, pendant une heure. Vision parfaite dans un rayon de 36 m (24 cases) : elles repèrent aussi les portes dérobées cachées par le Wakfu.',
        ],
        [
            'required_level' => 20,
            'note' => '3 cibles, illusions et formes',
            'effect' => 'Jusqu’à trois créatures consentantes que tu touches voient les choses telles qu’elles sont, pendant une heure. Vision parfaite dans un rayon de 36 m (24 cases) : elles repèrent les portes dérobées cachées par le Wakfu, voient à travers les illusions et reconnaissent la vraie forme des créatures métamorphosées.',
        ],
    ],
    'Interdiction' => [
        [
            'required_level' => 15,
            'note' => 'Zone de 120 m',
            'effect' => 'Tu poses un sceau contre les déplacements magiques sur une zone de 120 m de côté au sol, haute de 18 m, pendant un jour. Personne ne s’y téléporte ni n’y entre par un portail. Tout voyage planaire vers la zone est bloqué (plan divin, plan éthéré, changement de plan). La zone ne peut pas chevaucher une autre Interdiction. Lancée chaque jour pendant 30 jours au même endroit, elle dure jusqu’à dissipation.',
        ],
        [
            'required_level' => 20,
            'note' => '7 jours',
            'duration' => '7 jours',
            'effect' => 'Tu poses un sceau contre les déplacements magiques sur une zone de 120 m de côté au sol, haute de 18 m, pendant sept jours. Personne ne s’y téléporte ni n’y entre par un portail. Tout voyage planaire vers la zone est bloqué (plan divin, plan éthéré, changement de plan). La zone ne peut pas chevaucher une autre Interdiction. Lancée chaque jour pendant 30 jours au même endroit, elle dure jusqu’à dissipation.',
        ],
    ],
    'Illusion programmée' => [
        [
            'required_level' => 15,
            'note' => 'Cube de 18 m, DD 18',
            'effect' => 'Tu crées une illusion (objet, créature, phénomène) à portée, dans un cube de 18 m d’arête. Elle reste invisible jusqu’à ce qu’une condition que tu fixes se produise : quelque chose de visible ou d’audible dans un rayon de 9 m autour de la zone (une porte qu’on ouvre, un mot de passe…). Elle joue alors le comportement et les sons que tu as programmés, 5 minutes au plus, puis disparaît et se recharge en 10 minutes. Les objets la traversent. Une créature qui l’examine fait un test d’Intelligence (Investigation) DD 18 ; si elle réussit, elle voit à travers et les sons sonnent creux.',
        ],
        [
            'required_level' => 20,
            'note' => 'Déclencheur 18 m, 10 minutes',
            'effect' => 'Tu crées une illusion (objet, créature, phénomène) à portée, dans un cube de 18 m d’arête. Elle reste invisible jusqu’à ce qu’une condition que tu fixes se produise : quelque chose de visible ou d’audible dans un rayon de 18 m autour de la zone (une porte qu’on ouvre, un mot de passe…). Elle joue alors le comportement et les sons que tu as programmés, 10 minutes au plus, puis disparaît et se recharge en 10 minutes. Les objets la traversent. Une créature qui l’examine fait un test d’Intelligence (Investigation) DD 18 ; si elle réussit, elle voit à travers et les sons sonnent creux.',
        ],
    ],
    'Danse irrésistible' => [
        [
            'required_level' => 15,
            'note' => '2 cibles, DD 18',
            'effect' => 'Choisis jusqu’à deux créatures à portée et en vue. Chacune se met à danser, taper du pied et caracoler sur place. Les créatures qui ne peuvent pas être charmées sont immunisées. Une cible qui danse dépense tout son déplacement pour danser sans quitter sa case. Elle a désavantage aux jets de sauvegarde de Dextérité et aux jets de touche, et les autres ont avantage pour l’attaquer. Elle peut dépenser 4 PA pour un jet de sauvegarde de Sagesse DD 18 : si elle réussit, l’effet prend fin pour elle. Sinon, il dure une minute.',
        ],
        [
            'required_level' => 20,
            'note' => '3 cibles, portée 18 m',
            'po' => '1-12 (18m)',
            'effect' => 'Choisis jusqu’à trois créatures à 18 m (12 cases) et en vue. Chacune se met à danser, taper du pied et caracoler sur place. Les créatures qui ne peuvent pas être charmées sont immunisées. Une cible qui danse dépense tout son déplacement pour danser sans quitter sa case. Elle a désavantage aux jets de sauvegarde de Dextérité et aux jets de touche, et les autres ont avantage pour l’attaquer. Elle peut dépenser 4 PA pour un jet de sauvegarde de Sagesse DD 18 : si elle réussit, l’effet prend fin pour elle. Sinon, il dure une minute.',
        ],
    ],
    'Contingence' => [
        [
            'required_level' => 15,
            'note' => 'Aptitude de niveau 12',
            'effect' => 'Choisis une aptitude de niveau 12 ou moins que tu sais lancer et qui peut te viser. Tu la lances en même temps que Contingence et tu paies les PA des deux, mais elle reste en attente pendant dix jours. Tu décris sa condition de déclenchement au lancement (par exemple : Respiration aquatique quand tu es sous l’eau). Dès que la condition se produit, l’aptitude prend effet, que tu le veuilles ou non, et Contingence se termine. L’aptitude ne touche que toi, même si elle peut viser d’autres créatures. Une seule Contingence à la fois : la nouvelle dissipe l’ancienne.',
        ],
        [
            'required_level' => 20,
            'note' => 'Aptitude de niveau 15, 30 jours',
            'duration' => '30j',
            'effect' => 'Choisis une aptitude de niveau 15 ou moins que tu sais lancer et qui peut te viser. Tu la lances en même temps que Contingence et tu paies les PA des deux, mais elle reste en attente pendant trente jours. Tu décris sa condition de déclenchement au lancement (par exemple : Respiration aquatique quand tu es sous l’eau). Dès que la condition se produit, l’aptitude prend effet, que tu le veuilles ou non, et Contingence se termine. L’aptitude ne touche que toi, même si elle peut viser d’autres créatures. Une seule Contingence à la fois : la nouvelle dissipe l’ancienne.',
        ],
    ],
    // NIVEAU 15
    'Image projetée' => [
        [
            'required_level' => 20,
            'note' => 'Portée illimitée sur le même monde',
            'po' => 'illimitée',
            'effect' => 'Tu crées un double illusoire de toi pour un jour. Il apparaît n’importe où sur le même monde, malgré les obstacles, dans un lieu que tu as déjà vu. Il te ressemble en tout pour la vue et l’ouïe, mais il est intangible : au moindre dégât, il disparaît et l’effet prend fin. Tu le déplaces jusqu’à deux fois ta vitesse, tu le fais parler et agir ; il imite tes manières. Tu vois et entends par lui ; 1 PA à ton tour pour passer de ses sens aux tiens et inversement. Pendant que tu utilises ses sens, tu es aveugle et sourd autour de toi. Les objets le traversent. Une créature qui l’examine fait un test d’Intelligence (Investigation) DD 18 ; si elle réussit, elle voit à travers.',
        ],
    ],
    'Suggestion de groupe' => [
        [
            'required_level' => 20,
            'note' => '1 an et 1 jour',
            'duration' => '1 an et 1 jour',
            'effect' => 'Tu vises jusqu’à douze créatures à portée, en vue, qui t’entendent et te comprennent. Tu leur suggères une conduite en une ou deux phrases ; elle doit sembler raisonnable. Une action à l’évidence néfaste (se poignarder, sauter dans le vide) annule l’effet. Les créatures qui ne peuvent pas être charmées sont immunisées. Chaque cible fait un jet de sauvegarde de Sagesse DD 18. En cas d’échec, elle suit ta suggestion jusqu’à un an et un jour, ou jusqu’à ce que la tâche soit faite. Tu peux fixer une condition de déclenchement ; si elle ne se produit pas avant la fin, rien ne se passe. Si toi ou un·e allié·e blessez une cible, l’effet prend fin pour elle.',
        ],
    ],
    'Résurrection' => [
        [
            'required_level' => 20,
            'note' => '10 minutes, malus -2',
            'casting_time' => '10m',
            'effect' => 'En dix minutes, tu touches le cadavre d’une créature morte depuis 100 ans au plus, pas de vieillesse. Si son âme est libre et consentante, elle revient avec tous ses PV. Poisons et maladies ordinaires sont neutralisés ; maladies magiques, malédictions et autres effets reviennent avec elle si tu ne les retires pas avant. Les blessures mortelles se referment et les parties manquantes repoussent. Elle subit -2 aux jets d’attaque, de sauvegarde et aux tests de caractéristique ; le malus baisse de 1 à chaque repos long. Si elle est morte depuis un an ou plus, tu ne peux plus incanter et tu as désavantage aux jets d’attaque, de sauvegarde et aux tests jusqu’à ton prochain repos long.',
        ],
    ],
    'Cage de force' => [
        [
            'required_level' => 20,
            'note' => '8 heures',
            'duration' => '8h',
            'effect' => 'Une prison immobile et invisible de Wakfu se forme autour d’une zone à portée, pendant huit heures. Choisis : une cage de 6 m d’arête au plus (barreaux de 1 cm espacés de 1 cm), ou une boîte de 3 m d’arête au plus, pleine, qui bloque aussi les sorts et aptitudes vers l’intérieur ou l’extérieur. Chaque créature entièrement dans la zone est prise au piège ; une créature à moitié dedans ou trop grande est repoussée dehors. On ne sort pas par des moyens non magiques. Une créature qui tente de se téléporter fait d’abord un jet de sauvegarde de Chance DD 18 ; en cas d’échec, la tentative est perdue. Dissipation sans effet.',
        ],
    ],
    // NIVEAU 18
    'Excavation' => [
        [
            'required_level' => 20,
            'note' => 'Passage de 3 m sur 30 m',
            'effect' => 'Tu creuses un passage de 3 m de côté et de 30 m de profondeur dans la pierre, la terre ou le bois, pas dans le métal. Le passage est permanent et ne peut pas être dissipé. Il tient sans étaiement. Tu l’orientes dans la direction de ton choix ; en le relançant, tu prolonges le tunnel.',
        ],
    ],
    'Mot de pouvoir étourdissant' => [
        [
            'required_level' => 20,
            'note' => '200 PV',
            'effect' => 'Tu prononces un mot qui submerge l’esprit d’une créature à portée et en vue. Si elle a 200 PV ou moins, elle est étourdie ; sinon, rien ne se passe. En combat, elle fait un jet de sauvegarde de Vitalité DD 18 à la fin de chacun de ses tours ; dès qu’elle réussit, l’étourdissement prend fin.',
        ],
    ],
    'Esprit impénétrable' => [
        [
            'required_level' => 20,
            'note' => '2 cibles',
            'effect' => 'Tu touches jusqu’à deux créatures consentantes (toi compris). Pendant 24 heures, chacune a avantage à tous les jets de sauvegarde de Sagesse. Elle échappe aux effets qui perçoivent les émotions ou lisent les pensées, aux aptitudes de divination et à l’état charmé. Même un souhait ou un effet aussi puissant ne peut pas toucher son esprit ni tirer d’informations sur elle.',
        ],
    ],
    'Aura sacrée' => [
        [
            'required_level' => 20,
            'note' => 'Rayon 18 m',
            'effect' => 'Une lumière divine émane de toi dans un rayon de 18 m (12 cases) pendant une minute. Les créatures de ton choix dans la zone au lancement brillent faiblement sur 1,5 m. Elles résistent à tous les poisons et ont avantage aux jets de sauvegarde. Les autres ont désavantage pour les attaquer. Une créature qui en touche une au corps à corps fait un jet de sauvegarde de Vitalité DD 18 ; en cas d’échec, elle est aveuglée jusqu’à la fin de l’effet.',
        ],
    ],
    'Contrôle du climat' => [
        [
            'required_level' => 20,
            'note' => 'Rayon 15 km, 2 crans',
            'po' => '15km',
            'effect' => 'Tu prends le contrôle de la météo dans un rayon de 15 km autour de toi pendant huit heures. Tu dois être dehors au lancement ; si tu perds le ciel de vue, l’effet s’arrête. Tu décales les précipitations, la température et le vent de deux crans au plus par rapport aux conditions fixées par le MJ, et tu changes la direction du vent. Précipitations : ciel dégagé, quelques nuages, ciel couvert ou brume, pluie/grêle/neige, pluies torrentielles/forte grêle/blizzard. Température : chaleur insoutenable, forte chaleur, tiède, frais, grand froid, froid polaire. Vent : calme, modéré, fort, grand vent, tempête. Les nouvelles conditions s’installent en 1d4 × 10 minutes ; tu peux les changer encore ensuite. À la fin, le temps revient peu à peu à la normale.',
        ],
    ],
    'Harmonique miraculeuse' => [
        [
            'required_level' => 20,
            'note' => 'Portée 18 m, 15 PV par tour',
            'po' => '1-12 (18m)',
            'effect' => 'Tu joues d’un instrument ou tu tires un son harmonieux d’un objet (le bord d’un verre, par exemple). Tes allié·e·s à 18 m (12 cases) qui l’entendent résonnent d’énergie positive. Toi et chaque créature touchée perdez tous vos niveaux d’épuisement, et tous vos effets négatifs prennent fin. En combat, pendant une minute, chacun·e récupère 15 PV au début de son tour.',
        ],
    ],
    // NIVEAU 20 : aucune capacité (pas de palier possible au-delà du niveau 20).
];
