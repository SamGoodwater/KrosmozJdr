/**
 * Indique si les options d’un filtre multi/select doivent être déduites des lignes.
 *
 * Le serveur et les options statiques du descriptor priment. Sinon un catalogue
 * déjà filtré sur `playable` ne propose que cette valeur brute, sans libellé.
 *
 * @param {object|null|undefined} filter
 * @param {unknown} serverOptions
 * @returns {boolean}
 *
 * @example
 * shouldDeriveTableFilterOptionsFromRows(
 *   { id: "state", type: "multi", options: [{ value: "playable", label: "Jouable" }] },
 *   [],
 * ); // false
 */
export function shouldDeriveTableFilterOptionsFromRows(filter, serverOptions) {
    if (!filter?.id || !filter?.type) {
        return false;
    }
    if (filter.type !== "multi" && filter.type !== "select") {
        return false;
    }
    if (String(filter?.ui?.optionsMode || "") === "rows") {
        return true;
    }
    if (Array.isArray(serverOptions) && serverOptions.length > 0) {
        return false;
    }
    if (Array.isArray(filter.options) && filter.options.length > 0) {
        return false;
    }
    return true;
}
