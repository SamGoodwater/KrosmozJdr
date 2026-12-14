/**
 * Ouvre le modal d’édition d’une fiche juste créée, sans quitter la page.
 *
 * @param {{ openEdit: (payload: { entityType: string, entityId: number, entity: { id: number, name?: string } }) => void }} surface
 * @param {string} entityType - pluriel ou singulier (normalisé par le store)
 * @param {number|string} id
 * @param {string} [name]
 * @returns {boolean} false si l’identifiant est inutilisable
 *
 * @example
 * openCreatedEntityEditor(surface, 'items', 12, 'Épée');
 */
export function openCreatedEntityEditor(surface, entityType, id, name = "") {
    const entityId = Number(id);
    if (!Number.isFinite(entityId) || entityId <= 0) {
        return false;
    }
    /** @type {{ id: number, name?: string }} */
    const entity = { id: entityId };
    const label = String(name || "").trim();
    if (label !== "") {
        entity.name = label;
    }
    surface.openEdit({
        entityType,
        entityId,
        entity,
    });
    return true;
}
