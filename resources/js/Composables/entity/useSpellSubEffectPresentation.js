/**
 * Présentation unifiée des sous-effets (journal + chips table).
 *
 * @see docs/features/effects/README.md
 */

import { toDisplayLabel } from "@/Utils/dofus/dofusHyperlinkText";

/** @typedef {'large'|'compact'|'line'|'minimal'} SubEffectLayout */

/**
 * Abréviation de portée (scope pivot) affichée en tête de ligne.
 *
 * @param {string|null|undefined} scope
 * @returns {string|null}
 */
export function subEffectScopeAbbrev(scope) {
    const s = scope != null ? String(scope).trim() : "";
    if (s === "combat") {
        return "cbt";
    }
    if (s === "out_of_combat") {
        return "hors-cbt";
    }
    return null;
}

/**
 * @param {SubEffectLayout} layout
 * @returns {boolean}
 */
export function subEffectCritShowsWord(layout) {
    return layout === "large" || layout === "compact";
}

/**
 * @param {string|null|undefined} slug
 * @returns {string}
 */
export function normalizeSubEffectSlug(slug) {
    return slug != null ? String(slug).trim().toLowerCase() : "";
}

/**
 * Slug d’action aligné sur {@link SpellSubEffectActionPresentation} (legacy damage/heal…).
 *
 * @param {string|null|undefined} slug
 * @returns {string}
 */
export function resolvePresentationActionSlug(slug) {
    const s = normalizeSubEffectSlug(slug);
    if (s === "damage") {
        return "frapper";
    }
    if (s === "heal" || s === "heal_percent") {
        return "soigner";
    }
    return s;
}

const ELEMENT_CHARACTERISTIC_TO_PRIMARY = Object.freeze({
    neutral: 0,
    earth: 1,
    fire: 2,
    air: 3,
    water: 4,
    element_wisdom: 5,
    element_vitality: 6,
    fixed_damage_neutral_spell: 0,
    fixed_damage_earth_spell: 1,
    fixed_damage_fire_spell: 2,
    fixed_damage_air_spell: 3,
    fixed_damage_water_spell: 4,
});

/**
 * Les rows d'édition ont parfois seulement `characteristic` (ex. earth) alors que
 * les chips API exposent déjà `element`. On dérive une valeur primaire 0-6 commune.
 *
 * @param {unknown} rawElement
 * @param {unknown} characteristic
 * @returns {number|null}
 */
function resolveElementPrimary(rawElement, characteristic) {
    if (rawElement != null && rawElement !== "" && Number.isFinite(Number(rawElement))) {
        return Number(rawElement);
    }
    const key = characteristic != null ? String(characteristic).trim() : "";
    return Object.prototype.hasOwnProperty.call(ELEMENT_CHARACTERISTIC_TO_PRIMARY, key)
        ? ELEMENT_CHARACTERISTIC_TO_PRIMARY[key]
        : null;
}

/**
 * Badge valeur (formule / nombre affiché).
 *
 * @param {string} text
 * @returns {string}
 */
export function valueBadgeText(text) {
    const t = text != null ? String(text).trim() : "";
    return t;
}

/**
 * Tour de déclenchement (0 = au lancer, 1 = n+1, … 255).
 *
 * @param {unknown} raw
 * @returns {number}
 */
export function normalizeTriggerTurn(raw) {
    if (raw == null || raw === "") {
        return 0;
    }
    const n = Number(raw);
    if (!Number.isFinite(n)) {
        return 0;
    }
    return Math.max(0, Math.min(255, Math.trunc(n)));
}

/**
 * Libellé affichable pour un tour de déclenchement différé.
 *
 * @param {unknown} raw
 * @returns {string|null} null si 0 (au lancer)
 */
export function formatTriggerTurnLabel(raw) {
    const k = normalizeTriggerTurn(raw);
    if (k <= 0) {
        return null;
    }
    if (k === 1) {
        return "Au tour suivant";
    }
    return `Dans ${k} tours`;
}

/**
 * Libellé d’en-tête de groupe Full (inclut « Au lancer »).
 *
 * @param {unknown} raw
 * @returns {string}
 */
export function formatTriggerTurnGroupLabel(raw) {
    const delayed = formatTriggerTurnLabel(raw);
    return delayed ?? "Au lancer";
}

/**
 * Libellé durée à partir d’une formule pivot (définitions) ou chaîne déjà formatée (chips).
 *
 * @param {string|null|undefined} durationFormula
 * @param {string|null|undefined} durationLabel
 * @returns {string}
 */
export function subEffectDurationSegment(durationFormula, durationLabel) {
    const f = durationFormula != null ? String(durationFormula).trim() : "";
    if (f !== "") {
        return f;
    }
    const l = durationLabel != null ? String(durationLabel).trim() : "";
    if (l !== "" && l.toLowerCase() !== "immédiat") {
        return l;
    }
    return "";
}

/**
 * Modèle unique pour le rendu d’une ligne d’action (définition ou chip API).
 *
 * @param {{ source: 'row', row: object, layout: SubEffectLayout, degreeArea?: string|null } | { source: 'chip', chip: object, layout: SubEffectLayout }} input
 * @returns {object}
 */
export function buildUnifiedSubEffectModel(input) {
    const layout = input.layout ?? "large";
    if (input.source === "row") {
        const row = input.row && typeof input.row === "object" ? input.row : {};
        const params =
            row.params && typeof row.params === "object" ? row.params : {};
        const sub = row.sub_effect && typeof row.sub_effect === "object" ? row.sub_effect : {};
        const df = row.duration_formula;
        const cellsF =
            typeof params.cells_formula === "string" && params.cells_formula.trim() !== ""
                ? params.cells_formula.trim()
                : "";
        const valueDisplay = formatPivotRowValue(row);
        const slugNorm = normalizeSubEffectSlug(sub.slug);
        const moveCells =
            cellsF !== ""
                ? cellsF
                : slugNorm === "déplacer" && String(valueDisplay).trim() !== ""
                  ? String(valueDisplay).trim()
                  : "";
        const characteristic =
            typeof params.characteristic === "string" && params.characteristic.trim() !== ""
                ? params.characteristic.trim()
                : null;
        const triggerTurn = normalizeTriggerTurn(
            row.trigger_turn != null ? row.trigger_turn : params.trigger_turn,
        );
        return {
            layout,
            actionSlug: normalizeSubEffectSlug(sub.slug),
            critOnly: Boolean(row.crit_only),
            triggerTurn,
            scope: row.scope ?? null,
            area:
                input.degreeArea != null && String(input.degreeArea).trim() !== ""
                    ? String(input.degreeArea).trim()
                    : null,
            valueDisplay,
            valueFormula:
                typeof params.value_formula === "string" && params.value_formula.trim() !== ""
                    ? params.value_formula.trim()
                    : null,
            valueFormulaCrit:
                typeof params.value_formula_crit === "string" &&
                params.value_formula_crit.trim() !== ""
                    ? params.value_formula_crit.trim()
                    : null,
            lifeStealFormula:
                typeof params.life_steal_formula === "string" &&
                params.life_steal_formula.trim() !== ""
                    ? params.life_steal_formula.trim()
                    : null,
            characteristic,
            element: resolveElementPrimary(params.element, characteristic),
            durationFormula: typeof df === "string" && df.trim() !== "" ? df.trim() : null,
            durationLabel: null,
            summonMonster:
                row.summon_monster &&
                typeof row.summon_monster === "object" &&
                row.summon_monster.id != null
                    ? row.summon_monster
                    : null,
            condition:
                row.condition && typeof row.condition === "object" && row.condition.id != null
                    ? row.condition
                    : null,
            conditionName:
                typeof params.condition_name === "string" && params.condition_name.trim() !== ""
                    ? toDisplayLabel(params.condition_name)
                    : null,
            cellsFormula: cellsF !== "" ? cellsF : null,
            cellsDisplay: null,
            moveCellsDisplay: moveCells,
            movementKind:
                typeof params.movement_kind === "string" && params.movement_kind.trim() !== ""
                    ? params.movement_kind.trim()
                    : null,
            teleport: Boolean(params.teleport),
            appliesTo:
                typeof params.applies_to === "string" && params.applies_to.trim() !== ""
                    ? params.applies_to.trim()
                    : "targets",
            conditions: Array.isArray(params.conditions) ? params.conditions : [],
            valueRules: Array.isArray(params.value_rules) ? params.value_rules : [],
            valueUpTo: Boolean(params.value_up_to),
            autoBonuses:
                params.auto_bonuses && typeof params.auto_bonuses === "object"
                    ? params.auto_bonuses
                    : null,
            textFallback:
                typeof params.value === "string" && params.value.trim() !== ""
                    ? toDisplayLabel(params.value.trim())
                    : null,
            rawTextValue:
                typeof params.value === "string" && params.value.trim() !== ""
                    ? toDisplayLabel(params.value.trim())
                    : null,
        };
    }

    const chip = input.chip && typeof input.chip === "object" ? input.chip : {};
    const elRaw = chip.element;
    const elNum =
        elRaw != null && elRaw !== "" && Number.isFinite(Number(elRaw)) ? Number(elRaw) : null;
    const rawText = toDisplayLabel(
        chip.value != null && String(chip.value).trim() !== "" ? String(chip.value).trim() : "",
    );
    const vf =
        typeof chip.value_formula === "string" && chip.value_formula.trim() !== ""
            ? chip.value_formula.trim()
            : "";
    const cd =
        typeof chip.cells_display === "string" && chip.cells_display.trim() !== ""
            ? chip.cells_display.trim()
            : "";
    const valueDisplay = vf !== "" ? vf : rawText;
    const slugChip = normalizeSubEffectSlug(chip.action_slug);
    const moveCellsChip =
        cd !== ""
            ? cd
            : slugChip === "déplacer" && String(valueDisplay).trim() !== ""
              ? String(valueDisplay).trim()
              : "";
    return {
        layout,
        actionSlug: normalizeSubEffectSlug(chip.action_slug),
        critOnly: Boolean(chip.crit_only),
        scope: chip.scope ?? null,
        area: chip.area != null && String(chip.area).trim() !== "" ? String(chip.area).trim() : null,
        valueDisplay,
        valueFormula:
            typeof chip.value_formula === "string" && chip.value_formula.trim() !== ""
                ? chip.value_formula.trim()
                : null,
        valueFormulaCrit:
            typeof chip.value_formula_crit === "string" && chip.value_formula_crit.trim() !== ""
                ? chip.value_formula_crit.trim()
                : null,
        lifeStealFormula:
            typeof chip.life_steal_formula === "string" && chip.life_steal_formula.trim() !== ""
                ? chip.life_steal_formula.trim()
                : null,
        characteristic:
            chip.characteristic != null && String(chip.characteristic).trim() !== ""
                ? String(chip.characteristic).trim()
                : null,
        element: elNum,
        durationFormula:
            chip.duration_formula != null && String(chip.duration_formula).trim() !== ""
                ? String(chip.duration_formula).trim()
                : null,
        durationLabel:
            chip.duration_label != null && String(chip.duration_label).trim() !== ""
                ? String(chip.duration_label).trim()
                : null,
        summonMonster:
            chip.summon_monster &&
            typeof chip.summon_monster === "object" &&
            chip.summon_monster.id != null
                ? chip.summon_monster
                : null,
        condition:
            chip.condition_context &&
            typeof chip.condition_context === "object" &&
            chip.condition_context.condition_id != null
                ? {
                      id: chip.condition_context.condition_id,
                      dofusdb_id: chip.condition_context.condition_dofusdb_id ?? null,
                      name:
                          typeof chip.condition_context.condition_name === "string" &&
                          chip.condition_context.condition_name.trim() !== ""
                              ? toDisplayLabel(chip.condition_context.condition_name)
                              : null,
                      icon: null,
                  }
                : null,
        conditionName:
            typeof chip.condition_name === "string" && chip.condition_name.trim() !== ""
                ? toDisplayLabel(chip.condition_name)
                : typeof chip.condition_context?.condition_name === "string" &&
                    chip.condition_context.condition_name.trim() !== ""
                  ? toDisplayLabel(chip.condition_context.condition_name)
                : null,
        cellsFormula: null,
        cellsDisplay: cd !== "" ? cd : null,
        moveCellsDisplay: moveCellsChip,
        movementKind:
            typeof chip.movement_kind === "string" && chip.movement_kind.trim() !== ""
                ? chip.movement_kind.trim()
                : null,
        teleport: Boolean(chip.teleport),
        appliesTo: "targets",
        conditions: [],
        valueRules: [],
        valueUpTo: false,
        triggerTurn: normalizeTriggerTurn(chip.trigger_turn),
        autoBonuses:
            chip.auto_bonuses && typeof chip.auto_bonuses === "object"
                ? chip.auto_bonuses
                : null,
        textFallback: rawText,
        rawTextValue: rawText,
    };
}

/**
 * Valeur affichée sur le pivot (formule, dés, min–max, sinon le montant écrit en `params.value`).
 *
 * Les retraits et bonus de fiche (PA, PM, PO…) stockent souvent le nombre dans `params.value`
 * sans `value_formula`. Sans ce repli, la ligne affiche seulement « en PA ».
 *
 * @param {object} row
 * @returns {string}
 *
 * @example
 * formatPivotRowValue({ params: { characteristic: "pa", value: "1" } }); // "1"
 */
export function formatPivotRowValue(row) {
    const r = row && typeof row === "object" ? row : {};
    const p = r.params && typeof r.params === "object" ? r.params : {};
    const vf = p.value_formula;
    if (typeof vf === "string" && vf.trim() !== "") {
        return vf.trim();
    }
    const dn = r.dice_num;
    const ds = r.dice_side;
    if (dn != null && ds != null) {
        return `${dn}d${ds}`;
    }
    const vmin = r.value_min;
    const vmax = r.value_max;
    if (vmin != null && vmax != null) {
        if (Number(vmin) === Number(vmax)) {
            return String(vmin);
        }
        return `${vmin}–${vmax}`;
    }
    if (vmin != null) {
        return String(vmin);
    }
    const raw = p.value;
    if (typeof raw === "number" && Number.isFinite(raw)) {
        return String(raw);
    }
    if (typeof raw === "string" && raw.trim() !== "") {
        return raw.trim();
    }
    return "";
}
