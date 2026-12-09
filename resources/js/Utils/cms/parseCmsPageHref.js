/**
 * Extrait un slug de page CMS et une ancre depuis un href.
 *
 * @description
 * Accepte un chemin relatif (`/pages/creation-monstres#ssec-…`), une ancre
 * seule, ou une URL absolue du même site. En local, `localhost` et
 * `127.0.0.1` sont traités comme le même site (Ziggy vs barre d’adresse).
 *
 * @param {string} href
 * @param {string} [origin='http://localhost'] origine courante (`window.location.origin`)
 * @returns {{ slug: string|null, hash: string }|null} `null` si ce n’est pas une page CMS du site
 *
 * @example
 * parseCmsPageHref('/pages/creation-monstres#ssec-points', 'http://localhost:8000');
 * // { slug: 'creation-monstres', hash: 'ssec-points' }
 */
export function parseCmsPageHref(href, origin = 'http://localhost') {
    const raw = String(href || '').trim();
    if (!raw || raw.startsWith('mailto:') || raw.startsWith('tel:') || raw.startsWith('javascript:')) {
        return null;
    }
    if (raw.startsWith('#')) {
        return { slug: null, hash: raw.slice(1) };
    }

    let url;
    try {
        url = new URL(raw, origin);
    } catch {
        return null;
    }

    const path = url.pathname.replace(/\/+$/, '') || '/';
    const match = path.match(/^\/pages\/([a-z0-9]+(?:-[a-z0-9]+)*)$/);
    if (!match) {
        return null;
    }
    if (!isSameSite(url, origin)) {
        return null;
    }

    return {
        slug: match[1],
        hash: url.hash.replace(/^#/, ''),
    };
}

/**
 * @param {URL} url
 * @param {string} origin
 * @returns {boolean}
 */
function isSameSite(url, origin) {
    let base;
    try {
        base = new URL(origin);
    } catch {
        return false;
    }
    if (url.origin === base.origin) {
        return true;
    }
    return isLocalHost(url.hostname) && isLocalHost(base.hostname);
}

/**
 * @param {string} hostname
 * @returns {boolean}
 */
function isLocalHost(hostname) {
    return hostname === 'localhost' || hostname === '127.0.0.1' || hostname === '[::1]' || hostname === '::1';
}
