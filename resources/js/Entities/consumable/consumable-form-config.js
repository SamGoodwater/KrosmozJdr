/**
 * Configuration partagée du formulaire consommable (édition).
 *
 * @module Entities/consumable/consumable-form-config
 */

import {
    getEntityStateOptions,
    getRarityOptions,
    getUserRoleOptions,
} from '@/Utils/Entity/SharedConstants';

/**
 * @param {Object} [options]
 * @param {boolean} [options.includeReadonlyMeta=true]
 * @param {Array<{ id: number, name: string }>} [options.consumableTypes]
 * @returns {Record<string, object>}
 */
export function buildConsumableFormFieldsConfig(options = {}) {
    const { includeReadonlyMeta = true, consumableTypes = [] } = options;

    const typeOptions = (consumableTypes || []).map((t) => ({
        value: t.id,
        label: t.name || `Type #${t.id}`,
    }));

    const base = {
        name: {
            type: 'text',
            label: 'Nom',
            required: true,
            showInCompact: true,
        },
        description: {
            type: 'textarea',
            label: 'Description',
            required: false,
            showInCompact: false,
        },
        image: {
            type: 'file',
            label: 'Image',
            required: false,
            accept: 'image/*',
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
        level: {
            type: 'number',
            label: 'Niveau',
            required: false,
            showInCompact: true,
        },
        rarity: {
            type: 'select',
            label: 'Rareté',
            required: false,
            showInCompact: true,
            options: getRarityOptions().map(({ value, label }) => ({ value, label })),
        },
        consumable_type_id: typeOptions.length
            ? {
                  type: 'select',
                  label: 'Type de consommable',
                  required: false,
                  showInCompact: true,
                  options: typeOptions,
                  searchable: true,
              }
            : {
                  type: 'number',
                  label: 'Type (ID)',
                  required: false,
                  help: 'Identifiant du type de consommable.',
              },
        official_id: {
            type: 'text',
            label: 'ID officiel',
            required: false,
        },
        dofusdb_id: {
            type: 'text',
            label: 'ID DofusDB',
            required: false,
        },
        auto_update: {
            type: 'checkbox',
            label: 'Mise à jour auto (scraping DofusDB)',
            help: 'Activer seulement si un ID DofusDB est renseigné.',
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
    };

    if (!includeReadonlyMeta) {
        return { ...base };
    }

    return {
        ...base,
        id: { type: 'display', label: 'ID interne' },
        created_at: { type: 'display', label: 'Créé le' },
        updated_at: { type: 'display', label: 'Modifié le' },
    };
}

/**
 * Sections formulaire — édition (aligné équipements : stats → bonus/recette → métadonnées).
 * Slot `#section-append-general` : accès / usage du consommable (portée, zone, durée, délai).
 * Distinct des timings d’une capacité ou d’un effet complexe liés en bonus.
 */
export const CONSUMABLE_FORM_FIELD_SECTIONS_EDIT = [
    {
        id: 'general',
        title: 'Généralités',
        subtitle: 'Nom, description, visuel et conditions d’accès.',
        fieldKeys: ['name', 'description', 'image'],
    },
    {
        id: 'stats',
        title: 'Caractéristiques',
        subtitle: 'Niveau, rareté et type de consommable.',
        fieldKeys: ['level', 'rarity', 'consumable_type_id'],
    },
    {
        id: 'admin',
        title: 'Métadonnées & droits',
        subtitle: 'Identifiants externes, synchro, niveaux d’accès et horodatage.',
        collapsedByDefault: true,
        collapsedActionLabel: 'Afficher',
        expandedActionLabel: 'Masquer',
        afterSlot: true,
        fieldKeys: [
            'official_id',
            'dofusdb_id',
            'auto_update',
            'read_level',
            'write_level',
            'id',
            'created_at',
            'updated_at',
        ],
    },
];
