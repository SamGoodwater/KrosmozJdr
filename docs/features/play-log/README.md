# Journal de table

Le journal de table est un panneau latéral façon chat. Il garde les messages et les jets, pour un compte ou pour un scénario.

## Qui voit quoi

Un invité n’a pas de journal enregistré. Connecté, sans scénario choisi, on écrit dans son journal personnel. Un scénario n’ouvre le journal partagé qu’au créateur, aux membres du scénario, et aux administrateurs. Un scénario seulement public ne suffit pas.

Sur une fiche de PNJ ou de monstre, le sélecteur reprend un scénario lié s’il est accessible. Le choix du journal se fait dans les paramètres, à côté de l’épingle. Les couleurs, le mode de jet et le locuteur suivent ce journal.

Un message privé (`/mp` ou `/mj`) n’apparaît que pour l’auteur, le destinataire, et un administrateur.

## Jets et commandes

On tape un message, ou `/r 1d20+5` (aussi `/roll`). Les badges Normal, Avantage ou Désavantage sont dans l’en-tête. En avantage, deux lancers, on garde le meilleur total ; en désavantage, le pire. Les drapeaux peuvent se placer n’importe où après `/r` : `-a` pour l’avantage, `-d` ou `-b` pour le désavantage. Ils priment sur les badges.

`/r 1d20 -mp @Nom` lance un jet privé vers un membre. `/r 1d20 -mj` le lance vers le meneur. `/mp @Nom message` écrit en privé à un membre. `/mj message` écrit au créateur du scénario. Hors scénario, ces commandes privées sont refusées.

Sur la fiche Full, un double-clic lance le jet : modificateur de caractéristique, sauvegarde, compétence, initiative, touche, jet contre la mort. Le serveur relit le bonus de la fiche. Le DD, la CA et le Wakfu ne se lancent pas ici. Dans le journal d’un scénario, ce jet n’est accepté que si l’on peut déjà parler au nom de la créature (attribution, ou meneur pour une créature liée). Sans scénario, une fiche lisible suffit. Relancer un jet incarné suit la même règle.

Un jet contre la mort note ensuite la fiche : un succès allume un cœur, un échec un crâne. Un 1 naturel compte pour deux échecs. Un 20 naturel rend 1 PV et remet le compteur à zéro.

Dans le panneau Santé, un lancer de dés (dégâts, soin, bouclier, PV temporaires) et un lancer de dés de vie partent aussi dans le journal. Le serveur lance la formule ; le total appliqué est celui du journal.

Clic droit : modifier un texte, ou relancer un jet. La relance crée une nouvelle ligne.

Les autres personnes du même scénario voient les nouveaux messages tant que le panneau est ouvert (rafraîchissement toutes les 3 secondes).

## Incarnation et attribution

Sous la saisie, **Publier en tant que** permet de parler en son nom, ou au nom d’un PNJ ou d’un monstre. Le sélecteur montre le portrait : avatar du compte, image de fiche, ou logo de classe si le PNJ n’a pas d’image. Un joueur ne voit que les créatures qui lui sont attribuées. Un meneur voit toutes celles liées au scénario.

Sur la fiche Full, le menu d’options propose **M’attribuer**, **Attribuer à** (meneur) et le retrait. Sans scénario actif, ces actions restent masquées.

## Apparence

Les bulles suivent le chat classique : avatar, nom, heure. Chaque journal a ses couleurs : une teinte par défaut, et une teinte pour soi ou pour chaque PNJ ou monstre que l’on peut incarner. Le fond des bulles reste léger, avec un dégradé plus transparent et un peu de flou.

Un jet tient sur une ligne : icône, nom, total. La formule, le détail des dés et l’avantage apparaissent au survol. Le cadre `border-glass-xs` reprend la couleur de la caractéristique, ou celle de l’élément quand le jet en a une.

Le panneau reprend l’image de fond du site et ses voiles, cadrés à droite, avec le même flou. Non épinglé, il est plus transparent, avec le flou du verre. Le bord gauche suit `border-glass-md` sur toute la hauteur.

Le bord gauche du panneau se tire pour changer la largeur. La zone de saisie se redimensionne en hauteur.

**Alt+J** ouvre ou ferme le journal. **Alt+T** place le curseur dans la saisie. **Alt+R** prépare `/r `.

## Épinglage

Non épinglé, le panneau passe par-dessus la page. Épinglé, le contenu se décale de la largeur du panneau. L’ouverture, l’épingle et la largeur restent en mémoire locale.
