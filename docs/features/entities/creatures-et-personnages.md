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

Rencontre. Pas de classe ni de spécialisation.

- Sorts de **créature** (pas de variantes d’emplacement de classe) : repères souples selon la puissance — voir [sorts-depuis-fiche.md](./sorts-depuis-fiche.md).
- Capacités et, pourquoi pas, aptitudes.
- Traits du catalogue (souvent 0–2, parfois plus s’ils collent).
- Équipement / ressource / conso : exceptionnel (boss unique, quête).

## PNJ

Personnage du récit. Structure proche d’un PJ :

- **Classe** → passif, capacités de classe, grimoire avec **variantes** de sorts.
- **Spécialisation** → langues, capacités, aptitudes, métiers / savoir-faire, compétences…
  - La carrière (`npcs.career`) est la source unique des décisions des niveaux 1 à 20 : style au niveau 3, choix de palier (menus `offers` des fiches jouables), points de caractéristique, et les ajustements (ajouts, retraits, bonus ou total forcé). Le niveau de la créature n’allume que ce qui est atteint. `NpcCareerResolver` calcule la fiche ; `NpcCareerApplier` projette sorts, langues, traits et scores. La validation du barème est dans `UpdateNpcRequest` et au changement de classe / spé en masse (`NpcCareerPreparer`). La lecture expose `career_sheet` : les noms suivent `visibleToUser`, y compris pour un invité. Le JSON brut `career` n’est renvoyé qu’à l’édition. Le catalogue `format=entities` inclut aussi `career_sheet`. Les filtres classe / spécialisation de l’index et de la table ne listent que les fiches visibles. Changer la classe ou la spécialisation en édition recharge les menus (`GET …/career-progression`). Un `creature_id` déjà lié à un autre PNJ est refusé.
- **Kit porté** (un seul bloc UI) : **panoplies** (ensembles liés) → **équipement** (1 objet / emplacement, 2 anneaux) → **consommables**. Associer une panoplie ne remplit pas les slots ; l’action **Équiper** (`POST …/panoplies/{panoply}/equip`, `NpcPanoplyEquipper`) pose les pièces portables et conserve les objets hors set sur les emplacements non couverts.
- Niveau + caractéristiques (mêmes briques qu’un monstre). Tant qu’un champ n’est pas écarté dans l’éditeur, l’enregistrement réécrit la valeur de carrière. Un écart (`npcs.stat_overrides`) n’est plus recouvert.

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
- Sync : `NpcCareerApplier` ; `PATCH entities.npcs.updateSpells` accepte encore `spells[]` ou `slots[]` et les range dans la carrière.
- Un sort de créature ajouté dans le sac du niveau est projeté dans `creature_spell`. Il ne prend pas un emplacement du grimoire.
- Un aubergiste n’a souvent qu’un ou deux emplacements remplis : les autres restent vides.

Détail création : atelier Création (Sorts, Monstres, PNJ) · `resources/ia/creation-guides/`.
