/**
 * Icône, couleur et texte de survol d’un jet du journal.
 *
 * @example
 * playLogRollVisual({ source: "skill", key: "perception_creature" }).icon
 */

import {
    getByCharacteristicKey,
    getByComputedKey,
    getByDbColumn,
} from "@/Composables/store/useCharacteristicsStore";
import { resolveCharacteristicUiColor } from "@/Utils/color/Color";
import { normalizeCharacteristicIcon } from "@/Utils/Entity/characteristicTooltipLabels";

const FALLBACK_ICON = "fa-solid fa-dice-d20";

const SOURCE_VISUAL = Object.freeze({
    death_save: { icon: "fa-solid fa-heart", color: "red", key: "life" },
    health: { icon: "icons/caracteristics/life.webp", color: "red", key: "life" },
    shield: { icon: "icons/caracteristics/shield.webp", color: "sky", key: "shield" },
    temp: { icon: "icons/caracteristics/lifeTemp.webp", color: "red", key: "life" },
    hit_dice: { icon: "fa-solid fa-dice", color: "red", key: "life" },
    initiative: { icon: "icons/caracteristics/initiative.webp", color: null, key: "ini" },
    touch: { icon: "icons/caracteristics/touch.webp", color: null, key: "touch" },
    formula: { icon: FALLBACK_ICON, color: null, key: null },
});

/**
 * @param {string|null|undefined} key
 * @param {string|null|undefined} [entityType]
 * @returns {object|null}
 */
function creatureCharacteristic(key, entityType = null) {
    if (!key) return null;
    return getByDbColumn("creature", key, entityType)
        || getByComputedKey("creature", key)
        || getByCharacteristicKey("creature", key);
}

/**
 * @param {object|null|undefined} payload
 * @param {{ entityType?: string|null }} [options]
 * @returns {{ icon: string, borderColor: string|null }}
 *
 * @example
 * playLogRollVisual({ source: "save", key: "save_strength_creature" })
 */
export function playLogRollVisual(payload, options = {}) {
    const source = String(payload?.source || "formula");
    const fallback = SOURCE_VISUAL[source] || SOURCE_VISUAL.formula;
    const key = payload?.key || fallback.key;
    const def = creatureCharacteristic(key, options.entityType);
    const icon = normalizeCharacteristicIcon(def?.icon) || fallback.icon;
    const elementColor = payload?.element_color || payload?.accent || null;
    const borderColor = resolveCharacteristicUiColor(elementColor)
        || resolveCharacteristicUiColor(def?.color)
        || resolveCharacteristicUiColor(fallback.color)
        || null;

    return { icon, borderColor };
}

/**
 * @param {object|null|undefined} message
 * @returns {string}
 *
 * @example
 * playLogRollHoverText({ payload: { formula: "1d20+3", detail: "14 + 3", total: 17 } })
 */
export function playLogRollHoverText(message) {
    const payload = message?.payload && typeof message.payload === "object" ? message.payload : {};
    const lines = [];
    if (payload.formula) {
        const mode = payload.mode === "advantage"
            ? "Avantage"
            : payload.mode === "disadvantage"
                ? "Désavantage"
                : "";
        lines.push(mode ? `${payload.formula} · ${mode}` : String(payload.formula));
    }
    if (payload.detail) lines.push(String(payload.detail));
    if (payload.mode && payload.mode !== "normal" && Array.isArray(payload.rolls) && payload.rolls.length === 2) {
        lines.push(`${payload.rolls[0].total} / ${payload.rolls[1].total} · gardé ${payload.total}`);
    }
    if (payload.health_sign === -1 && payload.total != null) {
        lines.push(`Dégâts ${payload.total}`);
    }
    return lines.join(" · ");
}
