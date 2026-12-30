/**
 * Configuration partagée du formulaire capacité (création + édition).
 *
 * @module Entities/capability/capability-form-config
 */

import { getEntityStateOptions, getUserRoleOptions } from '@/Utils/Entity/SharedConstants';

/**
 * Champs du formulaire (édition : inclut id / dates en lecture seule si `includeReadonlyMeta`).
 *
 * @param {Object} [options]
 * @param {boolean} [options.includeReadonlyMeta=true]
 * @returns {Record<string, object>}
 */
export function buildCapabilityFormFieldsConfig(options = {}) {
    const { includeReadonlyMeta = true } = options;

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
            help: 'Illustration de la capacité.',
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
        element: {
            type: 'elementPrimaries',
            label: 'Élément(s)',
            required: false,
            help: '« Aucun » : capacité non liée à un élément. Sinon, cochez les primaires (dont Sagesse et Vitalité) ; la valeur enregistrée est un masque 1–127.',
        },
        level: {
            type: 'text',
            label: 'Niveau (formule ou valeur)',
            required: false,
            showInCompact: true,
        },
        pa: {
            type: 'text',
            label: 'Coût PA',
            required: false,
            showInCompact: true,
        },
        pa_from_wakfu_reserve: {
            type: 'checkbox',
            label: 'PA depuis la réserve de Wakfu',
            help: 'Coché : le coût est pris dans la réserve (règle habituelle des capacités). Décoché : PA du tour comme un sort de classe.',
            required: false,
            showInCompact: true,
        },
        po: {
            type: 'text',
            label: 'Portée (PO)',
            required: false,
            showInCompact: true,
        },
        po_editable: {
            type: 'checkbox',
            label: 'Portée modifiable en jeu',
            required: false,
        },
        effect: {
            type: 'richtext',
            label: 'Effets (texte riche)',
            required: false,
            help: 'Contrairement aux sorts, pas d’éditeur d’effets structurés : décrivez les effets ici.',
            /** Passé à {@link RichTextEditorField} (zone d’édition plus haute sur la fiche pleine largeur). */
            richEditorHeight: 'min-h-[300px] md:min-h-[420px]',
        },
        time_before_use_again: {
            type: 'text',
            label: 'Temps avant réutilisation',
            required: false,
        },
        casting_time: {
            type: 'text',
            label: "Temps d'incantation",
            required: false,
        },
        duration: {
            type: 'text',
            label: 'Durée',
            required: false,
        },
        is_magic: {
            type: 'physiqueWakfu',
            label: 'Physique ou Wakfu',
            help: 'Physique : la capacité puise dans la force physique. Wakfu : la capacité puise dans le Wakfu (équivalent du « magique » côté Dofus).',
            required: false,
            showInCompact: true,
        },
        ritual_available: {
            type: 'checkbox',
            label: 'Rituel disponible',
            required: false,
        },
        is_passive: {
            type: 'checkbox',
            label: 'Capacité passive',
            required: false,
            help: 'À cocher pour une capacité passive, typiquement sans coût PA/PO ni lancer actif.',
        },
        powerful: {
            type: 'text',
            label: 'Puissance / notation',
            required: false,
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
        id: {
            type: 'display',
            label: 'ID interne',
        },
        created_at: {
            type: 'display',
            label: 'Créé le',
        },
        updated_at: {
            type: 'display',
            label: 'Modifié le',
        },
    };
}

/** Sections formulaire — édition (fiche capacité ; état dans le header). */
export const CAPABILITY_FORM_FIELD_SECTIONS_EDIT = [
    {
        id: 'general',
        title: 'Généralités',
        subtitle: 'Nom, description, visuel, élément et nature Physique / Wakfu.',
        fieldKeys: ['name', 'description', 'image', 'element', 'is_magic'],
    },
    {
        id: 'cost_effect',
        title: 'Coût et portée',
        subtitle: 'Niveau, PA (réserve ou tour), PO et portée modulable en jeu.',
        fieldKeys: ['level', 'pa', 'pa_from_wakfu_reserve', 'po', 'po_editable'],
    },
    {
        id: 'gameplay',
        title: 'Déroulé & spécificités',
        subtitle: 'Relance, incantation, durée, rituel, passif, puissance.',
        collapsedByDefault: true,
        collapsedActionLabel: 'Afficher',
        expandedActionLabel: 'Masquer',
        fieldKeys: [
            'time_before_use_again',
            'casting_time',
            'duration',
            'ritual_available',
            'is_passive',
            'powerful',
        ],
    },
    {
        id: 'effect_richtext',
        title: 'Effets (texte riche)',
        subtitle: 'Description mécanique en texte riche.',
        span: 2,
        columns: 1,
        fieldKeys: ['effect'],
    },
    {
        id: 'admin',
        title: 'Métadonnées & droits',
        subtitle: 'Niveaux d’accès et horodatage.',
        collapsedByDefault: true,
        collapsedActionLabel: 'Afficher',
        expandedActionLabel: 'Masquer',
        lateSlot: true,
        span: 2,
        fieldKeys: ['read_level', 'write_level', 'id', 'created_at', 'updated_at'],
    },
];

/** Sections formulaire — création (sans id / dates). */
export const CAPABILITY_FORM_FIELD_SECTIONS_CREATE = [
    CAPABILITY_FORM_FIELD_SECTIONS_EDIT[0],
    CAPABILITY_FORM_FIELD_SECTIONS_EDIT[1],
    CAPABILITY_FORM_FIELD_SECTIONS_EDIT[2],
    CAPABILITY_FORM_FIELD_SECTIONS_EDIT[3],
    {
        id: 'admin',
        title: 'Métadonnées & droits',
        subtitle: 'Niveaux d’accès.',
        collapsedByDefault: true,
        lateSlot: true,
        span: 2,
        fieldKeys: ['read_level', 'write_level'],
    },
];

/**
 * Valeurs par défaut à la création (alignées StoreCapabilityRequest / modèle).
 *
 * @returns {Record<string, unknown>}
 */
export function getCapabilityCreateDefaultEntity() {
    return {
        name: '',
        description: '',
        effect: '',
        level: '1',
        pa: '0',
        pa_from_wakfu_reserve: true,
        po: '0',
        po_editable: true,
        time_before_use_again: '',
        casting_time: '',
        duration: '',
        element: null,
        is_magic: false,
        ritual_available: false,
        is_passive: false,
        powerful: '',
        state: 'draft',
        read_level: 0,
        write_level: 3,
        image: '',
    };
}
