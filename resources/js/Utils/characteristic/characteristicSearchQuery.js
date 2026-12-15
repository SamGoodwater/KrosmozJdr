/**
 * Moteur de requête caractéristiques — filtres + syntaxe inline.
 *
 * Syntaxe :
 * `nature:intrinsic,descriptif&state:validee&group:creature=vitalité`
 * Les filtres sont avant `=` ; le texte libre après. Valeurs séparées par `,`,
 * paramètres par `&`. Sans `=`, toute la chaîne hors jetons `clé:…` est le texte.
 *
 * @example
 * parseCharacteristicSearchQuery('nature:intrinseque&group:creature=force')
 * // { text: 'force', groups: ['creature'], natures: ['intrinsic'], statuses: [] }
 */

/** @type {Record<string, string>} */
export const CHARACTERISTIC_GROUP_ALIASES = {
    creature: 'creature',
    creatures: 'creature',
    monster: 'creature',
    monstre: 'creature',
    spell: 'spell',
    spells: 'spell',
    sort: 'spell',
    sorts: 'spell',
    capability: 'capability',
    capacite: 'capability',
    capacites: 'capability',
    item: 'item',
    items: 'item',
    object: 'item',
    objet: 'item',
    objets: 'item',
    equipment: 'item',
    equipement: 'item',
    equipements: 'item',
    consumable: 'consumable',
    consumables: 'consumable',
    consommable: 'consumable',
    consommables: 'consumable',
    resource: 'resource',
    resources: 'resource',
    ressource: 'resource',
    ressources: 'resource',
    panoply: 'panoply',
    panoplie: 'panoply',
    panoplies: 'panoply',
    profile: 'profile',
    profil: 'profile',
};

/** @type {Record<string, string>} */
export const CHARACTERISTIC_NATURE_ALIASES = {
    descriptif: 'descriptif',
    descriptive: 'descriptif',
    descriptig: 'descriptif',
    intrinsic: 'intrinsic',
    intrinsique: 'intrinsic',
    intrinseque: 'intrinsic',
    bonus_malus: 'bonus_malus',
    bonus: 'bonus_malus',
    malus: 'bonus_malus',
    buff_debuff: 'buff_debuff',
    buff: 'buff_debuff',
    debuff: 'buff_debuff',
    'buff/debuff': 'buff_debuff',
    action_value: 'action_value',
    action: 'action_value',
    valeur_action: 'action_value',
};

/** @type {Record<string, string>} */
export const CHARACTERISTIC_STATUS_ALIASES = {
    validee: 'validee',
    valide: 'validee',
    valid: 'validee',
    validated: 'validee',
    a_valider: 'a_valider',
    brut: 'a_valider',
    draft: 'a_valider',
    raw: 'a_valider',
    en_cours_de_validation: 'en_cours_de_validation',
    en_cours: 'en_cours_de_validation',
    pending: 'en_cours_de_validation',
};

export const CHARACTERISTIC_SEARCH_GROUPS = [
    { value: 'creature', label: 'Créature' },
    { value: 'spell', label: 'Sort' },
    { value: 'capability', label: 'Capacité' },
    { value: 'item', label: 'Équipement' },
    { value: 'consumable', label: 'Consommable' },
    { value: 'resource', label: 'Ressource' },
    { value: 'panoply', label: 'Panoplie' },
];

export const CHARACTERISTIC_SEARCH_NATURES = [
    { value: 'descriptif', label: 'Descriptif' },
    { value: 'intrinsic', label: 'Intrinsèque' },
    { value: 'bonus_malus', label: 'Bonus / Malus' },
    { value: 'buff_debuff', label: 'Buff / Débuff / Vol' },
    { value: 'action_value', label: "Valeur d'action" },
];

export const CHARACTERISTIC_SEARCH_STATUSES = [
    { value: 'validee', label: 'Validée' },
    { value: 'en_cours_de_validation', label: 'En cours de validation' },
    { value: 'a_valider', label: 'À valider' },
];

/**
 * @param {string} raw
 * @returns {string}
 */
export function normalizeSearchToken(raw) {
    return String(raw ?? '')
        .trim()
        .toLowerCase()
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .replace(/[\s-]+/g, '_');
}

/**
 * @param {string} raw
 * @param {Record<string, string>} aliases
 * @returns {string|null}
 */
export function resolveSearchAlias(raw, aliases) {
    const key = normalizeSearchToken(raw);
    if (!key) return null;
    return aliases[key] ?? null;
}

/**
 * @param {string} raw
 * @param {Record<string, string>} aliases
 * @returns {string[]}
 */
function resolveList(raw, aliases) {
    return String(raw ?? '')
        .split(',')
        .map((part) => resolveSearchAlias(part, aliases))
        .filter(Boolean);
}

/**
 * @param {string} rawQuery
 * @returns {{
 *   text: string,
 *   groups: string[],
 *   natures: string[],
 *   statuses: string[],
 *   hasFilterTokens: boolean,
 * }}
 */
export function parseCharacteristicSearchQuery(rawQuery) {
    const raw = String(rawQuery ?? '').trim();
    if (!raw) {
        return { text: '', groups: [], natures: [], statuses: [], hasFilterTokens: false };
    }

    let filterPart = raw;
    let text = '';
    const eq = raw.indexOf('=');
    if (eq >= 0) {
        filterPart = raw.slice(0, eq).trim();
        text = raw.slice(eq + 1).trim();
    }

    const groups = [];
    const natures = [];
    const statuses = [];
    const freeChunks = [];
    let hasFilterTokens = false;

    const segments = filterPart.split('&').map((s) => s.trim()).filter(Boolean);
    for (const segment of segments) {
        const colon = segment.indexOf(':');
        if (colon <= 0) {
            // Jeton nu : `brut` seul → status a_valider (alias pratique)
            const asStatus = resolveSearchAlias(segment, CHARACTERISTIC_STATUS_ALIASES);
            if (asStatus) {
                hasFilterTokens = true;
                if (!statuses.includes(asStatus)) statuses.push(asStatus);
                continue;
            }
            freeChunks.push(segment);
            continue;
        }

        const key = normalizeSearchToken(segment.slice(0, colon));
        const valueRaw = segment.slice(colon + 1).trim();
        if (!valueRaw) {
            freeChunks.push(segment);
            continue;
        }

        if (key === 'group' || key === 'groups' || key === 'groupe' || key === 'groupes') {
            hasFilterTokens = true;
            for (const v of resolveList(valueRaw, CHARACTERISTIC_GROUP_ALIASES)) {
                if (!groups.includes(v)) groups.push(v);
            }
            continue;
        }
        if (key === 'nature' || key === 'natures') {
            hasFilterTokens = true;
            for (const v of resolveList(valueRaw, CHARACTERISTIC_NATURE_ALIASES)) {
                if (!natures.includes(v)) natures.push(v);
            }
            continue;
        }
        if (key === 'state' || key === 'status' || key === 'statut' || key === 'etat') {
            hasFilterTokens = true;
            for (const v of resolveList(valueRaw, CHARACTERISTIC_STATUS_ALIASES)) {
                if (!statuses.includes(v)) statuses.push(v);
            }
            continue;
        }

        freeChunks.push(segment);
    }

    if (!text && freeChunks.length) {
        text = freeChunks.join(' ').trim();
    }

    return { text, groups, natures, statuses, hasFilterTokens };
}

/**
 * @param {{
 *   text?: string,
 *   groups?: string[],
 *   natures?: string[],
 *   statuses?: string[],
 * }} parts
 * @returns {string}
 */
export function serializeCharacteristicSearchQuery(parts = {}) {
    const chunks = [];
    const groups = Array.isArray(parts.groups) ? parts.groups.filter(Boolean) : [];
    const natures = Array.isArray(parts.natures) ? parts.natures.filter(Boolean) : [];
    const statuses = Array.isArray(parts.statuses) ? parts.statuses.filter(Boolean) : [];
    if (groups.length) chunks.push(`group:${groups.join(',')}`);
    if (natures.length) chunks.push(`nature:${natures.join(',')}`);
    if (statuses.length) chunks.push(`state:${statuses.join(',')}`);
    const text = String(parts.text ?? '').trim();
    if (!chunks.length) return text;
    return text ? `${chunks.join('&')}=${text}` : chunks.join('&');
}

/**
 * Fusionne défauts UI + jetons de la requête (la requête gagne si non vide).
 *
 * @param {{
 *   groups?: string[],
 *   natures?: string[],
 *   statuses?: string[],
 * }} base
 * @param {{
 *   groups?: string[],
 *   natures?: string[],
 *   statuses?: string[],
 * }} fromQuery
 */
export function mergeCharacteristicSearchFilters(base = {}, fromQuery = {}) {
    return {
        groups: fromQuery.groups?.length ? [...fromQuery.groups] : [...(base.groups ?? [])],
        natures: fromQuery.natures?.length ? [...fromQuery.natures] : [...(base.natures ?? [])],
        statuses: fromQuery.statuses?.length ? [...fromQuery.statuses] : [...(base.statuses ?? [])],
    };
}
