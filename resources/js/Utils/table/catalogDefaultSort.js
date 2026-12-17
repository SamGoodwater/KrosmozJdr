/**
 * Tri catalogue par défaut : état (Jouable → Brut), niveau croissant, nom A–Z.
 *
 * @example
 * catalogDefaultSortFromColumns([
 *   { key: "state", sort: { enabled: true } },
 *   { key: "level", sort: { enabled: true } },
 *   { key: "name", sort: { enabled: true } },
 * ])
 * // [
 * //   { id: "state", field: "state", dir: "asc" },
 * //   { id: "level", field: "level", dir: "asc" },
 * //   { id: "name", field: "name", dir: "asc" },
 * // ]
 */

const LEVEL_KEYS = ["level", "creature_level"];
const NAME_KEYS = ["name", "creature_name"];

/**
 * @param {Array<{ key?: string, sort?: { enabled?: boolean, field?: string } }>} columns
 * @returns {{ id: string, field: string, dir: "asc" }[]}
 */
export function catalogDefaultSortFromColumns(columns) {
    const sortable = new Map();
    for (const column of columns || []) {
        if (!column?.sort?.enabled || !column.key) continue;
        sortable.set(String(column.key), String(column.sort.field || column.key));
    }

    /** @type {{ id: string, field: string, dir: "asc" }[]} */
    const initial = [];
    const push = (id) => {
        if (!sortable.has(id)) return;
        initial.push({ id, field: sortable.get(id), dir: "asc" });
    };

    push("state");
    for (const id of LEVEL_KEYS) {
        if (sortable.has(id)) {
            push(id);
            break;
        }
    }
    for (const id of NAME_KEYS) {
        if (sortable.has(id)) {
            push(id);
            break;
        }
    }

    return initial;
}
