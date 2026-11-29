<?php

declare(strict_types=1);

use Database\Seeders\CreationPagesSeeder;

/**
 * Atelier MJ « Création » : guides de conception par type d’entité.
 *
 * Shortcodes {@code [[kref:…]]} convertis par {@see CreationPagesSeeder}.
 * Sorts, monstres, équipements, conso, capacités, traits et ressources :
 * source unique {@code resources/ia/creation-guides/} (CMS + prompt de conversion).
 *
 * @return array{
 *   hub_intro: string,
 *   pages: list<array{
 *     title: string,
 *     slug: string,
 *     icon: string,
 *     menu_order: int,
 *     sections: list<array<string, mixed>>
 *   }>
 * }
 */
$kEquil = '[[kref:page:regles-5-2-principes-dequilibrage|Équilibrage]]';
$kPnjMonstres = '[[kref:pageSection:regles-5-1-ressources-mj@regle-5-1-2-creation-de-pnj-et-monstres|Création de PNJ et monstres]]';
$kClassesEq = '[[kref:pageSection:regles-5-2-principes-dequilibrage@regle-5-2-2-classes-et-specialisations|Classes et spécialisations]]';
$kSortsEq = '[[kref:pageSection:regles-5-2-principes-dequilibrage@regle-5-2-3-sorts-et-capacites|Sorts et capacités]]';
$kEquipEq = '[[kref:pageSection:regles-5-2-principes-dequilibrage@regle-5-2-4-equipements-et-panoplies|Équipements et panoplies]]';
$kClassesLivre = '[[kref:page:regles-2-3-choisir-sa-classe|Choisir sa classe]]';
$kSpeLivre = '[[kref:page:regles-2-4-choisir-sa-specialisation|Choisir sa spécialisation]]';
$kTraitsLivre = '[[kref:pageSection:regles-3-2-combat@regle-3-2-5-traits-et-etats|Traits et états]]';
$pa = '[[kref:characteristic:action_points_creature|PA]]';
$pv = '[[kref:characteristic:life_points_creature|PV]]';
$ca = '[[kref:characteristic:armor_class_creature|CA]]';
$intel = '[[kref:characteristic:intelligence_creature|Intelligence]]';
$chance = '[[kref:characteristic:chance_creature|Chance]]';

/**
 * @param  array<string, mixed>  $guide
 * @return array{title: string, slug: string, icon: string, menu_order: int, sections: list<array<string, mixed>>}
 */
$toCmsPage = static function (array $guide): array {
    $slug = (string) ($guide['slug'] ?? '');
    $sections = [];
    foreach ($guide['sections'] ?? [] as $section) {
        if (! is_array($section)) {
            continue;
        }
        $id = (string) ($section['id'] ?? '');
        if ($id === '') {
            continue;
        }
        $sections[] = [
            'slug' => $slug.'-'.$id,
            'title' => (string) ($section['title'] ?? $id),
            'html' => (string) ($section['html'] ?? ''),
        ];
    }
    foreach ($guide['cms_extras'] ?? [] as $extra) {
        if (is_array($extra)) {
            $sections[] = $extra;
        }
    }

    return [
        'title' => (string) ($guide['title'] ?? $slug),
        'slug' => $slug,
        'icon' => (string) ($guide['icon'] ?? ''),
        'menu_order' => (int) ($guide['menu_order'] ?? 0),
        'sections' => $sections,
    ];
};

$iaGuides = require resource_path('ia/creation-guides/index.php');
if (! is_array($iaGuides)) {
    $iaGuides = [];
}

return [
    'hub_intro' => '<h2>Atelier de création</h2>'
        .'<p>Ces pages aident un MJ (ou un contributeur) à créer du contenu <strong>jouable</strong> pour Krosmoz : d’abord l’identité (« à quoi ça sert à la table ? »), ensuite les chiffres. Tu n’as pas besoin de connaître le code du site.</p>'
        .'<h3>Par où commencer ?</h3>'
        .'<ul>'
        .'<li><strong>Un sort de classe ou de monstre</strong> → [[kref:page:creation-sorts|Sorts]]</li>'
        .'<li><strong>Un monstre / une rencontre</strong> → [[kref:page:creation-monstres|Monstres]]</li>'
        .'<li><strong>Un PNJ</strong> → [[kref:page:creation-pnj|PNJ]] (classe + spécialisation + équipement)</li>'
        .'<li><strong>Une classe / une spe</strong> → [[kref:page:creation-classes|Classes]] · [[kref:page:creation-specialisations|Spécialisations]]</li>'
        .'<li><strong>Un objet, une conso, une ressource…</strong> → pages du même menu</li>'
        .'</ul>'
        .'<h3>Qui a quoi ?</h3>'
        .'<ul>'
        .'<li><strong>Monstre</strong> : niveau, caractéristiques, sorts courts (sans variantes de classe), capacités / traits possibles. Pas de classe ni de spécialisation.</li>'
        .'<li><strong>PNJ</strong> (et plus tard un PJ) : même base (niveau, caracs) + <em>classe</em> + <em>spécialisation</em> + équipements. Ses sorts viennent du grimoire de classe.</li>'
        .'</ul>'
        .'<h3>Comment lire une charte</h3>'
        .'<ol>'
        .'<li>Ouvre la caractéristique (PV, dégâts, Force…).</li>'
        .'<li>Choisis le <strong>niveau</strong> 1–20 de la fiche.</li>'
        .'<li>Pars de la ligne <strong>neutre</strong> (« normal » pour ce niveau).</li>'
        .'<li>Ajuste : un boss ou un sort à 5 '.$pa.' peut monter d’une ligne ; un sbire ou une large zone doit descendre.</li>'
        .'</ol>'
        .'<h3>États d’une fiche</h3>'
        .'<p><strong>Brouillon</strong> (tu travailles) → <strong>Auto</strong> (proposition à relire) → <strong>Jouable</strong> (visible des joueurs) → <strong>Archivé</strong>. Publie seulement quand le texte se lit à voix haute et que les chiffres tiennent. Livre : '.$kEquil.'. PDF : [[kref:page:ressources-mj|Ressources MJ]].</p>',

    'pages' => [
        [
            'title' => 'Classes',
            'slug' => 'creation-classes',
            'icon' => 'fa-solid fa-people-group',
            'menu_order' => 0,
            'sections' => [
                [
                    'slug' => 'creation-classes-intro',
                    'title' => 'Philosophie',
                    'html' => '<h2>Classes</h2>'
                        .'<p>Une classe de Krosmoz part de sa classe de Dofus. Elle garde le nom, l’univers et les sorts qu’on reconnaît, mais elle se joue autour d’une table : moins de sorts, de vrais choix, des effets qu’on lit en quelques secondes. '.$kClassesLivre.' · '.$kClassesEq.'.</p>'
                        .'<p>Une classe a un passif (niv. 1), des capacités de classe aux niveaux <strong>3, 9 et 14</strong>, parfois une mécanique à elle (la pièce de l’Ecaflip), et <strong>12 choix de sorts</strong> (1 à 4 variantes chacun ; le joueur n’en apprend qu’une → 12 sorts actifs). Progression des choix : 3 au niv. 1, puis un aux niv. <strong>2, 4, 5, 6, 7, 8, 10, 11, 12</strong> ([[kref:page:regle-2-3-2-systeme-de-progression|2.3.2]]).</p>'
                        .'<p>Elle a aussi <strong>quatre voies</strong>, une par élément : Feu, Terre, Eau, Air. Chaque voie a une orientation propre à la classe : dégâts, protection, soin, amélioration, entrave, placement… L’élément ne décide pas de l’orientation. Le Crâ entrave par l’Eau, l’Iop s’y protège. Aux niv. 4 / 10 / 16 : <strong>2 points de carac ou 1 trait</strong> (liste PJ).</p>'
                        .'<p>Un sort peut être <strong>rituel</strong> si marqué et si le style de spé l’a ouvert ([[kref:page:regle-3-4-2-capacites|3.4.2]]). Une <strong>invocation</strong> est un monstre <code>jdr:summon:…</code> (traits, états, sort-créature, stats).</p>'
                        .'<p>Les stats de combat vivent sur la créature liée (comme un [[kref:page:creation-monstres|monstre]]). Sur une fiche jouable, les liaisons masquent les brouillons.</p>',
                ],
                [
                    'slug' => 'creation-classes-methode',
                    'title' => 'Comment la créer',
                    'html' => '<h3>Convertir une classe de Dofus</h3>'
                        .'<ol>'
                        .'<li><strong>L’identité.</strong> Résume la classe en une phrase (« frappe fort au contact et protège les siens »), puis donne une orientation à chacune des quatre voies.</li>'
                        .'<li><strong>Trier ses sorts Dofus.</strong> D’un côté, ceux qui font des dégâts d’un élément. De l’autre, ceux qui ne frappent pas : déplacement, bouclier, bonus, contrôle. C’est l’élément et les dégâts qui rangent un sort, pas son effet. Un sort qui ne frappe pas ne va pas dans une voie, même si son effet lui irait bien.</li>'
                        .'<li><strong>Les sorts élémentaires (grille de contenu).</strong> Chaque voie a quatre sorts aux niveaux 1, 4, 7 et 12 — ce n’est pas la table de progression des 12 choix, c’est comment on remplit le grimoire. Ils viennent des sorts Dofus de son élément, et tous font des dégâts. Prends de préférence ceux dont l’effet suit déjà l’orientation. Sinon, garde un sort qui frappe dans cet élément et change son effet. Les dégâts restent ceux de Dofus, l’effet peut s’en éloigner.</li>'
                        .'<li><strong>Les sorts généraux.</strong> Les autres choix offrent 1 à 4 variantes (souvent 2). On les prend dans les sorts Dofus qui ne frappent pas. Ils doivent servir à plusieurs voies, et les variantes d’un même choix ne font pas la même chose. Le joueur choisit vraiment.</li>'
                        .'<li><strong>La progression et l’intensification.</strong> Un sort élémentaire grandit à quelques niveaux. Un sort général grandit peu. Chaque sort a sa fiche et son tableau d’intensification (§3.3.6).</li>'
                        .'<li><strong>Invocations.</strong> Si un sort invoque : fiche monstre (niveau du sort, PV/PA/PM, 1–3 traits, états, 1 sort-créature), liée par <code>invoquer</code>.</li>'
                        .'<li><strong>Le reste.</strong> Passif, capacités 3/9/14 et mécanique. Calibre le dé de vie et les caractéristiques sur la ligne <strong>neutre</strong> au niveau 1, puis vérifie les niveaux 10 et 20.</li>'
                        .'<li>Lie sorts, capacités et traits <em>après</em> les avoir eux-mêmes équilibrés. Catalogue : [[kref:page:bibliotheque-breed|Classes]]. Sorts : [[kref:page:creation-sorts|Sorts]].</li>'
                        .'</ol>'
                        .'<p><strong>Exemple :</strong> chez l’Iop, Pression frappe en Terre : c’est un sort de la voie Terre. Bond ne frappe pas : c’est un sort général, même si la voie Air est une voie de placement.</p>'
                        .'<h3>Résolution et caractéristiques des sorts généraux</h3>'
                        .'<p>Un sort général se résout <strong>automatiquement</strong>, par la [[kref:characteristic:wisdom_creature|Sagesse]] ou par la [[kref:characteristic:vitality_creature|Vitalité]]. Quatre exceptions au plus, une par caractéristique de voie : [[kref:characteristic:strength_creature|Force]], [[kref:characteristic:agility_creature|Agilité]], '.$intel.' et '.$chance.'. On ne transforme jamais un sort automatique en jet juste pour y accrocher une caractéristique.</p>'
                        .'<p>On pose la résolution ou le bonus sur un sort qui a déjà une orientation, donc une voie. Un sort ne porte qu’une caractéristique. Deux variantes d’un même choix n’en portent pas la même. Sur l’ensemble des généraux, Force, Agilité, Intelligence, Chance, Sagesse et Vitalité reviennent le même nombre de fois, à un sort près. L’écart entre le premier et le dernier sort d’une caractéristique tient dans une huitaine de niveaux : on y pense avant d’écrire les effets.</p>'
                        .'<p>Le <strong>bonus de voie</strong> part d’une valeur fixe (ou du bonus de maîtrise). Tout le monde l’obtient. La caractéristique ajoute un petit avantage par-dessus — souvent un seuil (« +1 case si le modificateur d’Agilité vaut au moins 3 ») — ou sert d’effet principal (Tir perçant ajoute le modificateur de Terre). Un même sort peut aussi réagir à plusieurs caractéristiques : portée liée à la Force, franchissement d’obstacles lié à la Chance. Détail des conditions et des formules : [[kref:page:creation-sorts|Sorts]].</p>'
                        .'<p><strong>Pour relire :</strong> chaque sort élémentaire frappe dans l’élément de sa voie ; aucun sort général ne frappe sans raison ; deux variantes d’un même choix ne se ressemblent pas ; les six caractéristiques sont représentées à peu près à égalité sur les généraux.</p>'
                        .'<p><strong>À éviter :</strong> ranger un sort dans une voie pour son effet alors qu’il ne frappe pas ; reprendre tous les sorts de Dofus tels quels ; recopier une classe existante en +2 partout ; un passif qui vaut un sort de 5 '.$pa.' en continu ; trois généraux Force et zéro Chance.</p>',
                ],
                [
                    'slug' => 'creation-classes-catalog',
                    'title' => 'Chartes créature',
                    'template' => 'characteristic_norms_catalog',
                    'group' => 'creature',
                ],
            ],
        ],
        [
            'title' => 'Spécialisations',
            'slug' => 'creation-specialisations',
            'icon' => 'fa-solid fa-star',
            'menu_order' => 1,
            'sections' => [
                [
                    'slug' => 'creation-specialisations-intro',
                    'title' => 'Philosophie',
                    'html' => '<h2>Spécialisations</h2>'
                        .'<p>La spé <strong>oriente</strong> une [[kref:page:creation-classes|classe]] : elle ne la remplace pas. La classe apporte les sorts et les dégâts. La spé apporte le hors-combat : maîtrises, aptitudes, capacités utilitaires, la 2ᵉ sauvegarde, parfois un métier. '.$kSpeLivre.' · '.$kClassesEq.'.</p>'
                        .'<p><strong>Même budget pour toutes</strong> : 7 paliers (niveaux 1, 3, 6, 9, 12, 15, 20) et 23 points de maîtrises. Ce qui change d’une spé à l’autre, ce sont les lignes ouvertes, les listes et les styles. Pas de points de caractéristique.</p>'
                        .'<p><strong>Fil rouge</strong> : une phrase qui tient toute la fiche (« tenir la salle », « tenir la ligne »). <strong>Styles</strong> : 3 à 5, choisis au niveau 3, présents à chaque palier ensuite. Le barème est un guide : on s’en écarte si c’est pertinent, et on écrit ce que l’écart compense.</p>',
                ],
                [
                    'slug' => 'creation-specialisations-bareme',
                    'title' => 'Ce qu’on gagne par niveau',
                    'html' => '<h3>Le barème</h3>'
                        .'<table><thead><tr><th>Niveau</th><th>Points</th><th>Fixes</th><th>Aptitude</th><th>Capacité</th></tr></thead><tbody>'
                        .'<tr><td><strong>1</strong></td><td>6</td><td>2 compétences, 1 kit d’outils, 1 sauvegarde, le commun</td><td>1 au choix</td><td>1 au choix (0 à 2)</td></tr>'
                        .'<tr><td><strong>3</strong></td><td>3</td><td>Style, 2ᵉ sauvegarde (celle du style)</td><td>—</td><td>1 au choix</td></tr>'
                        .'<tr><td><strong>6</strong></td><td>2</td><td>1 compétence</td><td>1 au choix</td><td>2 au choix</td></tr>'
                        .'<tr><td><strong>9</strong></td><td>2</td><td>—</td><td>1 au choix</td><td>1 au choix</td></tr>'
                        .'<tr><td><strong>12</strong></td><td>4</td><td>1 compétence</td><td>—</td><td>1 au choix (ou 1 trait)</td></tr>'
                        .'<tr><td><strong>15</strong></td><td>2</td><td>—</td><td>1 au choix</td><td>1 au choix (ou 1 trait)</td></tr>'
                        .'<tr><td><strong>20</strong></td><td>4</td><td colspan="3">2 achats parmi expertise, aptitude, capacité (2 points chacun)</td></tr>'
                        .'</tbody></table>'
                        .'<p><strong>Points</strong> (1 par maîtrise) : langues, outils, instruments, jeux, compétences en plus. <strong>Métier</strong> : 2 points (0 à 2 sur la carrière, 3 pour une spé-métier). <strong>Expertise</strong> : 2 points, dès le niveau 9, sur une compétence que la fiche nomme et déjà maîtrisée — rare, la plupart des spés n’en ouvrent pas. On dépense tout le budget du palier ; rien ne se reporte.</p>'
                        .'<p>Au niveau 20 : 4 à 5 aptitudes, 7 à 8 capacités, 2 sauvegardes, 4 à 8 compétences.</p>'
                        .'<h3>Les styles à chaque niveau</h3>'
                        .'<ul>'
                        .'<li>Chaque style fixe la 2ᵉ sauvegarde, ce qu’il met en avant dans les maîtrises, et le <strong>palier de rituel</strong> (un niveau ou jamais).</li>'
                        .'<li>Aux niveaux 6, 9, 12, 15 et 20, chaque style a <strong>sa liste de compétences</strong>, <strong>au moins 2 capacités à lui</strong> par capacité gagnée, et <strong>au moins 1 aptitude à lui</strong> quand le palier en donne une.</li>'
                        .'<li>Le joueur voit les options communes + celles de son style : 3 à 8 noms, idéalement 5 ou 6.</li>'
                        .'<li>Une option commune à tous les styles est bienvenue quand elle fait l’identité de la spé (l’Invisibilité du Voleur). Une capacité imposée prend la place du choix du palier.</li>'
                        .'</ul>'
                        .'<h3>Le rituel</h3>'
                        .'<p>Temps de lancement + 10 minutes, sans '.$pa.', pour une capacité ou un sort marqué « rituel possible ». Impossible en combat. <strong>Chaque style</strong> a son propre palier (ou jamais) : Érudit Archiviste/Arcaniste/Naturaliste dès le 1, Diplomate au 3 ; Dévot (Officiant, Soignant) et Sylvain (Meute, Racine) au 3 ; Artiste (Musicien, Voyant) et Artisan (Alchimiste) au 6 ; un style tardif possible (Explorateur Campeur, Marin Pêcheur) au 12 ; les autres, jamais. Détail : [[kref:page:3-4-2-capacites|3.4.2 Capacités]].</p>',
                ],
                [
                    'slug' => 'creation-specialisations-methode',
                    'title' => 'Comment la créer',
                    'html' => '<h3>Marche à suivre</h3>'
                        .'<ol>'
                        .'<li><strong>Fil rouge</strong> en une phrase. Tout ce qui ne sert pas ce fil saute.</li>'
                        .'<li><strong>Socle du niveau 1</strong>, commun à toute la spé : liste de 4 compétences ou plus (en prendre 2), kit offert, sauvegarde, menu des 6 points, 3 aptitudes au choix, une liste de capacités (ou une signature imposée + une au choix).</li>'
                        .'<li><strong>3 à 5 styles</strong> : nom, phrase, sauvegarde, compétences et maîtrises poussées, rituel (palier ou jamais). Un style qui ne change que l’ambiance se fond dans un autre.</li>'
                        .'<li><strong>Chaque palier à partir du 3</strong> : les options communes, puis pour chaque style ses maîtrises, ses capacités (2 au moins) et son aptitude (1 au moins, aux paliers qui en donnent).</li>'
                        .'<li><strong>Capacités</strong> : pioche d’abord dans le catalogue, surtout les classiques utilitaires de D&D. Le niveau d’une capacité est un minimum (barème D&D → Krosmoz : 1 → 1–3 ; 2 → 3–5 ; 3 → 5–6 ; 4 → 7–8 ; 5 → 8–10 ; 6 → 11–12 ; 7 → 12–13 ; 8 → 14–15 ; 9 → 16+). Pas de dégâts ; coût en '.$pa.' depuis la réserve de Wakfu (gratuité rare : tours de magie) ; privilégier le <strong>rituel</strong> pour lancer sans PA ; renforcement par paliers. Une ou deux capacités uniques par spé. Détail : [[kref:page:creation-capacites|Capacités]].</li>'
                        .'<li><strong>Pas de répétition</strong> : une capacité n’apparaît qu’une fois dans la progression d’un même joueur. Pour la faire grandir, donne-lui des paliers.</li>'
                        .'<li><strong>Aptitudes</strong> : bonus qu’on a (passif, contextuel ou réactif), sans '.$pa.'. Une aptitude complète peut être seule. Si l’aptitude du palier est large, la capacité reste modeste. Détail : [[kref:page:creation-aptitudes|Aptitudes]].</li>'
                        .'<li><strong>Écrire pour la table</strong> : une phrase d’ambiance par niveau et par style ; « Tu maîtrises les jets de sauvegarde liés à la Chance » ; une compétence se prend dans une liste nommée ; les distances hors combat en mètres ; un test et un DD quand l’effet se perce (DD 12 au niveau 1, 15 vers le 6, 18 dès le 9).</li>'
                        .'<li><strong>Combos</strong> : 4 à 6 classes, le style qui colle, ce que ça change à la table. On évite les combos qui doublent un même bouton.</li>'
                        .'<li>Catalogue : [[kref:page:bibliotheque-specialization|Spécialisations]]. Relis à voix haute. Publie en jouable seulement si c’est clair.</li>'
                        .'</ol>'
                        .'<p><strong>À éviter :</strong> une spé qui vaut une panoplie ; des capacités qui font des dégâts ou doublent un sort de classe ; un style qui disparaît après le niveau 3 ; la même capacité proposée à deux paliers ; copier-coller une classe de D&D.</p>',
                ],
                [
                    'slug' => 'creation-specialisations-catalog',
                    'title' => 'Chartes créature',
                    'template' => 'characteristic_norms_catalog',
                    'group' => 'creature',
                ],
            ],
        ],
        $toCmsPage($iaGuides['spell'] ?? []),
        $toCmsPage($iaGuides['capability'] ?? []),
        $toCmsPage($iaGuides['aptitude'] ?? []),
        $toCmsPage($iaGuides['monster'] ?? []),
        [
            'title' => 'PNJ',
            'slug' => 'creation-pnj',
            'icon' => 'fa-solid fa-user',
            'menu_order' => 5,
            'sections' => [
                [
                    'slug' => 'creation-pnj-intro',
                    'title' => 'Philosophie',
                    'html' => '<h2>PNJ</h2>'
                        .'<p>Un PNJ, c’est d’abord quelqu’un dans l’histoire : un nom, un rôle, un besoin. Les chiffres viennent ensuite. '.$kPnjMonstres.'.</p>'
                        .'<p>Pense-le comme un <strong>personnage</strong> (comme un futur PJ), pas comme un monstre :</p>'
                        .'<ul>'
                        .'<li>une <strong>classe</strong> → passif, capacités, sorts avec variantes ;</li>'
                        .'<li>une <strong>spécialisation</strong> → langues, aptitudes, métiers / savoir-faire… ;</li>'
                        .'<li>de l’<strong>équipement</strong> (parfois une panoplie), éventuellement ressources et consommables ;</li>'
                        .'<li>un <strong>niveau</strong> et des caractéristiques (comme un monstre).</li>'
                        .'</ul>'
                        .'<p>Un monstre n’a ni classe ni spe : ses sorts sont courts et sans variantes. Un aubergiste n’a pas besoin du kit complet d’un Iop 12 — tu poses la structure, tu remplis ce que la scène demande.</p>',
                ],
                [
                    'slug' => 'creation-pnj-methode',
                    'title' => 'Comment le créer',
                    'html' => '<h3>En sept étapes</h3>'
                        .'<ol>'
                        .'<li><strong>Qui est-ce ?</strong> Nom, fonction, un trait de caractère, ce qu’iel veut.</li>'
                        .'<li><strong>Rôle à la table</strong> : social, marchand, garde, allié ou ennemi.</li>'
                        .'<li><strong>Classe + spécialisation</strong> jouables (voir [[kref:page:creation-classes|Classes]] et [[kref:page:creation-specialisations|Spécialisations]]).</li>'
                        .'<li><strong>Niveau</strong> ≈ la scène. Calibre les '.$pv.' et les dégâts sur la charte (bas de bande pour un social ; un cran sous un monstre équivalent pour un garde).</li>'
                        .'<li><strong>Équipement</strong> : objets jouables, 1 par emplacement (2 anneaux), niveau ≤ celui du PNJ. Une panoplie liée donne le thème, elle ne remplit pas les cases toute seule. Voir [[kref:page:creation-equipements|Équipements]].</li>'
                        .'<li><strong>Sorts</strong> : uniquement des sorts de <em>classe</em>. Un combattant en a plusieurs ; un social peut n’en avoir qu’un, ou aucun.</li>'
                        .'<li><strong>Relire</strong> à voix haute. Publier en jouable seulement si ça tient.</li>'
                        .'</ol>'
                        .'<p><strong>Exemples</strong> : Ganymède, Dathura, Tabach, Milicien d’Incarnam, Fouduglen.</p>'
                        .'<p><strong>À éviter :</strong> aubergiste stater comme un boss ; objet inventé hors catalogue ; sorts de monstre collés à un PNJ.</p>',
                ],
                [
                    'slug' => 'creation-pnj-catalog',
                    'title' => 'Chartes créature',
                    'template' => 'characteristic_norms_catalog',
                    'group' => 'creature',
                ],
            ],
        ],
        $toCmsPage($iaGuides['item'] ?? []),
        [
            'title' => 'Panoplies',
            'slug' => 'creation-panoplies',
            'icon' => 'fa-solid fa-layer-group',
            'menu_order' => 7,
            'sections' => [
                [
                    'slug' => 'creation-panoplies-intro',
                    'title' => 'Philosophie',
                    'html' => '<h2>Panoplies</h2>'
                        .'<p>Le set récompense le <strong>thème</strong> (2 pièces, puis 3, etc.), pas le droit de dépasser tous les plafonds. Les bonus de set + pièces restent sous la ligne « fort » des chartes objet, et sous les caps du livre (ordre de grandeur : +10 '.$ca.' / +10 dégâts / +5 par carac toutes sources). '.$kEquipEq.'.</p>',
                ],
                [
                    'slug' => 'creation-panoplies-methode',
                    'title' => 'Comment la créer',
                    'html' => '<h3>Marche à suivre</h3>'
                        .'<ol>'
                        .'<li>Équilibre d’abord chaque [[kref:page:creation-equipements|pièce]] seule (un PJ peut porter une seule pièce).</li>'
                        .'<li>2p : petit bonus de synchro. 3p+ : l’identité du set (un effet, pas trois).</li>'
                        .'<li>En lecture, seules les pièces visibles apparaissent ; un objet brouillon ne fuit pas via un set jouable.</li>'
                        .'<li>Catalogue : [[kref:page:bibliotheque-panoply|Panoplies]].</li>'
                        .'</ol>'
                        .'<p><strong>À éviter :</strong> set Unique ; 2p déjà au plafond global ; pièces faibles « parce que le set compensera ».</p>',
                ],
            ],
        ],
        $toCmsPage($iaGuides['consumable'] ?? []),
        $toCmsPage($iaGuides['resource'] ?? []),
        [
            'title' => 'États',
            'slug' => 'creation-etats',
            'icon' => 'fa-solid fa-skull',
            'menu_order' => 10,
            'sections' => [
                [
                    'slug' => 'creation-etats-intro',
                    'title' => 'Philosophie',
                    'html' => '<h2>États</h2>'
                        .'<p>Un état JDR est une <strong>condition de table</strong> (durée, sauvegarde, dissipable), pas un jeton Dofus. Cinq fiches jouables : Pesanteur, Empoisonné, Étourdi, Ralenti, Affaibli. Le scrap crée des milliers de Brut, masqués par défaut. '.$kTraitsLivre.' · '.$kSortsEq.'.</p>',
                ],
                [
                    'slug' => 'creation-etats-methode',
                    'title' => 'Comment le créer',
                    'html' => '<h3>Marche à suivre</h3>'
                        .'<ol>'
                        .'<li>Avant d’en inventer un : un des cinq noyaux suffit-il ? Si oui, le sort pointe vers lui.</li>'
                        .'<li>Sinon : un effet mécanique clair, durée courte, jet de sauvegarde, dissipable ou non (on dit <strong>dissipable</strong>).</li>'
                        .'<li>Stun / gel / brûlure : jamais sans sortie (sauvegarde, immunité après application, durée 1–2 tours).</li>'
                        .'<li>Catalogue : [[kref:page:bibliotheque-condition|États]]. Pas de charte niveau × puissance.</li>'
                        .'</ol>'
                        .'<p><strong>À éviter :</strong> publier un Brut scrapé ; un état « plus d’actions, pas de save, 10 tours ».</p>',
                ],
            ],
        ],
        $toCmsPage($iaGuides['trait'] ?? []),
    ],
];
