/**
 * Configuration partagée du formulaire monstre (édition).
 *
 * @module Entities/monster/monster-form-config
 */

import {
    getCreatureSizeOptions,
    getEntityStateOptions,
    getUserRoleOptions,
} from '@/Utils/Entity/SharedConstants';

/**
 * Champs alignés sur UpdateMonsterRequest.
 *
 * @returns {Record<string, object>}
 */
export function buildMonsterFormFieldsConfig() {
    return {
        image: {
            type: 'file',
            label: 'Image',
            required: false,
            accept: 'image/*',
            showInCompact: false,
            // Valeur sur la créature liée (pas sur la coquille monsters).
            sourceKey: 'creature.image',
        },
        size: {
            type: 'select',
            label: 'Taille',
            required: false,
            showInCompact: true,
            options: getCreatureSizeOptions(),
        },
        is_boss: {
            type: 'checkbox',
            label: 'Boss',
            required: false,
            showInCompact: true,
        },
        boss_pa: {
            type: 'number',
            label: 'PA légendaires',
            required: false,
            showInCompact: false,
            visibleWhen: { field: 'is_boss', value: true },
            tooltip:
                "Pool hors tour, utilisable entre deux tours d'autres créatures. Se recharge à la fin du tour du boss.",
        },
        life_formula: {
            type: 'text',
            label: 'Formule de PV (par niveau)',
            required: false,
            showInCompact: false,
            help: 'Gain d’un niveau, ex. 5 + 2d6 / 2. Le niveau 1 prend le maximum. Pas de parenthèses.',
        },
        monster_race_id: {
            type: 'number',
            label: 'Race (ID)',
            required: false,
            help: 'Identifiant de la race de monstre.',
        },
        state: {
            type: 'select',
            label: 'État',
            required: false,
            options: getEntityStateOptions(),
            optionBadge: {
                enabled: true,
                leadingDot: 'entity-state',
                variant: 'soft',
            },
        },
        auto_update: {
            type: 'checkbox',
            label: 'Mise à jour auto (scraping DofusDB)',
            required: false,
            uiIcon: 'fa-solid fa-arrows-rotate',
            uiColor: '#0284c7',
        },
        read_level: {
            type: 'select',
            label: 'Lecture (min.)',
            required: false,
            options: getUserRoleOptions(),
        },
        write_level: {
            type: 'select',
            label: 'Écriture (min.)',
            required: false,
            options: getUserRoleOptions(),
        },
        id: {
            type: 'display',
            label: 'ID interne',
        },
    };
}

/**
 * Sections formulaire — édition (grille sheet 2 cols).
 * Ligne 1 : Descriptif général (pleine largeur, image | champs) ;
 * kit/relations via `#after-sections` ; métadonnées en `afterSlot`.
 * Slot `#section-append-descriptif` : « Invocation issue de » si présente.
 */
export const MONSTER_FORM_FIELD_SECTIONS_EDIT = [
    {
        id: 'descriptif',
        title: 'Descriptif général',
        subtitle: 'Image, race, taille, formule de PV et boss. Nom / stats sur la créature liée.',
        span: 2,
        layout: 'media-aside',
        fieldKeys: [
            'image',
            'monster_race_id',
            'size',
            'life_formula',
            'is_boss',
            'boss_pa',
        ],
    },
    {
        id: 'admin',
        title: 'Métadonnées & droits',
        subtitle: 'Synchro et niveaux d’accès.',
        afterSlot: true,
        collapsedByDefault: true,
        collapsedActionLabel: 'Afficher',
        expandedActionLabel: 'Masquer',
        fieldKeys: ['auto_update', 'read_level', 'write_level', 'id'],
    },
];
