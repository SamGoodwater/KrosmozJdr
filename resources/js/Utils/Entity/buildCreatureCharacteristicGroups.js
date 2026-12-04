import { getByDbColumnMap, getByComputedKeyMap } from "@/Composables/store/useCharacteristicsStore";
import {
    getDisplayValue,
    isPoCac,
    PO_CAC_ICON,
} from "@/Composables/entity/useCharacteristicDisplay";
import {
    CREATURE_ABILITY_STAT_DEFS,
    CREATURE_CHARACTERISTIC_COMBAT_COMPUTED_KEYS,
    CREATURE_CHARACTERISTIC_GROUPS,
    CREATURE_CHARACTERISTIC_SUMMARY_COMBAT_KEYS,
    CREATURE_RESISTANCE_PERCENT_FULL_LABELS,
    CREATURE_RESISTANCE_PERCENT_LABELS,
} from "@/Utils/Entity/creatureCharacteristicGroups.manifest";

/**
 * Construit les groupes de caractéristiques pour CharacteristicsCard à partir d'une créature.
 *
 * @param {Object|null} creature - Données de la créature (life, pa, pm, strong, etc.)
 * @param {Object} [options]
 * @param {'summary'|'full'} [options.mode='full'] - summary = mods + combat ; full = tous les groupes
 * @param {Object} [options.byDbColumn]
 * @param {Object} [options.byComputedKey]
 * @param {Object|null} [options.runtime] - resolved-stats : privilégie les totaux runtime
 * @param {number|string|null} [options.levelEffective] - niveau pour formules/tables runtime
 * @returns {Array<{ title: string, kind?: string, characteristics: Array }>}
 *
 * @example
 * buildCreatureCharacteristicGroups(creature, { mode: 'summary', runtime, levelEffective: 12 })
 */
export function buildCreatureCharacteristicGroups(creature, options = {}) {
    if (!creature || typeof creature !== "object") {
        return [];
    }

    const mode = options.mode === "summary" ? "summary" : "full";
    const byDb =
        options?.byDbColumn && typeof options.byDbColumn === "object"
            ? options.byDbColumn
            : getByDbColumnMap("creature");
    const byComp =
        options?.byComputedKey && typeof options.byComputedKey === "object"
            ? options.byComputedKey
            : getByComputedKeyMap("creature");
    const runtime = options.runtime && typeof options.runtime === "object" ? options.runtime : null;
    const levelEffective =
        options.levelEffective != null && options.levelEffective !== ""
            ? options.levelEffective
            : null;

    const getDef = (dbColumn) => byDb[dbColumn] || { key: dbColumn, name: dbColumn, short_name: dbColumn };
    const getCompDef = (key) => byComp[key] || { key, name: key, short_name: key };

    const resolveDbValue = (dbColumn, def) =>
        resolveCreatureDbValue(creature, dbColumn, def || getDef(dbColumn), runtime, levelEffective);

    const makeFormula = (dbColumn, { forceShow = false } = {}) => {
        const def = getDef(dbColumn);
        const value = resolveDbValue(dbColumn, def);
        if (value === null || value === undefined || value === "") {
            if (!forceShow) return null;
        }
        const displayValue = getDisplayValue(
            dbColumn,
            value === null || value === undefined || value === "" ? 0 : value,
            def,
        );
        const poCac = dbColumn === "po" && isPoCac(value);
        const resolvedDef = poCac
            ? {
                  ...def,
                  key: def.key || dbColumn,
                  icon: PO_CAC_ICON,
                  helper: "Corps à corps",
                  hide_when_empty: false,
              }
            : {
                  ...def,
                  key: def.key || dbColumn,
                  ...(forceShow ? { hide_when_empty: false } : {}),
              };
        return {
            type: "formula",
            def: resolvedDef,
            value: poCac ? "" : String(displayValue),
            formulaResolved: "",
            formulaRaw: "",
        };
    };

    const addFormulas = (dbColumns, opts) => dbColumns.map((col) => makeFormula(col, opts)).filter(Boolean);

    const makeComputedFormula = (computedKey, { forceShow = false } = {}) => {
        const def = getCompDef(computedKey);
        const value = resolveComputedCharacteristicValue(
            creature,
            computedKey,
            runtime,
            levelEffective,
        );
        if (value === null || value === undefined || value === "") {
            if (!forceShow) return null;
        }
        const displayValue =
            value === null || value === undefined || value === ""
                ? "—"
                : getDisplayValue(computedKey, value, def);
        return {
            type: "formula",
            def: {
                ...def,
                key: def.key || computedKey,
                hide_when_empty: forceShow ? false : def.hide_when_empty,
            },
            value: String(displayValue),
            formulaResolved: "",
            formulaRaw: "",
        };
    };

    const addComputedFormulas = (keys, opts) =>
        keys.map((key) => makeComputedFormula(key, opts)).filter(Boolean);

    if (mode === "summary") {
        const groups = [];
        const mods = buildModifierItems(creature, getCompDef, runtime, levelEffective);
        if (mods.length > 0) {
            groups.push({ title: "", kind: "modifiers", characteristics: mods });
        }
        const combat = [
            ...addFormulas([...CREATURE_CHARACTERISTIC_SUMMARY_COMBAT_KEYS], { forceShow: true }),
            ...addComputedFormulas([...CREATURE_CHARACTERISTIC_COMBAT_COMPUTED_KEYS], { forceShow: true }),
        ];
        if (combat.length > 0) {
            groups.push({ title: "", kind: "combatSummary", spread: true, characteristics: combat });
        }
        return groups;
    }

    const groups = [];

    for (const groupDef of CREATURE_CHARACTERISTIC_GROUPS) {
        let items = [];
        if (groupDef.kind === "db") {
            items = [
                ...addFormulas([...(groupDef.dbColumns || [])], { forceShow: groupDef.id === "combat" }),
                ...addComputedFormulas([...(groupDef.computedKeys || [])], {
                    forceShow: groupDef.id === "combat",
                }),
            ];
        } else if (groupDef.kind === "abilityStack") {
            items = buildAbilityStackItems(
                creature,
                getDef,
                getCompDef,
                byDb,
                runtime,
                levelEffective,
            );
            if (items.length > 0) {
                groups.push({
                    title: groupDef.title,
                    kind: "abilityStack",
                    spread: Boolean(groupDef.spread),
                    characteristics: items,
                });
            }
            continue;
        } else if (groupDef.kind === "resistances") {
            items = buildResistanceItems(creature, getDef, runtime, levelEffective);
        } else if (groupDef.kind === "damages") {
            items = buildDamageItems(creature, makeFormula, getCompDef, runtime, levelEffective);
        }
        if (items.length > 0) {
            groups.push({
                title: groupDef.title,
                kind: groupDef.kind,
                spread: Boolean(groupDef.spread),
                characteristics: items,
            });
        }
    }

    return groups;
}

/**
 * Saisie créature non numérique (formule `{…}` ou table `{1:3, 6:4}`).
 *
 * @param {unknown} raw
 * @returns {boolean}
 */
export function isLevelAwareStatInput(raw) {
    if (raw === null || raw === undefined) return false;
    const text = String(raw).trim();
    if (text === "" || /^-?\d+(\.\d+)?$/.test(text)) return false;
    return true;
}

/**
 * Résout une valeur colonne : total runtime évalué si la fiche porte une formule/table,
 * sinon total explicite, sinon runtime.
 *
 * @param {Object} creature
 * @param {string} dbColumn
 * @param {Object} def
 * @param {Object|null} runtime
 * @param {number|string|null} [levelEffective]
 * @returns {string|number|null}
 */
export function resolveCreatureDbValue(creature, dbColumn, def, runtime, levelEffective = null) {
    const key = def?.key || `${dbColumn}_creature`;
    const fromRuntime =
        runtimeDisplayValue(runtime, key, levelEffective)
        ?? runtimeDisplayValue(runtime, `${dbColumn}_creature`, levelEffective);

    const raw = creature?.[dbColumn];
    const hasRaw = raw !== null && raw !== undefined && raw !== "";

    // Formule / table en colonne : toujours afficher le total évalué quand le runtime l’a.
    if (hasRaw && isLevelAwareStatInput(raw) && fromRuntime !== null && fromRuntime !== undefined && fromRuntime !== "") {
        return fromRuntime;
    }
    if (hasRaw) return raw;

    return fromRuntime;
}

/**
 * @param {Object|null} runtime
 * @param {string} key
 * @param {number|string|null} [levelEffective]
 * @returns {string|number|null}
 */
function runtimeDisplayValue(runtime, key, levelEffective = null) {
    if (!runtime || !key) return null;
    const levels = runtime.levels;
    if (Array.isArray(levels) && levels.length > 0) {
        const row =
            levelEffective != null && levelEffective !== ""
                ? levels.find((entry) => Number(entry.level) === Number(levelEffective))?.characteristics?.[key]
                : null;
        const fallback = levels[0]?.characteristics?.[key];
        const picked = row || fallback;
        if (picked && picked.total != null && picked.total !== "") return picked.total;
        if (picked && picked.value != null && picked.value !== "") return picked.value;
    }
    const computed = runtime.computed;
    if (computed && typeof computed === "object") {
        const row = computed[key];
        if (row && row.total != null && row.total !== "") return row.total;
        if (row && row.value != null && row.value !== "") return row.value;
        if (typeof row === "number" || typeof row === "string") return row;
    }
    return null;
}

/**
 * Valeur d’une caractéristique calculée (clé métier, ex. wakfu_reserve_creature).
 *
 * @param {Object} creature
 * @param {string} computedKey
 * @param {Object|null} runtime
 * @param {number|string|null} [levelEffective]
 * @returns {string|number|null}
 */
export function resolveComputedCharacteristicValue(
    _creature,
    computedKey,
    runtime,
    levelEffective = null,
) {
    const fromRuntime = runtimeDisplayValue(runtime, computedKey, levelEffective);
    if (fromRuntime != null && fromRuntime !== "") {
        return fromRuntime;
    }
    return null;
}

/**
 * @param {number|string|null|undefined} mod
 * @returns {string}
 */
function formatSignedModifier(mod) {
    if (mod === null || mod === undefined || mod === "") return "—";
    const n = Number(mod);
    if (!Number.isFinite(n)) return String(mod);
    return n >= 0 ? `+${n}` : String(n);
}

function buildModifierItems(_creature, getCompDef, runtime, levelEffective = null) {
    const modifierItems = [];
    for (const { modKey } of CREATURE_ABILITY_STAT_DEFS) {
        const def = getCompDef(modKey);
        const mod = runtimeDisplayValue(runtime, modKey, levelEffective);
        modifierItems.push({
            type: "formula",
            def: { ...def, key: def.key || modKey, hide_when_empty: false },
            value: formatSignedModifier(mod),
            formulaResolved: "",
            formulaRaw: "",
        });
    }
    return modifierItems;
}

/**
 * Colonnes empilées score → modificateur → sauvegarde → DD de sauvegarde.
 *
 * @returns {Array<{ type: 'abilityColumn', stat: string, score: Object, modifier: Object, save: Object, saveDc: Object }>}
 */
function buildAbilityStackItems(
    creature,
    getDef,
    getCompDef,
    byDb,
    runtime,
    levelEffective = null,
) {
    const items = [];

    for (const defRow of CREATURE_ABILITY_STAT_DEFS) {
        const { stat, modKey, saveKey, saveDcKey, saveBonusColumn, saveLabel } = defRow;
        const scoreDef = getDef(stat);
        const scoreRaw = resolveCreatureDbValue(
            creature,
            stat,
            scoreDef,
            runtime,
            levelEffective,
        );
        const scoreVal = scoreRaw !== null && scoreRaw !== undefined && scoreRaw !== "" ? scoreRaw : "—";

        const modDef = getCompDef(modKey);
        const mod = runtimeDisplayValue(runtime, modKey, levelEffective);

        const saveDef =
            byDb[saveBonusColumn] ||
            getCompDef(saveKey) ||
            { key: saveKey, name: `Sauv. ${saveLabel}`, short_name: saveLabel };
        const fromRuntimeSave = runtimeDisplayValue(runtime, saveKey, levelEffective);
        const saveDisplay = fromRuntimeSave != null ? String(fromRuntimeSave) : "—";

        const saveDcDef =
            getCompDef(saveDcKey) ||
            { key: saveDcKey, name: `DD ${saveLabel}`, short_name: `DD ${saveLabel}` };
        const fromRuntimeSaveDc = runtimeDisplayValue(runtime, saveDcKey, levelEffective);
        const saveDcDisplay = fromRuntimeSaveDc != null ? String(fromRuntimeSaveDc) : "—";

        items.push({
            type: "abilityColumn",
            stat,
            score: {
                type: "formula",
                def: { ...scoreDef, key: scoreDef.key || `${stat}_creature`, hide_when_empty: false },
                value: String(scoreVal),
                formulaResolved: "",
                formulaRaw: "",
            },
            modifier: {
                type: "formula",
                def: { ...modDef, key: modDef.key || modKey, hide_when_empty: false },
                value: formatSignedModifier(mod),
                formulaResolved: "",
                formulaRaw: "",
            },
            save: {
                type: "formula",
                def: { ...saveDef, key: saveDef.key || saveKey, short_name: saveLabel, hide_when_empty: false },
                value: saveDisplay,
                formulaResolved: "",
                formulaRaw: "",
            },
            saveDc: {
                type: "formula",
                def: {
                    ...saveDcDef,
                    key: saveDcDef.key || saveDcKey,
                    short_name: saveDcDef.short_name || `DD ${saveLabel}`,
                    hide_when_empty: false,
                },
                value: saveDcDisplay,
                formulaResolved: "",
                formulaRaw: "",
            },
        });
    }
    return items;
}

/**
 * Libellé palier relatif ; null si 0 % / absent / inconnu.
 *
 * @param {unknown} percent
 * @returns {string|null}
 */
export function resistancePercentLabel(percent) {
    if (percent === null || percent === undefined || String(percent) === "") return null;
    const n = Number(percent);
    if (!Number.isFinite(n) || n === 0) return null;
    return CREATURE_RESISTANCE_PERCENT_LABELS[n] ?? `${n}%`;
}

/**
 * Affichage dense fixe + palier % (ex. `2 (R)`, `(R)`, `2`).
 *
 * @param {unknown} fixed
 * @param {unknown} percent
 * @returns {string|null}
 */
export function formatResistanceDisplay(fixed, percent) {
    const hasFixed = fixed !== null && fixed !== undefined && String(fixed) !== "";
    const label = resistancePercentLabel(percent);
    if (!hasFixed && !label) return null;
    if (hasFixed && label) return `${fixed} (${label})`;
    if (hasFixed) return String(fixed);
    return `(${label})`;
}

function buildResistanceItems(creature, getDef, runtime, levelEffective = null) {
    const els = ["neutre", "terre", "feu", "air", "eau"];
    const resItems = [];
    for (const el of els) {
        const fixedDb = `res_fixe_${el}`;
        const percentDb = `res_${el}`;
        const fixedDef = getDef(fixedDb);
        const percentDef = getDef(percentDb);
        const fixed = resolveCreatureDbValue(
            creature,
            fixedDb,
            fixedDef,
            runtime,
            levelEffective,
        );
        const percent = resolveCreatureDbValue(
            creature,
            percentDb,
            percentDef,
            runtime,
            levelEffective,
        );
        const display = formatResistanceDisplay(fixed, percent);
        if (!display) continue;

        const label = resistancePercentLabel(percent);
        const def = fixedDef || percentDef;
        const fixedKey = fixedDef?.key || `${fixedDb}_creature`;
        const percentKey = percentDef?.key || `${percentDb}_creature`;
        const full =
            CREATURE_RESISTANCE_PERCENT_FULL_LABELS[
                Number(percent)
            ] ?? label;
        resItems.push({
            type: "formula",
            // Empêche CharacteristicGroup d’écraser `2 (R)` avec le seul total fixe runtime.
            lockResistanceDisplay: true,
            resistanceFixedKey: fixedKey,
            resistancePercentKey: percentKey,
            resistanceFixedValue: fixed,
            resistancePercentValue: percent,
            def: {
                ...def,
                key: fixedKey,
                hide_when_empty: false,
                helper: label ? `${def.helper || def.name || ""} · ${full}`.trim() : def.helper,
            },
            value: display,
            formulaResolved: "",
            formulaRaw: "",
        });
    }
    return resItems;
}

function buildDamageItems(creature, makeFormula, getCompDef, runtime, _levelEffective = null) {
    const els = ["neutre", "terre", "feu", "air", "eau"];
    const dmgItems = [];
    const touchItem = makeFormula("touch");
    if (touchItem) dmgItems.push(touchItem);
    for (const el of els) {
        const item = makeFormula(`do_fixe_${el}`);
        if (item) dmgItems.push(item);
    }

    // DO mult. : toujours listé (hide_when_empty=false) — colonne + runtime / équipements
    const multiItem =
        makeFormula("do_fixe_multiple", { forceShow: true }) ||
        buildFixedDamageMultipleFallback(creature, getCompDef, runtime);
    if (multiItem) dmgItems.push(multiItem);

    const healItem = makeFormula("heal_bonus", { forceShow: true });
    if (healItem) dmgItems.push(healItem);

    return dmgItems;
}

/**
 * Fallback si la def n’est pas encore indexée par db_column (avant reseed / cache).
 *
 * @param {Object} creature
 * @param {(key: string) => Object} getCompDef
 * @param {Object|null} runtime
 * @returns {{ type: string, def: Object, value: string, formulaResolved: string, formulaRaw: string }|null}
 */
function buildFixedDamageMultipleFallback(creature, getCompDef, runtime) {
    const multiKey = "fixed_damage_multiple_creature";
    const multiFromRuntime = runtimeDisplayValue(runtime, multiKey);
    const aggregated = runtime?.items?.aggregated;
    const fromItems =
        aggregated && typeof aggregated === "object"
            ? (aggregated.fixed_damage_multiple ?? aggregated[multiKey] ?? null)
            : null;
    const multiRaw =
        creature?.do_fixe_multiple ?? creature?.fixed_damage_multiple ?? multiFromRuntime ?? fromItems ?? 0;
    if (multiRaw === null || multiRaw === undefined || multiRaw === "") return null;
    const def = getCompDef(multiKey);
    return {
        type: "formula",
        def: {
            ...def,
            key: def.key || multiKey,
            db_column: def.db_column || "do_fixe_multiple",
            hide_when_empty: false,
        },
        value: String(multiRaw),
        formulaResolved: "",
        formulaRaw: "",
    };
}
