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

export const usePlayLogStore = defineStore("playLog", {
    state: () => ({
        isOpen: readStorage(STORAGE_OPEN, "0") === "1",
        pinned: readStorage(STORAGE_PINNED, "0") === "1",
        scenarioId: (() => {
            const raw = readStorage(STORAGE_SCENARIO, "");
            const id = Number(raw);
            return Number.isFinite(id) && id > 0 ? id : null;
        })(),
        mode: ["advantage", "disadvantage"].includes(readStorage(STORAGE_MODE, "normal"))
            ? readStorage(STORAGE_MODE, "normal")
            : "normal",
        messages: [],
        scenarios: [],
        loading: false,
        sending: false,
        error: "",
        sheetCreatureId: null,
        sheetLevel: null,
        sheetScenarioIds: [],
        lastAfterId: 0,
        pollTimer: null,
    }),
    getters: {
        lastMessageId(state) {
            const last = state.messages[state.messages.length - 1];
            return last?.id ? Number(last.id) : 0;
        },
    },
    actions: {
        persistPrefs() {
            writeStorage(STORAGE_OPEN, this.isOpen ? "1" : "0");
            writeStorage(STORAGE_PINNED, this.pinned ? "1" : "0");
            writeStorage(STORAGE_SCENARIO, this.scenarioId ? String(this.scenarioId) : "");
            writeStorage(STORAGE_MODE, this.mode || "normal");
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
         * @param {number|null} scenarioId
         */
        setScenarioId(scenarioId) {
            const id = Number(scenarioId);
            this.scenarioId = Number.isFinite(id) && id > 0 ? id : null;
            this.messages = [];
            this.lastAfterId = 0;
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
                        this.scenarios = Array.isArray(data.scenarios) ? data.scenarios : [];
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
                if (Array.isArray(data.scenarios)) this.scenarios = data.scenarios;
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
                });
                this.pushMessage(data.message);
                if (!this.isOpen) this.openPanel();
            } catch (err) {
                this.error = err?.response?.data?.message || "Envoi impossible.";
                throw err;
            } finally {
                this.sending = false;
            }
        },
        /**
         * @param {{ source: string, key?: string|null, body?: string, creatureId?: number|null, level?: number|null }} payload
         */
        async rollFromSheet(payload) {
            const creatureId = Number(payload.creatureId ?? this.sheetCreatureId);
            if (!Number.isFinite(creatureId) || creatureId <= 0) return;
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
                    mode: this.mode,
                    scenario_id: this.scenarioId,
                    level: payload.level ?? this.sheetLevel,
                    body: payload.body ?? null,
                });
                this.pushMessage(data.message);
                if (!this.isOpen) this.openPanel();
                else this.startPoll();
            } catch (err) {
                this.error = err?.response?.data?.message || "Jet impossible.";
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
    },
});
