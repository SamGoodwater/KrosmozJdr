/**
 * Pont entre l’éditeur de caracs et l’aside « formule de PV » (monstre).
 *
 * @description
 * Évite un `<Teleport to="#monster-life-dice-tools">` dans un arbre qui se
 * recalcule à chaque aperçu runtime : ce patch Teleport provoquait
 * `Cannot set properties of null (setting '__vnode')` et gelait l’édition.
 *
 * @example
 * const bridge = useCreatureLifeDiceToolsBridge();
 * bridge.active = true;
 * bridge.openCalculator = () => { calculatorOpen.value = true; };
 */
import { reactive } from "vue";

/** @type {{
 *   active: boolean,
 *   lifeDiceTotal: string|number,
 *   lifeDiceTotalError: string,
 *   openCalculator: (() => void)|null,
 * }} */
const state = reactive({
    active: false,
    lifeDiceTotal: "",
    lifeDiceTotalError: "",
    openCalculator: null,
});

/**
 * @returns {typeof state}
 */
export function useCreatureLifeDiceToolsBridge() {
    return state;
}
