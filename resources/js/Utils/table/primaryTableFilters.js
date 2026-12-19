/**
 * Filtres affichés d’office dans une bibliothèque, sur le modèle équipement
 * (niveau, type, rareté, bonus). L’état reste les pastilles du bandeau.
 * Tout autre filtre passe par « Ajouter un filtre ».
 *
 * @example
 * applyCatalogFilterVisibility({ id: "pa", type: "range", defaultVisible: true })
 * // { id: "pa", type: "range", defaultVisible: false }
 */

/** @type {ReadonlySet<string>} */
export const PRIMARY_TABLE_FILTER_IDS = new Set([
    "level",
    "creature_level",
    "rarity",
    "bonus",
    "item_type_id",
    "consumable_type_id",
    "resource_type_id",
    "monster_race_id",
    "types",
    "element",
    "category",
    "breed_id",
    "specialization_id",
    "items_count",
    "is_boss",
    "progress_state",
    "dissipable",
    "available_for_characters",
    "show_in_catalog",
]);

/**
 * @param {object|null|undefined} filter
 * @returns {object|null|undefined}
 */
export function applyCatalogFilterVisibility(filter) {
    if (!filter?.id || filter.id === "state" || filter.type === "text") {
        return filter;
    }
    filter.defaultVisible = PRIMARY_TABLE_FILTER_IDS.has(String(filter.id));
    return filter;
}
