/**
 * Surbrillance des valeurs qui changent quand on change le niveau d’un sort.
 *
 * Le parent fournit un instantané (coût, portée, zone, lancers, effets).
 * Chaque `DegreeValueFlash` dont la clé a changé s’allume puis s’éteint.
 *
 * @see resources/js/Pages/Atoms/feedback/DegreeValueFlash.vue
 */
import { provide, ref, watch } from 'vue';
import { buildSpellResolutionFormula } from '@/Utils/Entity/spellResolutionFormula';
import { readPaFromWakfuReserve, readSpellField } from '@/Utils/Entity/spellMinimalUsageDisplay';

export const DEGREE_FLASH_KEY = Symbol('degreeValueFlash');

const FLASH_MS = 1600;

/**
 * Clé stable d’une ligne d’effet dans l’instantané et dans le journal.
 *
 * @param {object|null|undefined} row
 * @param {number} [index]
 * @returns {string}
 */
export function effectFlashKey(row, index = 0) {
    const id = row?.order != null && row.order !== '' ? row.order : index;
    return `effect:${id}`;
}

/**
 * @param {object|null|undefined} row
 * @returns {string}
 */
function effectRowSignature(row) {
    const sub = row?.sub_effect ?? {};
    return JSON.stringify({
        slug: sub.slug ?? sub.type_slug ?? row?.type_slug ?? '',
        element: row?.element ?? row?.params?.characteristic ?? '',
        params: row?.params ?? null,
        area: row?.area ?? '',
        crit: Boolean(row?.crit_only),
    });
}

/**
 * Instantané des textes qui dépendent du degré actif.
 *
 * @param {object|null|undefined} entity - Sort déjà vu au degré actif
 * @param {{ area?: string, rows?: Array<object> }|null|undefined} degree
 * @returns {Record<string, string>}
 */
export function buildSpellDegreeFlashSnapshot(entity, degree) {
    const read = (camel, snake) => {
        const value = readSpellField(entity, camel, snake);
        return value == null ? '' : String(value);
    };
    const rows = Array.isArray(degree?.rows) ? degree.rows : [];
    const formula = entity ? buildSpellResolutionFormula(entity) : { lines: [] };
    const resolution = (formula.lines || [])
        .map((line) =>
            [...(line.leftHeadline || []), ...(line.rightHeadline || [])]
                .map((part) => (part?.text != null ? String(part.text) : ''))
                .join(''),
        )
        .join('\n');

    const snap = {
        pa: `${read('pa', 'pa')}|${readPaFromWakfuReserve(entity, false) ? '1' : '0'}`,
        po: [
            read('po', 'po'),
            read('poMin', 'po_min'),
            read('poMax', 'po_max'),
            read('poEditable', 'po_editable'),
            read('sightLine', 'sight_line'),
        ].join('|'),
        area: degree?.area != null ? String(degree.area) : read('area', 'area'),
        casts: [
            read('castPerTurn', 'cast_per_turn'),
            read('castPerTarget', 'cast_per_target'),
            read('numberBetweenTwoCast', 'number_between_two_cast'),
        ].join('|'),
        duration: read('castingTime', 'casting_time'),
        resolution,
    };

    rows.forEach((row, index) => {
        snap[effectFlashKey(row, index)] = effectRowSignature(row);
    });

    return snap;
}

/**
 * @param {import('vue').WatchSource<Record<string, string>>} snapshot
 */
export function provideDegreeFlash(snapshot) {
    const names = ref(new Set());
    const generation = ref(0);
    let timer = null;

    watch(snapshot, (next, prev) => {
        if (!prev || !next) return;
        const changed = new Set();
        const keys = new Set([...Object.keys(prev), ...Object.keys(next)]);
        for (const key of keys) {
            if (prev[key] !== next[key]) changed.add(key);
        }
        if (changed.size === 0) return;
        generation.value += 1;
        names.value = changed;
        clearTimeout(timer);
        timer = setTimeout(() => {
            names.value = new Set();
        }, FLASH_MS);
    });

    provide(DEGREE_FLASH_KEY, { names, generation });
}
