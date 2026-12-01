/**
 * Butin des créatures : lecture de `drop_rate` (pourcentage ou dé) et de `quantity` (ndX).
 *
 * @example
 * formatCreatureDropRate("25") // { percent: 25, dice: "1 sur d4", label: "25 %" }
 * formatCreatureDropRate("1d20") // { percent: 5, dice: "1 sur d20", label: "5 %" }
 * formatCreatureDropRate("15") // { percent: 15, dice: "d100 ≤ 15", label: "15 %" }
 */

const STANDARD_DICE = Object.freeze([2, 4, 6, 8, 10, 12, 20, 100]);

/**
 * @param {number} percent
 * @returns {string}
 */
function percentToDice(percent) {
    for (const faces of STANDARD_DICE) {
        if (Math.abs(100 / faces - percent) < 0.001) {
            return `1 sur d${faces}`;
        }
    }
    return `d100 ≤ ${Number.isInteger(percent) ? percent : percent.toFixed(1)}`;
}

/**
 * @param {number} percent
 * @returns {string}
 */
function formatPercent(percent) {
    const rounded = Math.round(percent * 10) / 10;
    return `${String(rounded).replace(".", ",")} %`;
}

/**
 * @param {string|number|null|undefined} raw - `15`, `15%`, `0.5`, `1d20`, `d4`
 * @returns {{ percent: number|null, dice: string, label: string, raw: string }|null}
 */
export function formatCreatureDropRate(raw) {
    if (raw === null || raw === undefined) return null;
    const s = String(raw).trim().toLowerCase().replace(",", ".");
    if (s === "") return null;

    const dice = s.match(/^1?d(\d+)$/);
    if (dice) {
        const faces = Number(dice[1]);
        if (faces <= 0) return null;
        const percent = 100 / faces;
        return { percent, dice: `1 sur d${faces}`, label: formatPercent(percent), raw: String(raw) };
    }

    const num = s.match(/^(\d+(?:\.\d+)?)\s*%?$/);
    if (num) {
        const percent = Number(num[1]);
        if (!Number.isFinite(percent) || percent <= 0 || percent > 100) return null;
        return { percent, dice: percentToDice(percent), label: formatPercent(percent), raw: String(raw) };
    }

    return { percent: null, dice: String(raw), label: String(raw), raw: String(raw) };
}

/**
 * Quantité de butin : `1` masqué, entier > 1 → `×3`, notation ndX conservée → `×1d3`.
 *
 * @param {string|number|null|undefined} raw
 * @returns {string}
 */
export function formatCreatureDropQuantity(raw) {
    if (raw === null || raw === undefined) return "";
    const s = String(raw).trim();
    if (s === "" || s === "1") return "";
    return `×${s}`;
}

/** Quantité ndX : entier positif ou dé (`1d3`, `2d4+1`). */
export const CREATURE_DROP_QUANTITY_PATTERN = /^(\d+|\d*d\d+([+-]\d+)?)$/i;

/** Chance de drop : pourcentage (`15`, `12.5`) ou dé (`1d20`, `d4`). */
export const CREATURE_DROP_RATE_PATTERN = /^(\d+(\.\d+)?%?|1?d\d+)$/i;
