/**
 * Charge une page Inertia en JSON (sans naviguer) pour l’embarquer en modal.
 *
 * @param {string} url - URL relative ou absolue de la page
 * @param {string|null|undefined} inertiaVersion - `usePage().version`
 * @returns {Promise<{ component: string, props: Record<string, unknown>, url: string, version?: string }>}
 */
import axios from "axios";

/**
 * Props partagées Inertia (layout) — ne pas les v-bind sur une page Edit fragment.
 * @type {ReadonlySet<string>}
 */
const INERTIA_SHARED_EMBED_PROP_KEYS = Object.freeze(
    new Set([
        "errors",
        "auth",
        "flash",
        "ziggy",
        "ziggy_location",
        "menu_revision",
        "permissions",
        "oauth_enabled_providers",
        "loadingTips",
        "pending_erasure",
    ]),
);

/**
 * @param {Record<string, unknown>|null|undefined} props
 * @returns {Record<string, unknown>}
 */
export function pagePropsForEntityEmbed(props) {
    if (!props || typeof props !== "object") {
        return {};
    }
    return Object.fromEntries(
        Object.entries(props).filter(([key]) => !INERTIA_SHARED_EMBED_PROP_KEYS.has(key)),
    );
}

export async function fetchInertiaPage(url, inertiaVersion = null) {
    if (!url) {
        throw new Error("URL Inertia manquante.");
    }
    const headers = {
        "X-Requested-With": "XMLHttpRequest",
        "X-Inertia": "true",
        Accept: "text/html, application/xhtml+xml",
    };
    if (inertiaVersion != null && inertiaVersion !== "") {
        headers["X-Inertia-Version"] = String(inertiaVersion);
    }

    const { data, status } = await axios.get(url, {
        headers,
        validateStatus: (s) => (s >= 200 && s < 300) || s === 409,
    });

    if (status === 409) {
        const err = new Error("Version Inertia obsolète — rechargement requis.");
        err.code = "INERTIA_VERSION_MISMATCH";
        throw err;
    }

    if (!data?.component) {
        throw new Error("Réponse Inertia invalide (composant manquant).");
    }

    return {
        ...data,
        props: pagePropsForEntityEmbed(data.props),
    };
}
