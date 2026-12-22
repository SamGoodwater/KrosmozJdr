/**
 * Helpers pour les vignettes d’entité ({@link EntityThumb}).
 *
 * @example
 * resolveEntityImageUrl(monster);
 * resolveNpcPortraitUrl(npc);
 * normalizeEntityThumbLabel(monster?.creature?.name ?? monster?.name);
 */

/**
 * @param {string} raw
 * @returns {string}
 */
export function normalizeEntityThumbLabel(raw) {
    const title = String(raw ?? "").trim();
    if (title.startsWith("#")) {
        return title.slice(1).trim() || title;
    }

    return title;
}

/**
 * @param {Record<string, unknown>|string|null|undefined} entityOrUrl
 * @returns {string}
 */
export function resolveEntityImageUrl(entityOrUrl) {
    if (typeof entityOrUrl === "string") {
        const value = entityOrUrl.trim();
        if (!value || value.startsWith("fa-") || value.includes("fa-solid")) {
            return "";
        }

        return value;
    }

    const entity = entityOrUrl;
    if (!entity || typeof entity !== "object") {
        return "";
    }

    const candidates = [
        entity.image,
        entity.icon,
        entity.creature?.image,
        entity._data?.image,
        entity._data?.icon,
    ];

    for (const candidate of candidates) {
        const value = String(candidate ?? "").trim();
        if (!value || value.startsWith("fa-") || value.includes("fa-solid")) {
            continue;
        }

        return value;
    }

    return "";
}

/**
 * Portrait d’un PNJ : image de fiche, sinon logo de classe.
 *
 * @param {Record<string, unknown>|null|undefined} npc
 * @returns {string}
 *
 * @example
 * resolveNpcPortraitUrl({ creature: { image: "" }, breed: { logo_male: "/storage/images/breeds/iop/logo_m.png" } })
 */
export function resolveNpcPortraitUrl(npc) {
    if (!npc || typeof npc !== "object") {
        return "";
    }

    const raw = npc._data && typeof npc._data === "object" ? npc._data : npc;
    const creature = npc.creature ?? raw.creature ?? null;
    const breed = npc.breed ?? raw.breed ?? null;
    const candidates = [
        creature?.image,
        npc.image,
        raw.image,
        breed?.logo_male,
        breed?.logo_female,
        breed?.symbol_full,
        breed?.icon,
        breed?.image,
        breed?._data?.logo_male,
        breed?._data?.logo_female,
        breed?._data?.symbol_full,
        breed?._data?.icon,
        breed?._data?.image,
    ];

    for (const candidate of candidates) {
        const value = String(candidate ?? "").trim();
        if (!value || value.startsWith("fa-") || value.includes("fa-solid")) {
            continue;
        }

        return value;
    }

    return "";
}

/**
 * @param {Record<string, unknown>|null|undefined} entity
 * @param {string} [fallback='']
 * @returns {string}
 */
export function resolveEntityThumbLabel(entity, fallback = "") {
    if (!entity || typeof entity !== "object") {
        return normalizeEntityThumbLabel(fallback);
    }

    const name =
        entity.name
        ?? entity.title
        ?? entity.creature?.name
        ?? fallback;

    return normalizeEntityThumbLabel(String(name ?? ""));
}
