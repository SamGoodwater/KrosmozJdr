# Dés et formules

Le moteur de formules de dés sert la barre de recherche et l’outil **Lanceur de dés**. Le [journal de table](../play-log/README.md) s’en sert pour les jets persistés (`/r`, fiches).

## Saisie

Toute la chaîne doit être une formule. Caractères acceptés après normalisation : chiffres, `d`, `.`, `[ ]`, `+ - * /`.

| Élément | Exemples |
| --- | --- |
| Dé | `d12`, `3d8` |
| Nombre | `3`, `1.5`, `2,5` |
| Tranche | `[2-6]` |
| Opérateurs | `+` `-` `*` `/` et alias `x` `×` `:` `÷` |

Priorité : `*` `/` avant `+` `-`. Pas de parenthèses, pas de `eval`.

Une tranche entière `[min-max]` s’affiche en dés exacts : chaque valeur est équiprobable. `[2-6]` → `1d5+1` (un `1d4+2` donnerait 3–6). Min / max / moyenne et le lancer utilisent la fourchette réelle.

## Backend

- `App\Services\Jdr\DiceFormulaService` : `analyze()` (min, max, moyenne, équivalents) et `roll()`.
- `App\Services\Jdr\DiceNotationService` : `fromInclusiveRange()` (conversion exacte) et `toDiceNotation()` (approximation d4–d20 pour le scrapping).
- Singletons dans `AppServiceProvider`.
- Plafonds : 64 caractères, 40 dés, 1000 faces, 12 termes. Liste blanche, jamais `eval`.

## Frontend

Miroir JS : `resources/js/Utils/dice/diceParser.js` (`parseDiceFormula`, `rollDiceFormula`).

- Recherche globale : bande `DiceFormulaStrip` sous le champ si un dé, une tranche **ou un opérateur** est reconnu (`50-17`, `1+4*7`). Un nombre seul (`12`) reste une recherche.
- Outil footer : `DiceRollerModal` — raccourcis ndX, texte d’aide, même bande.
- Conversion valeur → dés (barèmes de sorts) : `diceEquivalents.js` + outil **Barèmes de sorts** (`SpellReferenceScalesModal`).
- Lancer : libellé **Valeur :** + résultat + icône ghost (sans contour, ombre au survol, tooltip « Lancer »). Pas de pastille autour du cluster. Historique en mémoire seulement (`formule = valeur`, une opération après l’autre) ; fermer la recherche ou le modal l’efface.

## Dés de vie

Le calculateur (`LifeDiceCalculator` / `lifeDiceCalculator.js`) pose la part des dés. Niveau 1 : maximum du dé. Ensuite : lancer avec relance des 1, ou méthode stable (`d6` = 6, `d8` = 6+1d2, `d10` = 6+1d4, `d12` = 6+1d6). Les PV affichés = part + max(0, mod. Vitalité) × niveau + équipement. Un gain de modificateur de Vitalité est rétroactif : la fiche propose **Recalculer les PV**.

Une créature peut surcharger le dé (`creatures.life_dice`). Sinon un PNJ reprend celui de sa classe, un monstre le premier dé de `life_formula`. Ce dé s’affiche sur la fiche Full à côté de la taille, du poids, de l’âge et du lieu, et sert aux dés de vie. Le catalogue (`api.tables.npcs` / `monsters`, `format=entities`) embarque ces champs pour le modal Full.

## Tests

- `tests/Unit/Services/Jdr/DiceFormulaServiceTest.php`
- `tests/Unit/Services/Jdr/DiceNotationServiceTest.php`
- `tests/Unit/Services/Jdr/LifeDiceCalculatorTest.php`
- `tests/unit/utils/diceParser.test.js`
- `tests/unit/utils/lifeDiceCalculator.test.js`
- `tests/unit/utils/creatureLifeDie.test.js`
