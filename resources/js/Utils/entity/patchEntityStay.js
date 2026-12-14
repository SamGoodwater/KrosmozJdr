/**
 * PATCH d’entité sans navigation Inertia.
 *
 * @description
 * Envoie `redirect_after_update=stay` sans l’en-tête Inertia. Le serveur
 * répond en JSON : la page et le modal d’édition restent ouverts.
 *
 * @param {string} url
 * @param {Record<string, unknown>} payload
 * @returns {Promise<{ ok?: boolean, message?: string }>}
 *
 * @example
 * await patchEntityStay('/entities/monsters/1', { name: 'Bouftou' });
 */
import axios from "axios";

/**
 * @param {unknown} value
 * @returns {boolean}
 */
function containsFile(value) {
    if (typeof File !== "undefined" && value instanceof File) {
        return true;
    }
    if (Array.isArray(value)) {
        return value.some(containsFile);
    }
    if (value && typeof value === "object") {
        return Object.values(value).some(containsFile);
    }
    return false;
}

/**
 * @param {FormData} formData
 * @param {unknown} value
 * @param {string} key
 */
function appendFormValue(formData, value, key) {
    if (value === undefined || value === null) {
        return;
    }
    if (typeof File !== "undefined" && value instanceof File) {
        formData.append(key, value);
        return;
    }
    if (typeof value === "boolean") {
        formData.append(key, value ? "1" : "0");
        return;
    }
    if (Array.isArray(value)) {
        value.forEach((item, index) => appendFormValue(formData, item, `${key}[${index}]`));
        return;
    }
    if (typeof value === "object") {
        Object.entries(value).forEach(([childKey, child]) => {
            appendFormValue(formData, child, `${key}[${childKey}]`);
        });
        return;
    }
    formData.append(key, String(value));
}

/**
 * En-têtes JSON + jeton CSRF (pas d’en-tête Inertia : pas de navigation).
 *
 * @returns {Record<string, string>}
 */
function jsonHeaders() {
    const token = typeof document !== "undefined"
        ? document.querySelector('meta[name="csrf-token"]')?.getAttribute("content")
        : null;
    return {
        Accept: "application/json",
        "X-Requested-With": "XMLHttpRequest",
        ...(token ? { "X-CSRF-TOKEN": token } : {}),
    };
}

/**
 * @param {Record<string, unknown>} payload
 * @returns {Record<string, unknown>|FormData}
 */
function toRequestBody(payload) {
    if (!containsFile(payload)) {
        return payload;
    }
    const formData = new FormData();
    Object.entries(payload).forEach(([key, value]) => appendFormValue(formData, value, key));
    return formData;
}

export async function patchEntityStay(url, payload) {
    const body = { ...payload, redirect_after_update: "stay" };
    const { data: response } = await axios.patch(url, toRequestBody(body), {
        headers: jsonHeaders(),
    });
    return response;
}

/**
 * Création d’entité sans navigation Inertia.
 *
 * @description
 * `Accept: application/json` : le contrôleur répond `{ id, edit_url }`
 * (`RedirectsAfterEntityCreate`) au lieu de rediriger vers le catalogue.
 *
 * @param {string} url
 * @param {Record<string, unknown>} payload
 * @returns {Promise<{ success?: boolean, id?: number, edit_url?: string, message?: string }>}
 *
 * @example
 * const created = await postEntityCreate('/entities/items', { name: 'Épée' });
 */
export async function postEntityCreate(url, payload) {
    const { data: response } = await axios.post(url, toRequestBody(payload), {
        headers: jsonHeaders(),
    });
    return response;
}

/**
 * Erreurs 422 Laravel → dictionnaire attendu par un formulaire Inertia.
 *
 * @param {unknown} error
 * @returns {Record<string, string>|null}
 */
export function inertiaErrorsFromAxios(error) {
    const errors = error?.response?.data?.errors;
    if (!errors || typeof errors !== "object") {
        return null;
    }
    /** @type {Record<string, string>} */
    const out = {};
    for (const [key, value] of Object.entries(errors)) {
        out[key] = Array.isArray(value) ? String(value[0] ?? "") : String(value ?? "");
    }
    return out;
}
