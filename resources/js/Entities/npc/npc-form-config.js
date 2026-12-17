/**
 * Configuration partagée du formulaire PNJ (édition).
 *
 * @module Entities/npc/npc-form-config
 */

import {
    getCreatureSizeOptions,
    getEntityStateOptions,
    getUserRoleOptions,
} from '@/Utils/Entity/SharedConstants';

const ROLE_OPTIONS = [
    { value: '', label: '—' },
    { value: 'social', label: 'Social' },
    { value: 'merchant', label: 'Marchand' },
    { value: 'guard', label: 'Garde' },
    { value: 'ally', label: 'Allié' },
    { value: 'enemy', label: 'Ennemi' },
    { value: 'other', label: 'Autre' },
];

const HOSTILITY_OPTIONS = [
    { value: 0, label: 'Amical' },
    { value: 1, label: 'Curieux' },
    { value: 2, label: 'Neutre' },
    { value: 3, label: 'Hostile' },
    { value: 4, label: 'Agressif' },
];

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
        },
        hostility: {
            type: 'select',
            label: 'Hostilité',
            required: false,
            showInCompact: true,
            options: HOSTILITY_OPTIONS,
            sourceKey: 'creature.hostility',
        },
        intimidation_ability: {
            type: 'select',
            label: 'Intimidation (caractéristique)',
            required: false,
            showInCompact: false,
            options: [
                { value: 'strength', label: 'Force' },
                { value: 'chance', label: 'Chance' },
            ],
            sourceKey: 'creature.intimidation_ability',
        },
        npc_role: {
            type: 'select',
            label: 'Rôle',
            required: false,
            showInCompact: true,
            options: ROLE_OPTIONS,
        },
        size: {
            type: 'select',
            label: 'Taille',
            required: false,
            showInCompact: true,
            options: getCreatureSizeOptions(),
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
        story: { type: 'textarea', label: 'Histoire', required: false, showInCompact: false },
        historical: { type: 'textarea', label: 'Historique', required: false, showInCompact: false },
        description: {
            type: 'textarea',
            label: 'Description',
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
        subtitle: 'Image, nom, lieu, niveau, rôle et hostilité.',
        fieldKeys: ['image', 'name', 'location', 'level', 'hostility', 'intimidation_ability', 'npc_role'],
    },
    {
        id: 'profile',
        title: 'Profil',
        subtitle: 'Taille et âge.',
        fieldKeys: ['size', 'age'],
    },
    {
        id: 'links',
        title: 'Classe & spécialisation',
        subtitle: 'Liens vers la classe et la voie.',
        span: 2,
        columns: 1,
        fieldKeys: ['breed_id', 'specialization_id'],
    },
    {
        id: 'narrative',
        title: 'Narratif',
        subtitle: 'Histoire, historique et description.',
        span: 2,
        columns: 1,
        collapsedByDefault: true,
        collapsedActionLabel: 'Afficher',
        expandedActionLabel: 'Masquer',
        fieldKeys: ['story', 'historical', 'description'],
    },
    {
        id: 'admin',
        title: 'Métadonnées & droits',
        subtitle: 'Niveaux d’accès et identifiant.',
        collapsedByDefault: true,
        collapsedActionLabel: 'Afficher',
        expandedActionLabel: 'Masquer',
        fieldKeys: ['read_level', 'write_level', 'id'],
    },
];
