/**
 * Store Pinia — journal de table (messages, jets, panneau).
 *
 * @example
 * const playLog = usePlayLogStore();
 * playLog.openPanel();
 */
import { defineStore } from "pinia";
import axios from "axios";

const STORAGE_OPEN = "krosmoz.playLog.open";
const STORAGE_PINNED = "krosmoz.playLog.pinned";
const STORAGE_SCENARIO = "krosmoz.playLog.scenarioId";
const STORAGE_MODE = "krosmoz.playLog.mode";
const STORAGE_WIDTH = "krosmoz.playLog.widthRem";
const STORAGE_SPEAKER = "krosmoz.playLog.speakerCreatureId";

export const PLAY_LOG_WIDTH_MIN_REM = 18;
export const PLAY_LOG_WIDTH_MAX_REM = 36;
export const PLAY_LOG_WIDTH_DEFAULT_REM = 20;

/**
 * @param {string} key
 * @param {string|null} fallback
 * @returns {string|null}
 */
function readStorage(key, fallback = null) {
    if (typeof window === "undefined") return fallback;
    try {
        const value = window.localStorage.getItem(key);
        return value === null ? fallback : value;
    } catch {
        return fallback;
    }
}

/**
 * @param {string} key
 * @param {string} value
 */
function writeStorage(key, value) {
    if (typeof window === "undefined") return;
    try {
        window.localStorage.setItem(key, value);
    } catch {
        /* ignore quota */
    }
}

/**
 * @param {number|null} scenarioId
 * @returns {string}
 */
function journalScopeKey(scenarioId) {
    return scenarioId ? String(scenarioId) : "personal";
}

/**
 * @param {string} base
 * @param {number|null} scenarioId
 * @param {string|null} fallback
 * @returns {string|null}
 */
function readJournalStorage(base, scenarioId, fallback = null) {
    const scoped = readStorage(`${base}.${journalScopeKey(scenarioId)}`, null);
    if (scoped !== null) return scoped;
    return readStorage(base, fallback);
}

/**
 * @param {unknown} raw
 * @returns {number|null}
 */
function readStoredScenarioId(raw = readStorage(STORAGE_SCENARIO, "")) {
    const id = Number(raw);
    return Number.isFinite(id) && id > 0 ? id : null;
}

/**
 * @param {number|null} scenarioId
 * @returns {string}
 */
function readJournalMode(scenarioId) {
    const mode = readJournalStorage(STORAGE_MODE, scenarioId, "normal");
    return ["advantage", "disadvantage"].includes(mode) ? mode : "normal";
}

/**
 * @param {number|null} scenarioId
 * @returns {number|null}
 */
function readJournalSpeakerId(scenarioId) {
    const id = Number(readJournalStorage(STORAGE_SPEAKER, scenarioId, ""));
    return Number.isFinite(id) && id > 0 ? id : null;
}

/**
 * @param {unknown} scenarios
 * @returns {number[]}
 */
export function scenarioIdsFromEntity(scenarios) {
    const list = Array.isArray(scenarios)
        ? scenarios
        : Array.isArray(scenarios?.data)
            ? scenarios.data
            : [];
    return list
        .map((row) => Number(row?.id ?? row))
        .filter((id) => Number.isFinite(id) && id > 0);
}

/**
 * @param {unknown} raw
 * @returns {number}
 */
export function clampPlayLogWidthRem(raw) {
    const value = Number(raw);
    if (!Number.isFinite(value)) return PLAY_LOG_WIDTH_DEFAULT_REM;
    const maxByWindow = typeof window !== "undefined"
        ? Math.max(PLAY_LOG_WIDTH_MIN_REM, window.innerWidth / 16)
        : PLAY_LOG_WIDTH_MAX_REM;
    const max = Math.min(PLAY_LOG_WIDTH_MAX_REM, maxByWindow);
    return Math.min(max, Math.max(PLAY_LOG_WIDTH_MIN_REM, value));
}

export const usePlayLogStore = defineStore("playLog", {
    state: () => ({
        isOpen: readStorage(STORAGE_OPEN, "0") === "1",
        pinned: readStorage(STORAGE_PINNED, "0") === "1",
        scenarioId: readStoredScenarioId(),
        mode: readJournalMode(readStoredScenarioId()),
        widthRem: clampPlayLogWidthRem(readStorage(STORAGE_WIDTH, String(PLAY_LOG_WIDTH_DEFAULT_REM))),
        speakerCreatureId: readJournalSpeakerId(readStoredScenarioId()),
        messages: [],
        scenarios: [],
        speakers: [],
        members: [],
        playLogColor: null,
        resolvedColor: "slate-800",
        colorPalette: [],
        assignment: null,
        loading: false,
        sending: false,
        error: "",
        sheetCreatureId: null,
        sheetLevel: null,
        sheetScenarioIds: [],
        lastAfterId: 0,
        pollTimer: null,
        focusNonce: 0,
        pendingRollPrefix: false,
    }),
    getters: {
        lastMessageId(state) {
            const last = state.messages[state.messages.length - 1];
            return last?.id ? Number(last.id) : 0;
        },
        selectedSpeaker(state) {
            if (!state.speakerCreatureId) {
                return state.speakers.find((row) => row.key === "self") || null;
            }
            return state.speakers.find((row) => Number(row.creature_id) === Number(state.speakerCreatureId)) || null;
        },
    },
    actions: {
        persistPrefs() {
            writeStorage(STORAGE_OPEN, this.isOpen ? "1" : "0");
            writeStorage(STORAGE_PINNED, this.pinned ? "1" : "0");
            writeStorage(STORAGE_SCENARIO, this.scenarioId ? String(this.scenarioId) : "");
            writeStorage(`${STORAGE_MODE}.${journalScopeKey(this.scenarioId)}`, this.mode || "normal");
            writeStorage(STORAGE_WIDTH, String(this.widthRem));
            writeStorage(
                `${STORAGE_SPEAKER}.${journalScopeKey(this.scenarioId)}`,
                this.speakerCreatureId ? String(this.speakerCreatureId) : "",
            );
        },
        openPanel() {
            this.isOpen = true;
            this.persistPrefs();
            void this.refresh();
            this.startPoll();
        },
        closePanel() {
            this.isOpen = false;
            this.persistPrefs();
            this.stopPoll();
        },
        togglePanel() {
            if (this.isOpen) this.closePanel();
            else this.openPanel();
        },
        /**
         * @param {{ prefixRoll?: boolean }} [opts]
         */
        requestComposerFocus(opts = {}) {
            this.pendingRollPrefix = Boolean(opts.prefixRoll);
            this.focusNonce += 1;
            if (!this.isOpen) this.openPanel();
        },
        setPinned(value) {
            this.pinned = Boolean(value);
            this.persistPrefs();
        },
        togglePinned() {
            this.setPinned(!this.pinned);
        },
        setMode(mode) {
            this.mode = ["advantage", "disadvantage"].includes(mode) ? mode : "normal";
            this.persistPrefs();
        },
        /**
         * @param {number} rem
         */
        setWidthRem(rem) {
            this.widthRem = clampPlayLogWidthRem(rem);
            this.persistPrefs();
        },
        /**
         * @param {number|null} creatureId
         */
        setSpeakerCreatureId(creatureId) {
            const id = Number(creatureId);
            this.speakerCreatureId = Number.isFinite(id) && id > 0 ? id : null;
            this.persistPrefs();
        },
        /**
         * @param {number|null} scenarioId
         */
        setScenarioId(scenarioId) {
            const id = Number(scenarioId);
            this.persistPrefs();
            this.scenarioId = Number.isFinite(id) && id > 0 ? id : null;
            this.messages = [];
            this.lastAfterId = 0;
            this.mode = readJournalMode(this.scenarioId);
            this.speakerCreatureId = readJournalSpeakerId(this.scenarioId);
            this.persistPrefs();
            if (this.isOpen) void this.refresh();
        },
        /**
         * Contexte de la fiche Full courante.
         *
         * @param {{ creatureId?: number|string|null, level?: number|string|null, scenarioIds?: number[] }} ctx
         */
        setSheetContext(ctx = {}) {
            const creatureId = Number(ctx.creatureId);
            this.sheetCreatureId = Number.isFinite(creatureId) && creatureId > 0 ? creatureId : null;
            const level = Number(ctx.level);
            this.sheetLevel = Number.isFinite(level) && level > 0 ? level : null;
            this.sheetScenarioIds = Array.isArray(ctx.scenarioIds) ? ctx.scenarioIds : [];
        },
        clearSheetContext() {
            this.sheetCreatureId = null;
            this.sheetLevel = null;
            this.sheetScenarioIds = [];
            this.assignment = null;
        },
        /**
         * Présélectionne un scénario lié à la fiche s’il est accessible.
         *
         * @param {number[]} [ids]
         */
        async preferSheetScenario(ids = this.sheetScenarioIds) {
            await this.ensureScenarios();
            const wanted = (ids || []).map(Number).filter((id) => id > 0);
            const match = this.scenarios.find((row) => wanted.includes(Number(row.id)));
            if (match) this.setScenarioId(match.id);
        },
        async ensureScenarios() {
            if (this.scenarios.length) return;
            await this.refresh({ scenariosOnly: false });
        },
        listParams(afterId = null) {
            const params = {};
            if (this.scenarioId) params.scenario_id = this.scenarioId;
            if (afterId) params.after_id = afterId;
            return params;
        },
        applyListMeta(data) {
            if (Array.isArray(data.scenarios)) this.scenarios = data.scenarios;
            if (Array.isArray(data.speakers)) this.speakers = data.speakers;
            if (Array.isArray(data.members)) this.members = data.members;
            if (Array.isArray(data.color_palette)) this.colorPalette = data.color_palette;
            this.playLogColor = data.play_log_color ?? null;
            this.resolvedColor = data.resolved_color || "slate-800";
            if (
                this.speakerCreatureId
                && !this.speakers.some((row) => Number(row.creature_id) === Number(this.speakerCreatureId))
            ) {
                this.speakerCreatureId = null;
                this.persistPrefs();
            }
        },
        /**
         * @param {{ scenariosOnly?: boolean }} [opts]
         */
        async refresh(opts = {}) {
            this.loading = true;
            this.error = "";
            try {
                for (let attempt = 0; attempt < 2; attempt += 1) {
                    try {
                        const { data } = await axios.get(route("play-log.index"), {
                            params: this.listParams(),
                        });
                        this.applyListMeta(data);
                        if (this.scenarioId && !this.scenarios.some((row) => Number(row.id) === Number(this.scenarioId))) {
                            this.scenarioId = null;
                            this.persistPrefs();
                            continue;
                        }
                        if (!opts.scenariosOnly) {
                            this.messages = Array.isArray(data.messages) ? data.messages : [];
                            this.lastAfterId = this.lastMessageId;
                        }
                        return;
                    } catch (err) {
                        const status = err?.response?.status;
                        if (attempt === 0 && status === 403 && this.scenarioId) {
                            this.scenarioId = null;
                            this.messages = [];
                            this.persistPrefs();
                            continue;
                        }
                        this.error = err?.response?.data?.message || "Journal indisponible.";
                        return;
                    }
                }
            } finally {
                this.loading = false;
            }
        },
        async poll() {
            if (!this.isOpen) return;
            try {
                const afterId = this.lastMessageId || this.lastAfterId || null;
                const { data } = await axios.get(route("play-log.index"), {
                    params: this.listParams(afterId),
                });
                this.applyListMeta(data);
                const incoming = Array.isArray(data.messages) ? data.messages : [];
                if (!incoming.length) return;
                const known = new Set(this.messages.map((row) => Number(row.id)));
                for (const row of incoming) {
                    if (!known.has(Number(row.id))) this.messages.push(row);
                }
                this.lastAfterId = this.lastMessageId;
            } catch {
                /* poll silencieux */
            }
        },
        startPoll() {
            this.stopPoll();
            this.pollTimer = window.setInterval(() => {
                void this.poll();
            }, 3000);
        },
        stopPoll() {
            if (this.pollTimer) {
                window.clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        },
        /**
         * @param {object} message
         */
        pushMessage(message) {
            if (!message?.id) return;
            if (this.messages.some((row) => Number(row.id) === Number(message.id))) {
                this.messages = this.messages.map((row) =>
                    Number(row.id) === Number(message.id) ? { ...row, ...message } : row,
                );
                return;
            }
            this.messages.push(message);
            this.lastAfterId = this.lastMessageId;
        },
        /**
         * @param {string} body
         */
        async send(body) {
            this.sending = true;
            this.error = "";
            try {
                const { data } = await axios.post(route("play-log.store"), {
                    body,
                    scenario_id: this.scenarioId,
                    mode: this.mode,
                    speaker_creature_id: this.speakerCreatureId,
                });
                this.pushMessage(data.message);
                if (!this.isOpen) this.openPanel();
            } catch (err) {
                this.error = err?.response?.data?.message || err?.response?.data?.errors?.body?.[0] || "Envoi impossible.";
                throw err;
            } finally {
                this.sending = false;
            }
        },
        /**
         * @param {{
         *   source: string,
         *   key?: string|null,
         *   body?: string,
         *   creatureId?: number|null,
         *   level?: number|null,
         *   formula?: string|null,
         *   healthSign?: number|null,
         *   mode?: string|null,
         * }} payload
         * @returns {Promise<object|null>}
         */
        async rollFromSheet(payload) {
            const creatureId = Number(payload.creatureId ?? this.sheetCreatureId);
            if (!Number.isFinite(creatureId) || creatureId <= 0) return null;
            if (this.sheetScenarioIds.length) {
                await this.preferSheetScenario(this.sheetScenarioIds);
            }
            this.sending = true;
            this.error = "";
            try {
                const { data } = await axios.post(route("play-log.rolls"), {
                    creature_id: creatureId,
                    source: payload.source,
                    key: payload.key ?? null,
                    mode: payload.mode ?? this.mode,
                    scenario_id: this.scenarioId,
                    level: payload.level ?? this.sheetLevel,
                    body: payload.body ?? null,
                    formula: payload.formula ?? null,
                    health_sign: payload.healthSign ?? null,
                });
                this.pushMessage(data.message);
                if (!this.isOpen) this.openPanel();
                else this.startPoll();
                return data.message ?? null;
            } catch (err) {
                this.error = err?.response?.data?.message || "Jet impossible.";
                return null;
            } finally {
                this.sending = false;
            }
        },
        /**
         * @param {number} messageId
         * @param {string} body
         */
        async editMessage(messageId, body) {
            const { data } = await axios.patch(route("play-log.update", messageId), { body });
            this.pushMessage(data.message);
        },
        /**
         * @param {number} messageId
         * @param {string} mode
         */
        async reroll(messageId, mode) {
            const { data } = await axios.post(route("play-log.reroll", messageId), { mode });
            this.pushMessage(data.message);
            if (!this.isOpen) this.openPanel();
        },
        /**
         * @param {string|null} color
         * @param {number|null} [creatureId]
         */
        async saveColor(color, creatureId = null) {
            const { data } = await axios.patch(route("play-log.color"), {
                play_log_color: color,
                scenario_id: this.scenarioId,
                creature_id: creatureId,
            });
            if (!creatureId) {
                this.playLogColor = data.play_log_color ?? null;
            }
            await this.refresh();
        },
        /**
         * @param {number} creatureId
         */
        async loadAssignment(creatureId) {
            if (!this.scenarioId || !creatureId) {
                this.assignment = null;
                return;
            }
            try {
                const { data } = await axios.get(route("play-log.assignment.show"), {
                    params: {
                        scenario_id: this.scenarioId,
                        creature_id: creatureId,
                    },
                });
                this.assignment = data;
            } catch {
                this.assignment = null;
            }
        },
        /**
         * @param {number} creatureId
         * @param {number|null} [userId]
         */
        async assignCreature(creatureId, userId = null) {
            if (!this.scenarioId) return;
            const { data } = await axios.post(route("play-log.assignment.store"), {
                scenario_id: this.scenarioId,
                creature_id: creatureId,
                user_id: userId,
            });
            this.assignment = data.assignment ?? this.assignment;
            await this.refresh({ scenariosOnly: false });
        },
        /**
         * @param {number} creatureId
         */
        async unassignCreature(creatureId) {
            if (!this.scenarioId) return;
            const { data } = await axios.delete(route("play-log.assignment.destroy"), {
                data: {
                    scenario_id: this.scenarioId,
                    creature_id: creatureId,
                },
            });
            this.assignment = data.assignment ?? null;
            await this.refresh({ scenariosOnly: false });
        },
    },
});
