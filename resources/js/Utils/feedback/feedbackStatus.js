/**
 * Statuts des conversations de retours : libellés et pastilles colorées.
 *
 * @example
 * feedbackStatusLabel('open') // 'Ouvert'
 * feedbackStatusDotClass('archived') // 'bg-state-archived'
 */

export const FEEDBACK_STATUS_OPTIONS = Object.freeze([
    { value: "open", label: "Ouvert", userLabel: "Ouvert", dotClass: "bg-state-playable" },
    { value: "awaiting_info", label: "En attente d'information", userLabel: "En attente d'information", dotClass: "bg-state-draft" },
    { value: "in_progress", label: "En cours de traitement", userLabel: "En cours de traitement", dotClass: "bg-state-auto" },
    { value: "closed", label: "Fermé", userLabel: "Fermé", dotClass: "bg-state-raw" },
    { value: "archived", label: "Archivé", userLabel: "Archivé", dotClass: "bg-state-archived" },
]);

/**
 * @param {string|null|undefined} status
 * @returns {{ value: string, label: string, userLabel: string, dotClass: string }}
 */
export function feedbackStatusOption(status) {
    return FEEDBACK_STATUS_OPTIONS.find((option) => option.value === status) ?? {
        value: String(status ?? ""),
        label: String(status ?? "Inconnu"),
        userLabel: String(status ?? "Inconnu"),
        dotClass: "bg-base-300",
    };
}

/**
 * @param {string|null|undefined} status
 * @param {boolean} [forUser=false]
 * @returns {string}
 */
export function feedbackStatusLabel(status, forUser = false) {
    const option = feedbackStatusOption(status);
    return forUser ? option.userLabel : option.label;
}

/**
 * @param {string|null|undefined} status
 * @returns {string}
 */
export function feedbackStatusDotClass(status) {
    return feedbackStatusOption(status).dotClass;
}

/**
 * Classes de pastille filtre (liste admin). Classes écrites en toutes lettres.
 *
 * @param {string|null|undefined} status
 * @param {boolean} selected
 * @returns {string}
 */
export function feedbackStatusChipClass(status, selected) {
    if (!selected) {
        return "bg-base-300/55 text-base-content/75 hover:bg-base-300/80";
    }

    switch (String(status ?? "")) {
        case "open":
            return "bg-state-playable/35 text-base-content";
        case "awaiting_info":
            return "bg-state-draft/35 text-base-content";
        case "in_progress":
            return "bg-state-auto/35 text-base-content";
        case "closed":
            return "bg-state-raw/35 text-base-content";
        case "archived":
            return "bg-state-archived/35 text-base-content";
        default:
            return "bg-base-content/20 text-base-content";
    }
}
