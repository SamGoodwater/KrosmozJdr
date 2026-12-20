# Créature, monstre, PNJ, PJ

Trois façades partagent le même corps **`Creature`** (niveau, caractéristiques, PV, PA/PM, sorts liés, capacités, etc.). On ne mélange pas les façades.

| | **Monstre** | **PNJ** | **PJ** (modèle à venir) |
| --- | --- | --- | --- |
| Coquille | `Monster` | `Npc` | (personnage joueur) |
| Corps | `Creature` | `Creature` | `Creature` |
| Niveau + caractéristiques | oui | oui | oui |
| Classe (passif, capacités de classe, **variantes** de sorts) | non | oui | oui |
| Spécialisation (langues, capacités, aptitudes, métiers / savoir-faire…) | non | oui | oui |
| Sorts | catégorie **créature**, **sans** variantes de classe ; kit court | sorts de **classe** (variantes du grimoire) | idem PNJ |
| Capacités / aptitudes | possibles | via classe + spe | via classe + spe |
| Traits | oui (catalogue) | possibles | possibles |
| Équipements / panoplie | **très rare** | oui (kit porté) | oui |
| Ressources / consommables | **très rare** | oui | oui |

## Ce qui est partagé

Tout ce qui vit sur **`Creature`** : niveau, les six caracs et dérivés (PV, CA, initiative…), hostilité éventuelle, liaisons sorts / capacités / traits, et — si on l’utilise — stuff ou butin.

Calibrage commun : gabarit [5.1.2](../../../private/game/rules/5-Ressources-et-equilibrage/5.1-ressources-mj/5.1.2-creation-de-pnj-et-monstres.md), chartes créature.

## Monstre

Fiche Full : même `CreatureSheetHeader` (image sur 3 lignes ; niveau, nom et race en ligne ; taille en mot-clé, lieu, hostilité ; description). Pas d’histoire.

Rencontre. Pas de classe ni de spécialisation.

- Sorts de **créature** (pas de variantes d’emplacement de classe) : repères souples selon la puissance — voir [sorts-depuis-fiche.md](./sorts-depuis-fiche.md). Fiche Full : mêmes grilles carrées que le PNJ (`CreatureGrimoireRead`), sans toggle ni variantes, y compris une grille d’aptitudes. Clic : menu avec **Voir la fiche**. Dernier slot **Ajouter** si la fiche est éditable (`PATCH` JSON, sans recharger). Langues et traits sont dans le bloc Maîtrises (`CreatureMasteriesRead`), avec ajout depuis la bibliothèque si la fiche est éditable.
- Capacités et aptitudes, liées à la créature (`capability_creature`, `aptitude_creature`).
- Traits du catalogue (souvent 0–2, parfois plus s’ils collent).
- Équipement / ressource / conso : exceptionnel (boss unique, quête).

## PNJ

Personnage du récit. Structure proche d’un PJ. La fiche Full ouvre sur `CreatureSheetHeader` : image sur 3 lignes, niveau puis nom, puis classe, spécialisation et style sur la même ligne, détails (taille libre, poids, âge, lieu), description, puis histoire repliable. Une valeur indéterminée s’affiche `-`.

- **Classe** → passif, capacités de classe, grimoire avec **variantes** de sorts.
- **Spécialisation** → langues, capacités, aptitudes, métiers / savoir-faire, compétences…
  - La carrière (`npcs.career`) est la source unique des décisions des niveaux 1 à 20 : style au niveau 3, choix de palier (menus `offers` des fiches jouables), points de caractéristique, et les ajustements (ajouts, retraits, bonus ou total forcé). En édition, le style se choisit dans le profil, à côté de la classe et de la spécialisation. Une fois choisi, les menus de capacités, aptitudes, maîtrises et outils ne gardent que le commun et ce style. Les vues Full, Minimal, Line et le PDF affichent le style à côté de la spécialisation. Le niveau de la créature n’allume que ce qui est atteint. `NpcCareerResolver` calcule la fiche ; `NpcCareerApplier` projette sorts, langues, traits et scores. La validation du barème est dans `UpdateNpcRequest` et au changement de classe / spé en masse (`NpcCareerPreparer`). La lecture expose `career_sheet` : les noms suivent `visibleToUser`, y compris pour un invité. Le JSON brut `career` n’est renvoyé qu’à l’édition. Le catalogue `format=entities` inclut aussi `career_sheet`. Les filtres classe / spécialisation de l’index et de la table ne listent que les fiches visibles. Changer la classe ou la spécialisation en édition recharge les menus (`GET …/career-progression`). Un `creature_id` déjà lié à un autre PNJ est refusé.
- **Maîtrises** (fiche Full) : un seul bloc `CreatureMasteriesRead` regroupe langues, traits, outils, instruments, jeux, métiers et les textes de maîtrise hors compétences et sauvegardes. Chaque groupe a un sous-titre, puis les noms en badges légers. Les langues de classe sont imposées (Sram : argot des brigandins). La spécialisation ouvre autant de slots de langue et de métier que le palier propose, avec les restrictions du texte (liste nommée, ancienne, vivante…). Un slot imposé n’offre pas de choix. Les paliers pas encore atteints restent visibles et grisés : on peut choisir d’avance. Sur une fiche éditable, on ajoute une langue ou un trait via la bibliothèque, un outil / jeu / instrument / métier en texte libre, ou une catégorie personnalisée. Un personnage peut dépasser 6 métiers : l’ajout reste possible, les badges passent au rouge. Les modifications passent par `PATCH …/masteries` (JSON). Compétences et sauvegardes restent dans leur bloc habituel.
- **Sorts, capacités et aptitudes** (fiche Full) : grilles de tuiles carrées assez grandes, nom sous l’icône (`SpellViewSquare`, `CapabilityViewSquare`, `AptitudeViewSquare`). Chaque tuile indique l’origine : **Classe**, **Spécialisation**, **Équipement** (pièce portée) ou **Manuel**. Les sorts et capacités de classe / spécialisation occupent les premiers slots ; les ajouts manuels puis ceux d’équipement suivent, avec une teinte un peu différente. Les aptitudes de spécialisation sont sous les capacités ; un ajout manuel y apparaît ensuite, marqué **Manuel**. Un survol ouvre la vue minimale ; un clic ouvre la liste des autres variantes (même idée qu’un emplacement du paperdoll). Le dernier slot des grilles sorts, capacités et aptitudes est **Ajouter** (bibliothèque du type correspondant, sélection multiple, états brouillon / auto / jouable précochés). Un toggle **Tous les sorts de classe** / **Toutes les capacités** / **Toutes les aptitudes** montre aussi les paliers pas encore atteints : tuiles grisées et un peu transparentes, variante ou choix de spécialisation possibles d’avance. Ces choix restent dans la carrière et s’allument quand le PNJ atteint le niveau. Les modifications passent par la carrière (`PATCH …/grimoire`, JSON, sans recharger la fiche). Un sort JDR sans icône reprend celle du sort Dofus du même nom.
- **Inventaire** (un seul bloc UI) : **paperdoll** (silhouette de classe femelle par défaut, bascule F/M, ombre grise CSS ; image monstre pour les bestiaires) avec emplacements carrés autour d’une silhouette plus grande, qui peut passer sous les cases (1 objet / emplacement, 2 anneaux, 6 Dofus ou trophées ; monture et familier visibles, encore en cours de développement) + **grille à onglets** à droite dès la largeur tablette (**Équipement**, **Consommables**, **Ressources**), 8 colonnes, cases vides jusqu’au bas du paperdoll. En dessous, paperdoll et grille s’empilent et se centrent ; s’il manque un peu de largeur, ils se réduisent. Le dernier slot de la grille est **Ajouter** : la bibliothèque s’ouvre avec le type de l’onglet déjà coché (équipements, consommables ou ressources), et les états brouillon, auto et jouable déjà cochés. Panoplies liées en vue carré sous le paperdoll : set complet en couleur avec pastille ; set incomplet encore sans palier grisé ; set incomplet dont un palier est atteint reste en couleur. Un emplacement vide ouvre les pièces compatibles de l’inventaire (vue carré), ou une case « aucun ». Glisser-déposer : une pièce de l’inventaire vers son emplacement pour l’équiper (les emplacements compatibles se mettent en avant), une pièce portée vers la grille pour la déséquiper. Un équipement dont le niveau dépasse celui de la créature a un fond rouge. Consommables et ressources restent utilisables à tout niveau : le niveau bloque la fabrication ou la récolte, pas l’usage. Les mutations d’inventaire répondent en JSON : la fiche se met à jour sans rechargement. L’instantané ne renvoie que les pièces, consommables, ressources et panoplies visibles. Les totaux d’équipement affichent les caractéristiques (icône + nom), puis les traits, capacités, sorts, textes et effets particuliers accordés par les pièces portées. Les sorts et capacités d’équipement apparaissent aussi dans les grilles du grimoire, marqués **Équipement**. La bibliothèque accepte équipements, consommables, ressources, et panoplies pour un PNJ (types, états, recherche, filtres, grille minimale dépliable, scroll infini) ; pour un consommable ou une ressource, une quantité est demandée. Tuiles en vue carré (`EntityViewSquare`, `PanoplyViewSquare`). Pivot `creature_item` : `quantity`, `equipped`, `slot`, `slot_index`. Déséquiper décoche la pièce sans la retirer. Clic droit : équiper / déséquiper, consommer (moteur d’effets plus tard), voir la fiche, voir la panoplie, modifier la quantité (`PATCH …/items/{item}/quantity`), jeter. Associer une panoplie (`PATCH …/panoplies`) pose et équipe ses pièces (`NpcPanoplyEquipper` / `CreatureEquipmentKit`). Un set dont toutes les pièces portables sont portées se lie tout seul et affiche **Complet** ; un set déjà associé reste lié s’il devient incomplet. Ses paliers de bonus s’ajoutent aux totaux runtime dès que le nombre de pièces portées atteint le palier, même si le set n’est pas entier. Ressources PNJ : `PATCH …/resources` (quantité entière) ; butin monstre inchangé (`quantity` ndX, `drop_rate`).
- Niveau + caractéristiques (mêmes briques qu’un monstre). Sur la fiche Full, **Généralité** remplace le bloc Combat et ajoute le bonus de maîtrise. Les scores sont des cases bordées : icône et modificateur en grand, nom en dessous avec la valeur entre parenthèses, puis sauvegarde et DD plus lisibles. Sur un écran étroit, ces cases passent à la ligne. Le bloc Généralité se réduit pour rester dans la page. Une demi-lune en haut à droite de la sauvegarde marque la maîtrise. Icône, valeur et nom sont centrés dans les cases. Les résistances, les dommages et le contrôle reprennent les groupes habituels, avec le palier entre parenthèses, contenu centré. Les compétences sont une liste par caractéristique : bonus, jeton de maîtrise ou d’expertise, valeur passive entre parenthèses. La légende est à l’opposé du titre. Elles peuvent passer à la ligne. Le bloc Généralité montre les PV en grand (actuel / max), les PV temporaires et le bouclier, puis PA au-dessus de PM. À côté, la réserve de Wakfu (un peu plus haute, avec le compteur de PA d’une unité) puis le bonus de touche, plus petit que PA et PM. Wakfu + touche ont la même hauteur que PA + PM. Ini, PO, Invoc et maîtrise restent en dessous. Chaque case place l’icône et la valeur côte à côte, le nom en dessous. Ces valeurs de séance se règlent au clic. Cliquer une unité de Wakfu remet les PA de Wakfu au maximum. Tant qu’un champ n’est pas écarté dans l’éditeur, l’enregistrement réécrit la valeur de carrière. Un écart (`npcs.stat_overrides`) n’est plus recouvert.

On ne remplit pas tout le grimoire pour un aubergiste : on pose la structure, on équipe ce que la scène demande. Les sorts restent des sorts de **classe**, jamais le kit bestiaire.

## PJ

Même logique que le PNJ (classe + spe + stuff + caracs). Le modèle dédié n’est pas encore en base : bien faire les PNJ aujourd’hui, c’est déjà tracer le chemin des PJ.

## Sorts : ne pas confondre

| | Classe (PJ / PNJ) | Créature (monstre / invocation) |
| --- | --- | --- |
| Variantes d’emplacement | oui | non |
| Budget | kit large (~30–32) | kit court (1–4) |
| Catégorie | `0` classe | `1` créature |
| Stockage | `npc_spell` (choix par emplacement `breed_spell`) | `creature_spell` |

### Grimoire PNJ (`npc_spell`)

- La grille des choix / variantes vit sur **`breed_spell`** (`character_level`, `slot_index`, `choice_order`).
- Le PNJ enregistre **une variante choisie par emplacement** dans la carrière. La projection active réécrit `npc_spell` (`npc_id`, `spell_id`, `character_level`, `slot_index`), unicité `(npc_id, character_level, slot_index)`.
- Sync : `NpcCareerApplier` ; `PATCH entities.npcs.updateSpells` accepte encore `spells[]` ou `slots[]` et les range dans la carrière. Depuis la fiche Full, `PATCH entities.npcs.updateGrimoire` change une variante, ajoute ou retire un sort / une capacité, toujours via la carrière.
- Un sort de créature ajouté dans le sac du niveau est projeté dans `creature_spell`. Il ne prend pas un emplacement du grimoire. Sur la fiche Full, ces ajouts apparaissent après les sorts de classe.
- Un aubergiste n’a souvent qu’un ou deux emplacements remplis : les autres restent vides.

Détail création : atelier Création (Sorts, Monstres, PNJ) · `resources/ia/creation-guides/`.
