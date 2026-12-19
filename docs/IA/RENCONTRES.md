# Rencontres et PNJ (à la demande)

Monstres, sorts de créature et PNJ ne se génèrent **pas** en masse au départ. On les crée quand un scénario en a besoin : moins cher, relecture d’une fiche à la fois.

## Paquet monstre + sorts

Un monstre JDR n’est pas une créature Dofus + 8 sorts importés. C’est **une fiche + un kit court** (on reprend les sorts Dofus utiles, on simplifie).

Repères souples (peu puissant = sbire, etc.). Boss ≈ 4 = plafond, pas un minimum. Invocation rare (simplicité MJ).

| Puissance | Repère | Composition typique |
| --- | --- | --- |
| Peu puissant / sbire | 1–2 | 1 dégât ± 1 autre (placement / entrave) |
| Normal / standard | 2 | 1 dégât + 1 autre |
| Puissant / élite | ~3 | 1–2 attaques + 1–2 autres |
| Boss | plafond ≈ 4 | distance + càc + (buff ou entrave) + placement |

À générer **dans le même appel** (les **stats** du monstre restent figées par défaut, voir les réglages IA) :

- les sorts-créature du plafond ci-dessus ;
- loot simple si besoin.

Les sorts doivent coller aux caracs déjà présentes (Terre ↔ Force, peu de sorts, budget PA). Deux appels séparés recréent l’aberration « sorts Terre / Force 0 ». Pour laisser l’IA retoucher une carac, l’ajouter dans les exceptions de l’admin IA (`writable_characteristics`).

**Socle few-shot** : invocations de classe `playable` (`jdr:summon:…`) = 1 créature fragile + **1** sort. Bestiaire Incarnam / Amakna (`jdr:bestiary:…`) = en **brouillon** (à valider plus tard) ; PA/PM Dofus, kit court, traits. Pour les few-shot IA, préférer les invocations playable tant que le bestiaire n’est pas publié. Guide : [CREATION.md](./CREATION.md) + `resources/ia/creation-guides/spell.php`.

### Données

- Monstre = coquille `Monster` + stats sur `Creature`.
- Liaison : `creature_spell` (`Creature::spells()`).
- Les sorts créés ici sont des **sorts de créature**, pas des sorts de classe (Iop, Cra…).

Flux :

1. Brief MJ (« chef Bouftou niveau 10 ») → Laravel : fiche source + **gabarit 5.1.2** (`NpcStatGabarit`, rôle ennemi, injecté dans `extraContext`) + stats figées de la créature + `example_ids`.
2. Un JSON `{ monster, spells: [ … ] }` : le monstre ne porte que les clés `writable` ; les sorts-créature sont le delta.
3. Créer les `Spell` et poser le `Monster` / `Creature` en `auto` (`auto_update=false`), lier le pivot.
4. Relire **le paquet**, pas quatre fiches orphelines.

Commande : `php artisan ia:convert encounter --id=12` (alias `ia:convert-encounter`) ou `--official-id=jdr:bestiary:…`. UI : icône **Sources** → volet Conversion IA (admin).

Plus tard : réutiliser un sort `playable` déjà collé (« même crachat que le Bouftou ») au lieu d’en créer un. En v1, créer le kit (1 à 4 selon la puissance) dans le même JSON suffit.

Gabarits : `private/game/rules/5-Ressources-et-equilibrage/5.1-ressources-mj/5.1.2-creation-de-pnj-et-monstres.md` (PV, dégâts, CA par palier, archétypes, boss).

UX : un geste **« Sources »** (même icône que DofusDB) ouvre le modal deux volets. Le volet IA lance la conversion de **cette rencontre** (pas un sort isolé).

## Sorts de classe (hors créature)

Réécriture JDR d’un sort Dofus `raw` :

- **garder** nom, classe, élément, image, fantasy ;
- 1 effet principal + 0–2 secondaires jouables à table (c’est le delta IA) ;
- PA / portée / dés dans les grilles existantes ;
- pas de nouveaux types d’effets hors catalogue.

À faire **au fil de l’eau** (PNJ ou perso), pas un batch de tout le grimoire Dofus. Le mapping d’effets scrap (`SpellEffectsConversionService`, `dofusdb_effect_mappings`) reste la conversion brute ; l’IA propose un `auto` par-dessus (`ia:convert spell`, POST `/api/entities/spells/{id}/ia-convert`).

## PNJ

Le PNJ n’est **pas** un monstre : coquille `Npc` + corps `Creature` + **classe** (passif, capacités, variantes de sorts) + **spécialisation** (langues, capacités, aptitudes, métiers / savoir-faire…) + équipements / panoplie + ressources / conso. Niveau et caractéristiques = mêmes briques que le monstre. Un futur **PJ** reprendra la même logique ; bien faire le PNJ, c’est déjà préparer le PJ.

Le **kit de jeu** (sorts de classe, stuff 1/slot sauf 2 anneaux et 6 Dofus ou trophées, sync d’état coquille → créature) est du code applicatif (`NpcController`, `NpcEquipmentSlotValidator`) — le pipeline IA **réutilise** le même validateur (`NpcSpecialization`).

Contrairement aux objets / sorts / monstres Dofus, **il n’y a rien à figer** : l’IA crée nom, histoire, rôle, stats et kit. Option : partir d’une **page de site** (encyclopédie, wiki, DofusDB) — Laravel en extrait nom / portrait / lore, le modèle complète la fiche JDR. Pas de scrap de masse. `Npc.official_id` sert au seeder (`jdr:npc:incarnam:…`), pas à DofusDB.

La génération IA s’appuie sur ce schéma déjà persisté. Pipeline : `NpcSpecialization` + pré-filtre `NpcKitCatalog` injecté dans le prompt (`extraContext`). POST `/api/entities/npcs/{id}/ia-convert`, `ia:convert npc`. Détail des champs : [CHAMPS.md](./CHAMPS.md).

**Socle few-shot** : 5 PNJ `playable` d’Incarnam (`jdr:npc:incarnam:ganymede` … `fouduglen`) — classe + spe + kit. Pré-filtre : `NpcKitCatalog` / `php artisan ia:npc-kit-catalog` (objets playable, **classes et spés hors archive**, sorts playable groupés par classe `spells_by_breed`, gabarit 5.1.2). Ids few-shot résolus au runtime, pas dans `generation.json`.

Paquet :

```json
{
  "npc": { "concept": "…", "breed_id": 1, "specialization_id": 4, "level": 8 },
  "stats": { },
  "item_ids": [412, 880],
  "spell_ids": [55, 56, 90]
}
```

- **Objets** : toujours des `id` du pré-filtre `playable`, presque jamais d’invention.
- **Classe / spé** : ids des listes compactes (draft / auto acceptés). L’IA ne compose pas un kit de capacités ; elle choisit une fiche `specialization_id`.
- **Sorts de classe** : ids `playable` de `spells_by_breed` pour la classe **choisie dans le JSON**, même si la fiche source n’avait pas de `breed_id`. Pas d’invention de sort. Le filtre `specialization_spell` n’est pas encore appliqué.
- **Nom** : consigne calembour façon Dofus + `concept` collé au rôle / classe / voie ; pas de validateur texte.
- Validateur : ids d’objets et de sorts dans le pré-filtre, **classe et spé existantes** (hors archive, pas forcément playable), **un item par slot** (`NpcEquipmentSlotValidator`), PV dans la bande et PA ±1 du gabarit 5.1.2. **Pas** (encore) de rejet voie ↔ Force. Les stats omises sont **complétées** par `NpcStatGabarit` ; si la carac de voie est omise, elle est déduite de l’élément dominant des sorts.

Sans grille d’objets `playable`, ne pas lancer la génération de PNJ.

## Ce que le MJ fournit

Un brief court suffit : rôle, niveau, ton, lieu optionnel.

Exemples : « garde Iop d’Astrub, niveau 8, brutal, pas un boss » ; « chef Bouftou niveau 10 pour la fin de scène ».

Laravel complète gabarit + listes de classes / spés / sorts / objets (+ extrait de page si fourni). Le modèle **crée** nom / story / comportement et choisit dans les listes. Sur un monstre Dofus, le nom et la race restent ceux de la source.
