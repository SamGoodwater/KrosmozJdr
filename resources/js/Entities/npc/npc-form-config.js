/**
 * Configuration partagée du formulaire PNJ (édition).
 *
 * @module Entities/npc/npc-form-config
 */

import {
    getEntityStateOptions,
    getUserRoleOptions,
} from '@/Utils/Entity/SharedConstants';
import { NPC_LEVEL_HELP } from '@/Entities/npc/npc-catalog-filters';

/**
 * @param {Object} [options]
 * @param {Array<{ id: number, name: string }>} [options.breeds]
 * @param {Array<{ id: number, name: string }>} [options.specializations]
 * @returns {Record<string, object>}
 */
export function buildNpcFormFieldsConfig(options = {}) {
    const { breeds = [], specializations = [] } = options;

    return {
        image: {
            type: 'file',
            label: 'Image',
            required: false,
            accept: 'image/*',
            showInCompact: false,
            // Valeur sur la créature liée (pas sur la coquille npcs).
            sourceKey: 'creature.image',
        },
        name: {
            type: 'text',
            label: 'Nom',
            required: true,
            showInCompact: true,
            sourceKey: 'creature.name',
        },
        location: {
            type: 'text',
            label: 'Lieu',
            required: false,
            showInCompact: true,
            sourceKey: 'creature.location',
        },
        level: {
            type: 'text',
            label: 'Niveau',
            required: false,
            showInCompact: true,
            sourceKey: 'creature.level',
            help: NPC_LEVEL_HELP,
            helpIcon: true,
        },
        npc_role: {
            type: 'richtext',
            label: 'Rôle',
            required: false,
            showInCompact: false,
            help: 'Comment ce PNJ s’inscrit dans son milieu : le forgeron qui ne fournit que quelques clients, le troubadour qui connaît Sidimote et Brâkmar.',
        },
        size: {
            type: 'text',
            label: 'Taille',
            required: false,
            showInCompact: true,
            placeholder: '1,75 m, grand…',
        },
        weight: {
            type: 'text',
            label: 'Poids',
            required: false,
            showInCompact: true,
            placeholder: '70 kg',
        },
        age: { type: 'text', label: 'Âge', required: false, showInCompact: true },
        breed_id: {
            type: 'select',
            label: 'Classe',
            required: false,
            showInCompact: true,
            options: [
                { value: '', label: '—' },
                ...breeds.map((b) => ({ value: b.id, label: b.name })),
            ],
        },
        specialization_id: {
            type: 'select',
            label: 'Spécialisation',
            required: false,
            showInCompact: false,
            options: [
                { value: '', label: '—' },
                ...specializations.map((s) => ({ value: s.id, label: s.name })),
            ],
        },
        story: { type: 'richtext', label: 'Histoire', required: false, showInCompact: false },
        temperament: { type: 'richtext', label: 'Caractère', required: false, showInCompact: false },
        description: {
            type: 'richtext',
            label: 'Description physique',
            required: false,
            showInCompact: false,
            sourceKey: 'creature.description',
        },
        state: {
            type: 'select',
            label: 'État',
            required: false,
            showInCompact: true,
            options: getEntityStateOptions(),
            optionBadge: {
                enabled: true,
                leadingDot: 'entity-state',
                variant: 'soft',
            },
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
        id: { type: 'display', label: 'ID interne' },
    };
}

/** Sections formulaire — édition (grille sheet 2 cols ; liens pleine largeur). */
export const NPC_FORM_FIELD_SECTIONS_EDIT = [
    {
        id: 'general',
        title: 'Identité',
        subtitle: 'Image, nom, lieu et niveau.',
        fieldKeys: ['image', 'name', 'location', 'level'],
    },
    {
        id: 'profile',
        title: 'Profil',
        subtitle: 'Classe, spécialisation, style, taille, poids et âge.',
        fieldKeys: ['breed_id', 'specialization_id', 'size', 'weight', 'age'],
    },
    {
        id: 'narrative',
        title: 'Narratif',
        subtitle: 'Rôle, histoire, description physique et caractère.',
        span: 2,
        columns: 1,
        afterSlot: true,
        collapsedByDefault: true,
        collapsedActionLabel: 'Afficher',
        expandedActionLabel: 'Masquer',
        fieldKeys: ['npc_role', 'story', 'description', 'temperament'],
    },
    {
        id: 'admin',
        title: 'Métadonnées & droits',
        subtitle: 'Niveaux d’accès et identifiant.',
        lateSlot: true,
        collapsedByDefault: true,
        collapsedActionLabel: 'Afficher',
        expandedActionLabel: 'Masquer',
        fieldKeys: ['read_level', 'write_level', 'id'],
    },
];
