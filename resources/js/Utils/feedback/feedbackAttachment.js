/**
 * Contrôle client des pièces jointes de retours (aligné sur config/feedback.php).
 *
 * @example
 * inspectFeedbackAttachment(file) // { ok: true, warning: 'archive', kind: 'archive' }
 */

const BLOCKED_EXTENSIONS = new Set([
    "php", "php3", "php4", "php5", "php7", "php8", "phtml", "phar", "pht",
    "js", "mjs", "cjs", "jsx", "ts", "tsx", "vue",
    "py", "pyc", "pyo", "pyw", "pyi",
    "html", "htm", "xhtml", "shtml", "css", "scss", "sass", "less",
    "asp", "aspx", "jsp", "cgi", "pl", "rb", "rhtml",
    "wasm", "jar", "war", "ear",
    "sql", "htaccess", "svg", "xml",
    "swf", "hta", "wsf", "wsh",
]);

const ALLOWED_EXTENSIONS = new Set([
    "jpg", "jpeg", "png", "gif", "webp",
    "mp4", "webm", "ogv", "mov",
    "pdf",
    "txt", "md", "csv", "log",
    "odt", "ods", "odp", "doc", "docx", "xls", "xlsx", "ppt", "pptx",
    "zip", "7z",
    "exe", "msi", "bat", "cmd", "com", "scr", "ps1", "vbs",
    "sh", "bash", "zsh", "command", "app", "dmg", "pkg", "run", "bin",
]);

const ARCHIVE_EXTENSIONS = new Set(["zip", "7z"]);
const EXECUTABLE_EXTENSIONS = new Set([
    "exe", "msi", "bat", "cmd", "com", "scr", "ps1", "vbs",
    "sh", "bash", "zsh", "command", "app", "dmg", "pkg", "run", "bin",
]);

export const FEEDBACK_ATTACHMENT_ACCEPT = [...ALLOWED_EXTENSIONS].map((ext) => `.${ext}`).join(",");

/**
 * @param {string} filename
 * @returns {string[]}
 */
export function feedbackAttachmentExtensions(filename) {
    const basename = String(filename || "").split(/[/\\]/).pop()?.toLowerCase() ?? "";
    const parts = basename.split(".").filter(Boolean);
    if (parts.length < 2) return [];
    return parts.slice(1);
}

/**
 * @param {string} extension
 * @returns {string}
 */
export function feedbackAttachmentKind(extension) {
    const ext = String(extension || "").toLowerCase();
    if (["jpg", "jpeg", "png", "gif", "webp"].includes(ext)) return "image";
    if (["mp4", "webm", "ogv", "mov"].includes(ext)) return "video";
    if (ext === "pdf") return "pdf";
    if (ARCHIVE_EXTENSIONS.has(ext)) return "archive";
    if (EXECUTABLE_EXTENSIONS.has(ext)) return "executable";
    return "file";
}

/**
 * @param {File|null|undefined} file
 * @returns {{ ok: boolean, error: string|null, warning: string|null, kind: string|null }}
 */
export function inspectFeedbackAttachment(file) {
    if (!file) {
        return { ok: true, error: null, warning: null, kind: null };
    }

    const extensions = feedbackAttachmentExtensions(file.name);
    if (extensions.length === 0) {
        return { ok: false, error: "La pièce jointe doit avoir une extension de fichier.", warning: null, kind: null };
    }

    if (extensions.some((ext) => BLOCKED_EXTENSIONS.has(ext))) {
        return {
            ok: false,
            error: "Ce type de fichier est refusé (scripts web, Python, PHP, JavaScript, etc.).",
            warning: null,
            kind: null,
        };
    }

    const extension = extensions[extensions.length - 1];
    if (!ALLOWED_EXTENSIONS.has(extension)) {
        return { ok: false, error: "Ce type de fichier n’est pas accepté.", warning: null, kind: null };
    }

    const kind = feedbackAttachmentKind(extension);
    let warning = null;
    if (kind === "executable") warning = "executable";
    if (kind === "archive") warning = "archive";

    return { ok: true, error: null, warning, kind };
}

/**
 * @param {string|null|undefined} kind
 * @param {string|null|undefined} name
 * @returns {string}
 */
export function resolveFeedbackAttachmentKind(kind, name) {
    if (kind) return kind;
    const extensions = feedbackAttachmentExtensions(name || "");
    if (extensions.length === 0) return "file";
    return feedbackAttachmentKind(extensions[extensions.length - 1]);
}
