/**
 * Tri initial déclaré dans `_tableConfig.features.sort.initial`.
 * Un objet `{ field, dir }` ou une liste (état, niveau, nom).
 *
 * @example
 * tableInitialSortingState({ features: { sort: { initial: { field: "level", dir: "asc" } } } })
 * // [{ id: "level", desc: false }]
 */

/**
 * @param {unknown} config
 * @returns {{ id: string, field: string, dir: "asc"|"desc" }[]}
 */
function normalizeInitialSortItems(config) {
    const initial = config?.features?.sort?.initial;
    const items = Array.isArray(initial) ? initial : (initial && typeof initial === "object" ? [initial] : []);

    return items
        .map((item) => {
            const id = String(item?.id || item?.field || "").trim();
            const field = String(item?.field || item?.id || "").trim();
            if (!id || !field) return null;
            const dir = String(item?.dir || item?.order || "asc").toLowerCase() === "desc" ? "desc" : "asc";

            return { id, field, dir };
        })
        .filter((item) => item !== null);
}

/**
 * @param {unknown} config
 * @param {Set<string>|null} [allowedIds]
 * @returns {{ id: string, desc: boolean }[]}
 */
export function tableInitialSortingState(config, allowedIds = null) {
    return normalizeInitialSortItems(config)
        .filter((item) => !(allowedIds instanceof Set) || allowedIds.has(item.id))
        .map((item) => ({ id: item.id, desc: item.dir === "desc" }));
}

/**
 * Params serveur (`sort` / `order` / `sorts`) alignés sur le tri initial.
 *
 * @param {unknown} config
 * @returns {{ sort: string, order: "asc"|"desc", sorts: { field: string, dir: "asc"|"desc" }[] } | Record<string, never>}
 *
 * @example
 * tableInitialServerSort({ features: { sort: { initial: { field: "level", dir: "asc" } } } })
 * // { sort: "level", order: "asc", sorts: [{ field: "level", dir: "asc" }] }
 */
export function tableInitialServerSort(config) {
    const items = normalizeInitialSortItems(config);
    if (!items.length) {
        return {};
    }

    return {
        sort: items[0].field,
        order: items[0].dir,
        sorts: items.map((item) => ({ field: item.field, dir: item.dir })),
    };
}
