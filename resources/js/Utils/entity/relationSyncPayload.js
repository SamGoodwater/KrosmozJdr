/**
 * Payload de synchronisation pour {@link EntityRelationsManager}.
 *
 * Les relations nivelées (`level`, éventuellement `quantity`) attendent
 * `[{ id, level, quantity? }]`. Les autres pivots (quantité/prix boutique,
 * emplacements de sorts) restent `{ [id]: { … } }`.
 *
 * @param {Array<number|string>} itemIds
 * @param {string[]|null|undefined} pivotFields
 * @param {Record<string|number, Record<string, *>>} [pivotValues]
 * @param {string[]} [textFields] Pivots texte : valeur trimée, pas un nombre.
 * @returns {Array<number|string>|Array<Record<string, *>>|Record<string, Record<string, *>>}
 *
 * @example
 * buildRelationSyncPayload([11], ['level'], { 11: { level: '3' } })
 * // [{ id: 11, level: 3 }]
 */
export function buildRelationSyncPayload(itemIds, pivotFields, pivotValues = {}, textFields = []) {
    const ids = Array.isArray(itemIds) ? itemIds : [];
    const fields = Array.isArray(pivotFields) ? pivotFields : [];
    const texts = new Set(Array.isArray(textFields) ? textFields : []);
    if (fields.length === 0) {
        return ids;
    }

    const usesLeveledList =
        fields.includes('level') &&
        !fields.some((field) =>
            ['price', 'comment', 'character_level', 'slot_index', 'choice_order'].includes(field),
        );

    /**
     * @param {number|string} itemId
     * @param {string} field
     * @returns {*}
     */
    const read = (itemId, field) => {
        const value = pivotValues?.[itemId]?.[field] ?? '';
        if (texts.has(field)) {
            return String(value).trim();
        }
        return value;
    };

    if (usesLeveledList) {
        return ids.map((itemId) => {
            const row = { id: itemId };
            fields.forEach((field) => {
                const value = read(itemId, field);
                if (texts.has(field)) {
                    row[field] = value;
                } else if (field === 'quantity' || field === 'level') {
                    const n = Number(value);
                    row[field] = Number.isFinite(n) && n >= 1 ? Math.floor(n) : 1;
                } else {
                    row[field] = value;
                }
            });
            return row;
        });
    }

    const dataWithPivots = {};
    ids.forEach((itemId) => {
        dataWithPivots[itemId] = {};
        fields.forEach((field) => {
            const value = read(itemId, field);
            if (texts.has(field)) {
                dataWithPivots[itemId][field] = value;
            } else if (field === 'quantity') {
                const n = Number(value);
                dataWithPivots[itemId][field] = Number.isFinite(n) && n >= 1 ? Math.floor(n) : 1;
            } else if (field === 'price' && value !== '') {
                dataWithPivots[itemId][field] = Number(value) || 0;
            } else if (field === 'character_level' || field === 'slot_index') {
                const n = Number(value);
                dataWithPivots[itemId][field] = Number.isFinite(n) && n >= 1 ? n : 1;
            } else if (field === 'choice_order') {
                const n = Number(value);
                dataWithPivots[itemId][field] = Number.isFinite(n) && n >= 0 ? Math.floor(n) : 0;
            } else {
                dataWithPivots[itemId][field] = value;
            }
        });
    });
    return dataWithPivots;
}
