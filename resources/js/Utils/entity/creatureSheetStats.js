/**
 * Affichage Full des caractéristiques de créature.
 *
 * @description
 * Helpers de lecture pour Généralité, cubes de score, compétences et
 * colonnes élément (résistance + dommages). Les totaux viennent du runtime.
 *
 * @see docs/frontend/entity-views/README.md
 */

import {
    characteristicAtLevel,
    itemBonusAppliesAtLevel,
    levelTableFromRuntime,
    mergeRuntimeIntoViewModel,
    viewModelFromFormulaGroupItem,
} from "@/Composables/entity/useCharacteristicViewModel";
import { truncateFormula } from "@/Composables/entity/creatureLevelSelection";
import { isLevelAwareStatInput } from "@/Utils/Entity/buildCreatureCharacteristicGroups";
import { getByComputedKeyMap, getByDbColumnMap } from "@/Composables/store/useCharacteristicsStore";
import {
    CREATURE_RESISTANCE_PERCENT_FULL_LABELS,
    CREATURE_RESISTANCE_PERCENT_LABELS,
} from "@/Utils/Entity/creatureCharacteristicGroups.manifest";
import { formatSignedModifier } from "@/Utils/Characteristic/signedNormsDisplay";

/** Éléments de résistance / dommages, dans l’ordre d’affichage. */
export const CREATURE_SHEET_ELEMENTS = Object.freeze([
    { id: "neutre", runtimeId: "neutral", label: "Neutre", colorVar: "var(--color-neutral-500)" },
    { id: "terre", runtimeId: "earth", label: "Terre", colorVar: "var(--color-shop-700)" },
    { id: "feu", runtimeId: "fire", label: "Feu", colorVar: "var(--color-error-600)" },
    { id: "air", runtimeId: "air", label: "Air", colorVar: "var(--color-success-600)" },
    { id: "eau", runtimeId: "water", label: "Eau", colorVar: "var(--color-primary-600)" },
]);

/**
 * Palier de résistance relative.
 *
 * Convention règles : -50 faiblesse, -100 vulnérable, +50 résistant, +100 invulnérable.
 * Le jeton affiché est le pourcentage signé.
 *
 * @param {unknown} percent
 * @returns {{ percent: number, code: string, label: string, tone: 'resist'|'weak' }|null}
 *
 * @example
 * resistanceTier(50) // { percent: 50, code: 'R', label: 'Résistant', tone: 'resist' }
 */
export function resistanceTier(percent) {
    const n = Number(percent);
    if (!Number.isFinite(n)) return null;
    const rounded = Math.round(n);
    const code = CREATURE_RESISTANCE_PERCENT_LABELS[rounded];
    if (!code) return null;
    const label = CREATURE_RESISTANCE_PERCENT_FULL_LABELS[rounded] || code;
    return {
        percent: rounded,
        code,
        label,
        tone: rounded > 0 ? "resist" : "weak",
    };
}

/**
 * Pourcentage signé du jeton (`-50%`, `+100%`).
 *
 * @param {unknown} percent
 * @returns {string}
 *
 * @example
 * resistanceTokenText(-50) // '-50%'
 */
export function resistanceTokenText(percent) {
    const tier = resistanceTier(percent);
    if (!tier) return "";
    return `${formatSignedModifier(tier.percent)}%`;
}

/**
 * Total numérique d’une clé runtime, ou null.
 *
 * @param {Object|null} runtime
 * @param {number|string|null} levelEffective
 * @param {string} key
 * @returns {number|null}
 *
 * @example
 * creatureStatTotal(runtime, 4, 'life')
 */
export function creatureStatTotal(runtime, levelEffective, key) {
    const row = characteristicAtLevel(runtime, levelEffective, key);
    const raw = row?.total ?? row?.value;
    if (raw === null || raw === undefined || raw === "") return null;
    const n = Number(raw);
    return Number.isFinite(n) ? n : null;
}

/**
 * Variable runtime au niveau regardé (`levels[].variables`, sinon `variables`).
 *
 * @param {Object|null} runtime
 * @param {number|string|null} levelEffective
 * @param {string} key
 * @returns {number|null}
 *
 * @example
 * creatureRuntimeVariable(runtime, 4, 'athletics_mastery_profile')
 */
export function creatureRuntimeVariable(runtime, levelEffective, key) {
    if (!runtime || !key) return null;
    const levels = Array.isArray(runtime.levels) ? runtime.levels : [];
    if (levels.length > 0 && levelEffective != null && levelEffective !== "") {
        const match = levels.find((entry) => Number(entry.level) === Number(levelEffective));
        const fromLevel = match?.variables?.[key] ?? levels[0]?.variables?.[key];
        if (fromLevel !== null && fromLevel !== undefined && fromLevel !== "") {
            const n = Number(fromLevel);
            return Number.isFinite(n) ? n : null;
        }
    }
    const raw = runtime.variables?.[key];
    if (raw === null || raw === undefined || raw === "") return null;
    const n = Number(raw);
    return Number.isFinite(n) ? n : null;
}

/**
 * Palier de maîtrise 0 / 1 / 2 depuis une variable `*_mastery_profile`.
 *
 * @param {Object|null} runtime
 * @param {number|string|null} levelEffective
 * @param {string} profileKey
 * @returns {0|1|2}
 *
 * @example
 * creatureMasteryTier(runtime, 4, 'save_wisdom_mastery_profile') // 1
 */
export function creatureMasteryTier(runtime, levelEffective, profileKey) {
    const n = creatureRuntimeVariable(runtime, levelEffective, profileKey);
    if (n == null || n <= 0) return 0;
    if (n >= 2) return 2;
    return 1;
}

/**
 * Clé passive d’une compétence (`athletics_creature` → `athletics_passive_creature`).
 *
 * @param {string} skillKey
 * @returns {string}
 *
 * @example
 * skillPassiveKey('perception_creature') // 'perception_passive_creature'
 */
export function skillPassiveKey(skillKey) {
    const key = String(skillKey || "");
    if (!key.endsWith("_creature") || key.endsWith("_passive_creature")) return "";
    return `${key.slice(0, -"_creature".length)}_passive_creature`;
}

/**
 * Variable de palier d’une compétence (`athletics_creature` → `athletics_mastery_profile`).
 *
 * @param {string} skillKey
 * @returns {string}
 *
 * @example
 * skillMasteryProfileKey('stealth_creature') // 'stealth_mastery_profile'
 */
export function skillMasteryProfileKey(skillKey) {
    const key = String(skillKey || "");
    if (!key.endsWith("_creature")) return "";
    return `${key.slice(0, -"_creature".length)}_mastery_profile`;
}

/**
 * Variable de palier d’une sauvegarde (`save_wisdom_creature` → `save_wisdom_mastery_profile`).
 *
 * @param {string} saveKey
 * @returns {string}
 *
 * @example
 * saveMasteryProfileKey('save_strength_creature') // 'save_strength_mastery_profile'
 */
export function saveMasteryProfileKey(saveKey) {
    const key = String(saveKey || "");
    if (!key.startsWith("save_") || !key.endsWith("_creature")) return "";
    return `${key.slice(0, -"_creature".length)}_mastery_profile`;
}

/**
 * Borne un actuel entre 0 et le maximum (ou au-dessus si un pic a été autorisé).
 *
 * @param {unknown} current
 * @param {unknown} max
 * @param {number} [ceiling] - Plafond autorisé, défaut = max
 * @returns {number}
 *
 * @example
 * clampVital(8, 4, 8) // 8
 */
export function clampVital(current, max, ceiling = null) {
    const capBase = Number(max);
    const maxN = Number.isFinite(capBase) ? Math.max(0, Math.round(capBase)) : 0;
    const capRaw = ceiling == null ? maxN : Number(ceiling);
    const cap = Number.isFinite(capRaw) ? Math.max(maxN, Math.round(capRaw)) : maxN;
    if (current === null || current === undefined || current === "") return maxN;
    const cur = Number(current);
    if (!Number.isFinite(cur)) return maxN;
    return Math.max(0, Math.min(cap, Math.round(cur)));
}

/**
 * Borne un réservoir de séance sans maximum de fiche (PV temporaires, bouclier).
 *
 * @param {unknown} current
 * @param {number} [ceiling=999]
 * @returns {number}
 *
 * @example
 * clampPool(null) // 0
 */
export function clampPool(current, ceiling = 999) {
    const capRaw = Number(ceiling);
    const cap = Number.isFinite(capRaw) ? Math.max(0, Math.round(capRaw)) : 999;
    if (current === null || current === undefined || current === "") return 0;
    const cur = Number(current);
    if (!Number.isFinite(cur)) return 0;
    return Math.max(0, Math.min(cap, Math.round(cur)));
}

/**
 * Contributions d’équipement pour l’infobulle.
 *
 * @param {Object|null} runtime
 * @param {number|string|null} levelEffective
 * @param {string} key
 * @returns {Array<{ item_id: number, name: string, quantity: number, amount: number }>}
 */
export function itemContributionsForKey(runtime, levelEffective, key) {
    const lines = runtime?.items?.lines;
    if (!Array.isArray(lines) || !key) return [];
    const short = String(key).replace(/_creature$/, "");
    const out = [];
    for (const line of lines) {
        const bonuses = line?.bonuses && typeof line.bonuses === "object" ? line.bonuses : {};
        let amount = bonuses[short];
        if (amount == null && bonuses[key] != null) amount = bonuses[key];
        if (amount == null || Number(amount) === 0) continue;
        if (!itemBonusAppliesAtLevel(line, levelEffective)) continue;
        out.push({
            item_id: line.item_id,
            name: line.name,
            quantity: line.quantity,
            amount,
        });
    }
    return out;
}

/**
 * View model d’un item de groupe, fusionné avec le runtime du niveau lu.
 *
 * @param {Object} item
 * @param {Object} [options]
 * @param {Object|null} [options.runtime]
 * @param {number|string|null} [options.levelEffective]
 * @param {boolean} [options.showFormulas]
 * @returns {Object}
 *
 * @example
 * creatureFormulaViewModel(item, { runtime, levelEffective: 4 })
 */
export function creatureFormulaViewModel(item, options = {}) {
    const runtime = options.runtime ?? null;
    const levelEffective = options.levelEffective ?? null;
    let vm = viewModelFromFormulaGroupItem(item);
    const key = vm.key;
    const rc = characteristicAtLevel(runtime, levelEffective, key);
    vm = mergeRuntimeIntoViewModel(vm, rc);
    const table = levelTableFromRuntime(runtime, key);
    if (table.length > 0) {
        vm.levelTable = table;
    }
    if (item?.lockSkillDisplay && item.skillName) {
        const total = vm.total ?? vm.rawValue;
        const n = Number(total);
        vm.displayValue = Number.isFinite(n)
            ? formatSignedModifier(n)
            : String(item.value || vm.displayValue || "");
        vm.shortName = item.skillName;
        vm.name = item.skillName;
    } else if (options.showFormulas && vm.totalRaw) {
        vm.displayValue = truncateFormula(vm.totalRaw);
    } else if (vm.total != null && vm.total !== "" && isLevelAwareStatInput(vm.displayValue)) {
        vm.displayValue = String(vm.total);
    }
    vm.itemContributions = itemContributionsForKey(runtime, levelEffective, key);
    return withCriticalThreshold(vm);
}

/**
 * Seuils de dé affichés après le nom : critique `19+`, échec `2-`.
 *
 * @param {Object} vm
 * @returns {Object}
 *
 * @example
 * withCriticalThreshold({ key: "critical_hit", name: "Crit", total: 1 }).name // "Crit : 19+"
 */
export function withCriticalThreshold(vm) {
    const key = String(vm?.key || "");
    const isCrit = key.includes("critical_hit");
    const isFail = key.includes("failure_hit");
    if (!isCrit && !isFail) {
        return vm;
    }
    const bonus = Number(vm.total ?? vm.rawValue);
    if (!Number.isFinite(bonus)) {
        return vm;
    }
    const safeBonus = Math.max(0, bonus);
    const suffix = isCrit ? ` : ${20 - safeBonus}+` : ` : ${1 + safeBonus}-`;
    for (const field of ["name", "mediumName", "shortName"]) {
        const current = vm[field];
        if (typeof current === "string" && current !== "" && !current.endsWith(suffix)) {
            vm[field] = `${current}${suffix}`;
        }
    }
    vm.critDetail = isCrit
        ? `Critique si le dé montre ${20 - safeBonus} ou plus (${20 - safeBonus}+).`
        : `Échec critique si le dé montre ${1 + safeBonus} ou moins (${1 + safeBonus}-).`;
    return vm;
}

/**
 * Définition créature (colonne ou clé calculée), avec repli minimal.
 *
 * @param {string} key
 * @returns {Object}
 */
export function creatureCharacteristicDef(key) {
    const byDb = getByDbColumnMap("creature") || {};
    const byComp = getByComputedKeyMap("creature") || {};
    return byComp[key] || byDb[key] || { key, name: key, short_name: key };
}

/**
 * Item formule minimal pour une clé runtime.
 *
 * @param {string} key
 * @param {string|number|null} value
 * @returns {{ type: string, def: Object, value: string, formulaResolved: string, formulaRaw: string }}
 */
export function creatureFormulaItem(key, value = null) {
    const def = creatureCharacteristicDef(key);
    return {
        type: "formula",
        def: { ...def, key: def.key || key, hide_when_empty: false },
        value: value == null || value === "" ? "—" : String(value),
        formulaResolved: "",
        formulaRaw: "",
    };
}
