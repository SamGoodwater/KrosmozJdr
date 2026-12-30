/**
 * Derniers choix d’identité et de mail pour les retours.
 *
 * @example
 * readFeedbackPreferences() // { showIdentity: true, notifyEmail: false, emailRecap: false }
 */

const STORAGE_KEY = "krosmoz.feedback.preferences";

const DEFAULTS = Object.freeze({
    showIdentity: false,
    notifyEmail: false,
    emailRecap: false,
});

/**
 * @returns {{ showIdentity: boolean, notifyEmail: boolean, emailRecap: boolean }}
 */
export function readFeedbackPreferences() {
    if (typeof window === "undefined") {
        return { ...DEFAULTS };
    }

    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        if (!raw) return { ...DEFAULTS };
        const parsed = JSON.parse(raw);
        return {
            showIdentity: Boolean(parsed?.showIdentity),
            notifyEmail: Boolean(parsed?.notifyEmail),
            emailRecap: Boolean(parsed?.emailRecap),
        };
    } catch {
        return { ...DEFAULTS };
    }
}

/**
 * @param {{ showIdentity?: boolean, notifyEmail?: boolean, emailRecap?: boolean }} partial
 * @returns {{ showIdentity: boolean, notifyEmail: boolean, emailRecap: boolean }}
 */
export function writeFeedbackPreferences(partial) {
    const current = readFeedbackPreferences();
    const next = {
        showIdentity: partial.showIdentity === undefined ? current.showIdentity : Boolean(partial.showIdentity),
        notifyEmail: partial.notifyEmail === undefined ? current.notifyEmail : Boolean(partial.notifyEmail),
        emailRecap: partial.emailRecap === undefined ? current.emailRecap : Boolean(partial.emailRecap),
    };

    if (typeof window !== "undefined") {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
    }

    return next;
}
