/**
 * Utilitaire pour parser une chaîne level en options pour sélecteur.
 *
 * @description
 * Le niveau est la seule caractéristique qui accepte un domaine variable : nombre, liste,
 * fourchette ou dé, éventuellement dans une formule. Cet utilitaire s'appuie sur la grammaire
 * partagée ({@link formulaGrammar}) et reste aligné sur LevelDomainResolver côté serveur :
 * niveaux jouables entre 1 et 30, 20 options au plus, défaut = le plus petit niveau.
 *
 * Utilisé par CharacteristicsCard / useCreatureLevelSelection quand le level est variable.
 * Retourne { options: number[], defaultLevel: number|null }.
 *
 * @example
 * useCharacteristicLevel('5')            → { options: [5], defaultLevel: 5 }
 * useCharacteristicLevel('2;4;5;7')      → { options: [2,4,5,7], defaultLevel: 2 }
 * useCharacteristicLevel('1|5')          → { options: [1,2,3,4,5], defaultLevel: 1 }
 * useCharacteristicLevel('1d4')          → { options: [1,2,3,4], defaultLevel: 1 }
 * useCharacteristicLevel('[5-8]')        → { options: [5,6,7,8], defaultLevel: 5 }
 * useCharacteristicLevel('{8 + [1d4]}')  → { options: [9,10,11,12], defaultLevel: 9 }
 * useCharacteristicLevel('{[pa] * 2}')   → { options: [1], defaultLevel: 1 } (non énumérable)
 */

import { enumerateFormulaOutcomes } from '@/Utils/characteristic/formulaGrammar';
import { expandLevelDomain } from '@/Utils/characteristic/levelSyntax';

/** Nombre maximal de niveaux proposés (aligné sur LevelDomainResolver::MAX_LEVELS). */
export const MAX_LEVEL_OPTIONS = 20;

/** Bornes des niveaux jouables (LevelDomainResolver::MIN/MAX_PLAYABLE_LEVEL). */
export const MIN_PLAYABLE_LEVEL = 1;
export const MAX_PLAYABLE_LEVEL = 30;

/**
 * Ramène les écritures historiques (`1d4`, `[5-8]`, `5-8`) à la forme canonique `{...}`.
 *
 * @param {string} raw
 * @returns {string}
 */
function normalizeLegacySyntax(raw) {
    if (raw.startsWith('{') || /^-?\d+(\.\d+)?$/.test(raw)) return raw;
    if (/^\[?\s*\d+\s*(?:-|–|\.\.)\s*\d+\s*\]?$/.test(raw)) return `{[${raw.replace(/[[\]]/g, '').trim()}]}`;
    if (/^\d*[dD]\d+$/.test(raw)) return `{${raw}}`;

    return raw;
}

/**
 * @param {number} value
 * @returns {boolean}
 */
function isPlayable(value) {
    return Number.isInteger(value) && value >= MIN_PLAYABLE_LEVEL && value <= MAX_PLAYABLE_LEVEL;
}

/**
 * Liste explicite de niveaux (`2;4;5;7`, ou l'ancienne `1,2,5`) : entiers jouables, dédoublonnés et triés.
 * Retourne null si la saisie n'est pas une liste (au moins un séparateur).
 *
 * @param {string|number|null|undefined} raw
 * @returns {number[]|null}
 */
export function parseLevelList(raw) {
    const value = String(raw ?? '');
    if (!/^\s*\d+\s*(?:[,;]\s*\d+\s*)+[,;]?\s*$/.test(value)) return null;

    const levels = value
        .split(/[,;]/)
        .map((part) => part.trim())
        .filter((part) => part !== '')
        .map((part) => parseInt(part, 10))
        .filter(isPlayable);

    return [...new Set(levels)].sort((a, b) => a - b);
}

/**
 * Domaine de niveau énumérable sans variables (plage, dé nu) — pas le mode « Brut ».
 *
 * @param {string} raw
 * @returns {boolean}
 */
function isEnumerableLevelDomain(raw) {
    if (parseLevelList(raw) !== null) return true;
    if (/^\[?\s*\d+\s*(?:-|–|\.\.)\s*\d+\s*\]?$/.test(raw)) return true;
    if (/^\{\[\s*\d+\s*(?:-|–|\.\.)\s*\d+\s*\]\}$/.test(raw)) return true;
    if (/^\d*[dD]\d+$/.test(raw) || /^\{\d*[dD]\d+\}$/.test(raw)) return true;
    return expandLevelDomain(raw) !== null;
}

/**
 * Le niveau saisi est-il une vraie formule (ex. `{[invocateur]/2}`), hors nombre / liste / plage / dé ?
 *
 * @param {string|number|null|undefined} levelStr
 * @returns {boolean}
 */
export function isLevelFormula(levelStr) {
    const raw = String(levelStr ?? '').trim();
    if (raw === '' || /^\d+$/.test(raw)) return false;
    if (isEnumerableLevelDomain(raw)) return false;

    return true;
}

/**
 * @param {string|number|null|undefined} levelStr
 * @param {number} maxOptions
 * @returns {{ options: number[], defaultLevel: number|null }}
 */
export function useCharacteristicLevel(levelStr, maxOptions = MAX_LEVEL_OPTIONS) {
    const raw = String(levelStr ?? '').trim();
    if (raw === '') return { options: [], defaultLevel: null };

    const list = parseLevelList(raw);
    let options;
    if (list !== null) {
        options = list.slice(0, maxOptions);
    } else {
        const expanded = expandLevelDomain(raw, maxOptions);
        const outcomes = expanded ?? enumerateFormulaOutcomes(normalizeLegacySyntax(raw), {}, maxOptions);
        options = [...new Set(outcomes.map((value) => Math.round(value)).filter(isPlayable))].sort(
            (a, b) => a - b,
        );
    }
    // Formule non énumérable (ou hors bornes) : repli sur le niveau 1, comme le serveur.
    if (options.length === 0) options = [MIN_PLAYABLE_LEVEL];

    return { options, defaultLevel: options[0] };
}
