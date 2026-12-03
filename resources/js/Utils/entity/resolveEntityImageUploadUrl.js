/**
 * URL d’upload immédiat vers `POST /api/entities/{type}/{id}/upload-image`.
 *
 * L’endpoint Spatie n’écrit que la collection `images` et la colonne `image`.
 * Les autres champs fichier (`image_full_male`, `image_filter`, …) ne doivent
 * pas l’appeler : un envoi y écraserait l’image principale.
 *
 * @param {object} params
 * @param {string} params.fieldKey
 * @param {string} params.entityType Segment pluriel (ex. `breeds`, `monsters`).
 * @param {number|string|null|undefined} params.entityId
 * @param {string|null|undefined} [params.configuredUrl]
 * @param {boolean} [params.isImage]
 * @returns {string|null}
 *
 * @example
 * resolveEntityImageUploadUrl({ fieldKey: 'image', entityType: 'items', entityId: 12 })
 * // '/api/entities/items/12/upload-image'
 */
export function resolveEntityImageUploadUrl(params = {}) {
    const configured = typeof params.configuredUrl === 'string'
        ? params.configuredUrl.trim()
        : '';
    if (configured !== '') {
        return configured;
    }
    if (params.isImage === false) {
        return null;
    }
    if (String(params.fieldKey || '') !== 'image') {
        return null;
    }
    const entityId = params.entityId;
    if (entityId == null || entityId === '') {
        return null;
    }
    const segment = String(params.entityType || '').trim();
    if (segment === '') {
        return null;
    }

    return `/api/entities/${segment}/${encodeURIComponent(String(entityId))}/upload-image`;
}
