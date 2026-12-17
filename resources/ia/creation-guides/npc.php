<?php

declare(strict_types=1);

/**
 * Guide de création / conversion : PNJ (personnage, pas bestiaire).
 *
 * @param  array<string, string>  $k
 * @return array<string, mixed>
 */
return static function (array $k): array {
    $pv = $k['pv'];

    return [
        'entity' => 'npc',
        'title' => 'PNJ',
        'slug' => 'creation-pnj',
        'icon' => 'fa-solid fa-user',
        'menu_order' => 5,
        'ia_for_conversion' => true,
        'sections' => [
            [
                'id' => 'philosophie',
                'title' => 'Philosophie',
                'html' => '<h2>PNJ</h2>'
                    .'<p>Un PNJ, c’est d’abord quelqu’un dans l’histoire : un nom, un rôle, un besoin. Les chiffres viennent ensuite. '.$k['kPnjMonstres'].'.</p>'
                    .'<p>Pense-le comme un <strong>personnage</strong> (comme un futur PJ), pas comme un monstre :</p>'
                    .'<ul>'
                    .'<li>une <strong>classe</strong> → passif, capacités, sorts avec variantes ;</li>'
                    .'<li>une <strong>spécialisation</strong> → langues, aptitudes, métiers / savoir-faire… ;</li>'
                    .'<li>de l’<strong>équipement</strong> (parfois une panoplie), éventuellement ressources et consommables ;</li>'
                    .'<li>un <strong>niveau</strong> et des caractéristiques (comme un monstre).</li>'
                    .'</ul>'
                    .'<p>Un monstre n’a ni classe ni spe : ses sorts sont courts et sans variantes (voir '.$k['kMonstresPage'].'). Un aubergiste n’a pas besoin du kit complet d’un Iop 12 — tu poses la structure, tu remplis ce que la scène demande.</p>',
            ],
            [
                'id' => 'methode',
                'title' => 'Comment le créer',
                'html' => '<h3>En sept étapes</h3>'
                    .'<ol>'
                    .'<li><strong>Qui est-ce ?</strong> Nom, fonction, un trait de caractère, ce qu’iel veut.</li>'
                    .'<li><strong>Rôle à la table</strong> : social, marchand, garde, allié ou ennemi.</li>'
                    .'<li><strong>Classe + spécialisation</strong> jouables (voir [[kref:page:creation-classes|Classes]] et [[kref:page:creation-specialisations|Spécialisations]]).</li>'
                    .'<li><strong>Niveau</strong> ≈ la scène. Calibre les '.$pv.' et les dégâts sur la charte (bas de bande pour un social ; un cran sous un monstre équivalent pour un garde).</li>'
                    .'<li><strong>Équipement</strong> : objets jouables, 1 par emplacement (2 anneaux), niveau ≤ celui du PNJ. Une panoplie liée donne le thème, elle ne remplit pas les cases toute seule. Voir '.$k['kEquipPage'].'.</li>'
                    .'<li><strong>Grimoire</strong> : une <em>variante</em> choisie par emplacement de classe (<code>npc_spell</code>), jamais le kit bestiaire. Un combattant en remplit plusieurs ; un social peut n’en avoir qu’un, ou aucun.</li>'
                    .'<li><strong>Relire</strong> à voix haute. Publier en jouable seulement si ça tient.</li>'
                    .'</ol>'
                    .'<p><strong>Exemples</strong> : Ganymède, Dathura, Tabach, Milicien d’Incarnam, Fouduglen.</p>'
                    .'<p><strong>À éviter :</strong> aubergiste stater comme un boss ; objet inventé hors catalogue ; sorts de monstre collés à un PNJ.</p>',
            ],
            [
                'id' => 'grimoire',
                'title' => 'Grimoire de classe',
                'html' => '<h3>npc_spell, pas creature_spell</h3>'
                    .'<p>Le PNJ choisit <strong>une variante</strong> par emplacement de la grille <code>breed_spell</code> (niveau / index). La sync valide contre la classe ; le kit monstre (<code>creature_spell</code>) est vidé.</p>'
                    .'<p>En édition : panneau « Grimoire de classe ». En fiche : variantes libellées (Choix N · Niveau).</p>',
            ],
        ],
        'cms_extras' => [
            [
                'slug' => 'creation-pnj-catalog',
                'title' => 'Chartes créature',
                'template' => 'characteristic_norms_catalog',
                'group' => 'creature',
            ],
        ],
    ];
};
