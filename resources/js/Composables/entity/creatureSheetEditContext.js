/**
 * Ouverture du modal de caractéristique depuis les blocs de la fiche Full.
 *
 * @example
 * const edit = injectCreatureSheetEdit()
 * edit?.openColumn("vitality")
 */
import { inject, provide } from "vue";

const KEY = Symbol("creatureSheetEdit");

/**
 * @param {{ canEdit: import('vue').ComputedRef<boolean>|boolean, openColumn: (column: string) => void, openCareer?: () => void, openCareerSkills?: () => void }} api
 */
export function provideCreatureSheetEdit(api) {
    provide(KEY, api);
}

/**
 * @returns {{ canEdit: import('vue').ComputedRef<boolean>|boolean, openColumn: (column: string) => void, openCareer?: () => void, openCareerSkills?: () => void, kind?: import('vue').ComputedRef<string>, lifeBump?: import('vue').Ref<{ seq: number, delta: number }> }|null}
 */
export function injectCreatureSheetEdit() {
    return inject(KEY, null);
}
