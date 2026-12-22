/**
 * Classes Tailwind des bulles du journal. Chaque clé est une classe complète.
 *
 * @example
 * playLogBubbleClass("red-800");
 */

/** @type {Record<string, string>} */
export const PLAY_LOG_BUBBLE_CLASS = Object.freeze({
    "slate-800": "play-log-bubble bg-gradient-to-br from-slate-800/25 via-slate-800/15 to-slate-950/10 text-slate-50 backdrop-blur-sm",
    "red-800": "play-log-bubble bg-gradient-to-br from-red-800/25 via-red-800/15 to-red-950/10 text-red-50 backdrop-blur-sm",
    "orange-800": "play-log-bubble bg-gradient-to-br from-orange-800/25 via-orange-800/15 to-orange-950/10 text-orange-50 backdrop-blur-sm",
    "amber-800": "play-log-bubble bg-gradient-to-br from-amber-800/25 via-amber-800/15 to-amber-950/10 text-amber-50 backdrop-blur-sm",
    "lime-800": "play-log-bubble bg-gradient-to-br from-lime-800/25 via-lime-800/15 to-lime-950/10 text-lime-50 backdrop-blur-sm",
    "green-800": "play-log-bubble bg-gradient-to-br from-green-800/25 via-green-800/15 to-green-950/10 text-green-50 backdrop-blur-sm",
    "teal-800": "play-log-bubble bg-gradient-to-br from-teal-800/25 via-teal-800/15 to-teal-950/10 text-teal-50 backdrop-blur-sm",
    "cyan-800": "play-log-bubble bg-gradient-to-br from-cyan-800/25 via-cyan-800/15 to-cyan-950/10 text-cyan-50 backdrop-blur-sm",
    "sky-800": "play-log-bubble bg-gradient-to-br from-sky-800/25 via-sky-800/15 to-sky-950/10 text-sky-50 backdrop-blur-sm",
    "blue-800": "play-log-bubble bg-gradient-to-br from-blue-800/25 via-blue-800/15 to-blue-950/10 text-blue-50 backdrop-blur-sm",
    "indigo-800": "play-log-bubble bg-gradient-to-br from-indigo-800/25 via-indigo-800/15 to-indigo-950/10 text-indigo-50 backdrop-blur-sm",
    "violet-800": "play-log-bubble bg-gradient-to-br from-violet-800/25 via-violet-800/15 to-violet-950/10 text-violet-50 backdrop-blur-sm",
    "purple-800": "play-log-bubble bg-gradient-to-br from-purple-800/25 via-purple-800/15 to-purple-950/10 text-purple-50 backdrop-blur-sm",
    "fuchsia-800": "play-log-bubble bg-gradient-to-br from-fuchsia-800/25 via-fuchsia-800/15 to-fuchsia-950/10 text-fuchsia-50 backdrop-blur-sm",
    "pink-800": "play-log-bubble bg-gradient-to-br from-pink-800/25 via-pink-800/15 to-pink-950/10 text-pink-50 backdrop-blur-sm",
    "rose-800": "play-log-bubble bg-gradient-to-br from-rose-800/25 via-rose-800/15 to-rose-950/10 text-rose-50 backdrop-blur-sm",
});

/** @type {Record<string, string>} */
export const PLAY_LOG_SWATCH_CLASS = Object.freeze({
    "slate-800": "bg-slate-800",
    "red-800": "bg-red-800",
    "orange-800": "bg-orange-800",
    "amber-800": "bg-amber-800",
    "lime-800": "bg-lime-800",
    "green-800": "bg-green-800",
    "teal-800": "bg-teal-800",
    "cyan-800": "bg-cyan-800",
    "sky-800": "bg-sky-800",
    "blue-800": "bg-blue-800",
    "indigo-800": "bg-indigo-800",
    "violet-800": "bg-violet-800",
    "purple-800": "bg-purple-800",
    "fuchsia-800": "bg-fuchsia-800",
    "pink-800": "bg-pink-800",
    "rose-800": "bg-rose-800",
});

export const PLAY_LOG_COLOR_KEYS = Object.freeze(Object.keys(PLAY_LOG_BUBBLE_CLASS));

/**
 * @param {string|null|undefined} key
 * @returns {string}
 */
export function playLogBubbleClass(key) {
    return PLAY_LOG_BUBBLE_CLASS[key] || PLAY_LOG_BUBBLE_CLASS["slate-800"];
}

/**
 * @param {string|null|undefined} key
 * @returns {string}
 */
export function playLogSwatchClass(key) {
    return PLAY_LOG_SWATCH_CLASS[key] || PLAY_LOG_SWATCH_CLASS["slate-800"];
}
