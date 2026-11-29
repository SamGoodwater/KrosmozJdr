<?php

declare(strict_types=1);

/**
 * Guide de création / conversion : capacités (passifs et capacités de classe, capacités de spé).
 *
 * @param  array<string, string>  $k
 * @return array<string, mixed>
 */
return static function (array $k): array {
    $pa = $k['pa'];
    $po = $k['po'];

    return [
        'entity' => 'capability',
        'title' => 'Capacités',
        'slug' => 'creation-capacites',
        'icon' => 'fa-solid fa-bolt',
        'menu_order' => 3,
        'ia_for_conversion' => true,
        'sections' => [
            [
                'id' => 'philosophie',
                'title' => 'Philosophie',
                'html' => '<h2>Capacités</h2>'
                    .'<p>Cette entité couvre les <strong>capacités de spécialisation</strong>, les <strong>passifs de classe</strong> et les <strong>capacités de classe</strong>. Les <strong>aptitudes</strong> de spé sont une entité à part (voir le guide Aptitudes). '.$k['kCapaLivre'].'.</p>'
                    .'<p>Une capacité, on la <em>lance</em>. Celles de spé sont des <strong>utilitaires</strong> : explorer, voyager, enquêter, convaincre, fabriquer, protéger, soutenir. On s’en sert surtout <strong>hors combat</strong>. On peut les utiliser en combat, mais elles ne remplacent jamais les sorts : <strong>aucune capacité de spé ne fait de dégâts</strong>.</p>'
                    .'<p>Le coût est <strong>optionnel</strong>, mais la plupart des capacités coûtent des '.$pa.' <strong>pris dans la réserve de Wakfu</strong> (en combat comme hors combat) : ça limite les lancers entre deux repos longs. Les dieux n’aident leurs fidèles qu’avec les sorts de leur classe : en combat, seuls les sorts de classe utilisent les '.$pa.' rendus chaque tour. La <strong>gratuité</strong> est rare (tours de magie : Message, Main du mage, Lumière…). Pour lancer sans brûler la réserve, privilégie le <strong>rituel</strong>.</p>'
                    .'<p>Une classe, c’est 12 sorts (avec variantes), une <strong>mécanique</strong>, un <strong>passif</strong> dès le niveau 1 et des <strong>capacités de classe</strong> aux niveaux 3, 9 et 14. Le passif est toujours actif, sans déclenchement à choisir. Ce qui se déclenche « une fois par repos » est une capacité de classe. Les capacités de classe servent la mécanique de la classe ; elles peuvent toucher au combat. Gabarit validé : Crâ, Iop, Ecaflip.</p>',
            ],
            [
                'id' => 'points',
                'title' => 'Points importants',
                'html' => '<h3>À respecter (capacités de spé)</h3>'
                    .'<ol>'
                    .'<li><strong>Pas de dégâts.</strong> Pas de dé de dégâts, pas de bonus aux dégâts, pas d’attaque qui blesse. On contrôle (charme, sommeil, peur, confusion, avec un jet de sauvegarde), on protège, on soigne un peu, on renseigne, on déplace, on crée. Si ça frappe, c’est un sort.</li>'
                    .'<li><strong>Coût (optionnel) :</strong> la plupart du temps « x '.$pa.' depuis la réserve de Wakfu » — jamais en points de réserve. Repère : 1–2 '.$pa.' (paliers 1 à 6), 3 (9 à 12), 4 (15), 6 (20). Gratuité rare (tours de magie). Une capacité sans coût affiche 0 '.$pa.' (ou champ vide). Renseigne le champ <code>pa</code> ; ne répète pas le coût dans le texte.</li>'
                    .'<li><strong>Niveau = minimum d’accès.</strong> Une fiche de spé peut l’offrir plus tard. Barème D&D → Krosmoz : niv. 1 → 1–3 ; 2 → 3–5 ; 3 → 5–6 ; 4 → 7–8 ; 5 → 8–10 ; 6 → 11–12 ; 7 → 12–13 ; 8 → 14–15 ; 9 → 16+.</li>'
                    .'<li><strong>Réutilise le catalogue.</strong> Les classiques utilitaires de D&D (Détection de la magie, Message, Main du mage, Déguisement, Invisibilité, Passage sans trace, Charme personne, Dissipation de la magie, Contresort…) servent plusieurs spés. Une à deux capacités uniques par spé, pas plus.</li>'
                    .'<li><strong>Pas de doublon.</strong> Un nom, une fiche. Une mécanique connue de D&D garde son nom D&D. Avant de créer, cherche le nom et ses variantes (apostrophe droite ou courbe, « son » / « votre »).</li>'
                    .'<li><strong>Paliers plutôt que nouvelle capacité.</strong> Pour qu’elle grandisse, ajoute des paliers (voir plus bas), ne la repropose pas plus haut sous un autre nom.</li>'
                    .'<li><strong>Style.</strong> Si l’effet change selon le style de la spé, la fiche porte tous les effets, avec le niveau où chacun arrive.</li>'
                    .'<li><strong>Rituel</strong> (<code>ritual_available</code>) : temps de lancement + 10 minutes, sans '.$pa.', impossible en combat. Le joueur doit aussi avoir ouvert le rituel via <strong>son style</strong> (chaque style a son palier, ou jamais). Réserve-le aux capacités magiques ou longues hors de l’urgence. Même règle pour les sorts marqués.</li>'
                    .'</ol>'
                    .'<h3>Capacités et passifs de classe</h3>'
                    .'<ol>'
                    .'<li><strong>Passif ≠ capacité.</strong> Si le joueur choisit quand ça se déclenche, c’est une capacité de classe (ex. Fureur, Iop niveau 3).</li>'
                    .'<li>Plafond de bonus de carac ≈ ligne neutre d’un <em>accessoire</em> du même niveau.</li>'
                    .'<li>Les passifs sont <code>is_passive</code>, liés à la classe, jouables. On ne les duplique pas en trait.</li>'
                    .'<li>Limite de zones / pièges / invocations : 2 au niveau 1, puis la table §3.3.1 (jusqu’à 7).</li>'
                    .'</ol>',
            ],
            [
                'id' => 'limites',
                'title' => 'Paliers et propriétés',
                'html' => '<h3>Paliers (degrés)</h3>'
                    .'<ul>'
                    .'<li>Un palier a un <code>required_level</code> <strong>strictement supérieur</strong> au niveau de la capacité (une capacité de niveau 20 n’en a pas).</li>'
                    .'<li>Il porte une <code>note</code> courte (« Deux cibles », « 8 heures », « DD 15 ») et le <strong>texte complet</strong> de l’effet à ce palier, pas seulement la différence.</li>'
                    .'<li>Il peut changer <code>pa</code>, <code>po</code>, <code>duration</code>, <code>casting_time</code>, <code>time_before_use_again</code>, <code>ritual_available</code>. Un champ absent hérite du palier précédent.</li>'
                    .'<li>On monte : nombre de cibles, durée, portée, DD (12 → 15 → 18), une option de plus. Jamais des dégâts.</li>'
                    .'<li>Repères de paliers : 6, 12 et 20 pour une capacité basse ; 9, 15 et 20 pour une capacité moyenne ; 15 et 20 pour une haute.</li>'
                    .'</ul>'
                    .'<h3>Puissance</h3>'
                    .'<ul>'
                    .'<li>Niveau 1 : un petit avantage, un message, une lumière, +3 m de vitesse, une info.</li>'
                    .'<li>Niveaux 6 à 9 : on change une scène (invisibilité, dissipation, charme d’un humanoïde).</li>'
                    .'<li>Niveaux 12 à 20 : on change un voyage ou une intrigue (téléportation, contrôle du climat, rêve), toujours avec un coût et une limite.</li>'
                    .'</ul>'
                    .'<h3>Propriétés de fiche</h3>'
                    .'<ul>'
                    .'<li><code>name</code>, <code>description</code> — une phrase d’identité.</li>'
                    .'<li><code>effect</code> — texte de table, ton « tu », une phrase avec un verbe et son contexte. Distances en mètres hors combat. Si l’effet se perce, nomme le test et le DD.</li>'
                    .'<li><code>level</code> — niveau minimum d’accès.</li>'
                    .'<li><code>is_passive</code> — vrai pour les passifs de classe ; faux pour les capacités, qui se lancent.</li>'
                    .'<li><code>pa</code>, <code>pa_from_wakfu_reserve</code> (vrai par défaut), <code>po</code>, <code>po_editable</code>.</li>'
                    .'<li><code>time_before_use_again</code>, <code>casting_time</code>, <code>duration</code>.</li>'
                    .'<li><code>element</code>, <code>is_magic</code>, <code>ritual_available</code>, <code>powerful</code>.</li>'
                    .'<li>Liaisons : <code>breed_capability</code> (classe), spécialisations (palier et style dans la fiche de spé). En lecture, les brouillons ne fuient pas.</li>'
                    .'</ul>',
            ],
            [
                'id' => 'conseils',
                'title' => 'Conseils',
                'html' => '<h3>Conseils</h3>'
                    .'<ul>'
                    .'<li>Écris le niveau 1 pour qu’un joueur débutant le joue sans fiche de MMO.</li>'
                    .'<li>Demande-toi « est-ce que ça résout un problème hors combat ? ». Si la réponse est « ça tape », c’est un sort.</li>'
                    .'<li>Une capacité de contrôle a un jet de sauvegarde, une durée et une sortie (blesser la cible rompt le charme…).</li>'
                    .'<li>Ne crée pas une capacité « je choisis l’effet au moment du besoin » sans limite.</li>'
                    .'<li>Le passif de classe ne doit pas valoir un sort de 5 '.$pa.' en continu.</li>'
                    .'</ul>'
                    .'<p><strong>À éviter :</strong> une capacité de spé qui inflige ou ajoute des dégâts ; un coût pris dans les '.$pa.' du tour ; un doublon d’une fiche existante ; la même capacité reproposée à un palier plus haut au lieu d’un palier de progression.</p>',
            ],
            [
                'id' => 'exemples',
                'title' => 'Exemples',
                'html' => '<h3>Étalons jouables (capacités de spé)</h3>'
                    .'<ul>'
                    .'<li><strong>Grande foulée</strong> (niveau 1, 1 '.$pa.' depuis la réserve) — tu touches une créature : +3 m de vitesse pendant une heure. Palier 6 : trois créatures. Palier 12 : six créatures, huit heures.</li>'
                    .'<li><strong>Connais ta cible</strong> (niveau 3, 2 '.$pa.' depuis la réserve) — en observant une minute, tu compares une caractéristique ; deux minutes, tu as le chiffre ; dix minutes, un trait ou un état. Rituel possible.</li>'
                    .'<li><strong>Dissipation de la magie</strong> (niveau 6, 3 '.$pa.' depuis la réserve) — met fin aux effets de niveau 6 ou moins sur une cible ; au-dessus, test d’Arcanes. Paliers 12 et 20 : niveau 12, puis 16.</li>'
                    .'</ul>'
                    .'<h3>Étalons jouables (passifs de classe)</h3>'
                    .'<ul>'
                    .'<li><strong>Œil de Crâ</strong> (Crâ) — tes flèches qui visent une créature tirent jusqu’au double de leur portée maximale, avec désavantage au-delà de la portée normale.</li>'
                    .'<li><strong>Tête brûlée</strong> (Iop) — insensible à Effrayé et Terrorisé ; une taille au-dessus pour Empoigner, Bousculer, porter.</li>'
                    .'<li><strong>Retomber sur ses pattes</strong> (Ecaflip) — pas de dégâts de chute jusqu’à 6 m ; jamais À terre après une chute ou une poussée.</li>'
                    .'</ul>'
                    .'<h3>Étalons jouables (capacités de classe)</h3>'
                    .'<ul>'
                    .'<li><strong>Flèche guidée par le Wakfu</strong> (Crâ, niveau 3) — 1 fois par repos court, +1 '.$pa.' depuis la réserve de Wakfu : la flèche ignore la ligne de vue.</li>'
                    .'<li><strong>Pièce truquée</strong> (Ecaflip, niveau 3) — 1 fois par repos court, tu choisis la face de la pièce.</li>'
                    .'</ul>'
                    .'<p>Placer une capacité sur une spé : [[kref:page:creation-specialisations|Création → Spécialisations]] (règle 2.4.6). Catalogue : [[kref:page:bibliotheque-capability|Capacités]].</p>',
            ],
        ],
        'cms_extras' => [],
    ];
};
