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

export async function patchEntityStay(url, payload) {
    const token = typeof document !== "undefined"
        ? document.querySelector('meta[name="csrf-token"]')?.getAttribute("content")
        : null;
    const body = { ...payload, redirect_after_update: "stay" };
    /** @type {Record<string, unknown> | FormData} */
    let data = body;
    if (containsFile(body)) {
        const formData = new FormData();
        Object.entries(body).forEach(([key, value]) => appendFormValue(formData, value, key));
        data = formData;
    }
    const { data: response } = await axios.patch(url, data, {
        headers: {
            Accept: "application/json",
            "X-Requested-With": "XMLHttpRequest",
            ...(token ? { "X-CSRF-TOKEN": token } : {}),
        },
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
