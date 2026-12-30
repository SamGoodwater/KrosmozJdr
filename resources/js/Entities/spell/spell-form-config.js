/**
 * Configuration partagée du formulaire sort (création + édition).
 *
 * @module Entities/spell/spell-form-config
 */

import { getEntityStateOptions, getUserRoleOptions, getSpellCategoryOptions } from '@/Utils/Entity/SharedConstants';
import { SPELL_RESOLUTION_MODE_OPTIONS, SPELL_TARGET_TYPE_OPTIONS } from '@/Entities/spell/spell-descriptors';
import { resolveSpellAttackSaveCharacteristicOptions } from '@/Entities/spell/spell-resolution-characteristic-options';

/**
 * Champs du formulaire (édition : inclut id / dates en lecture seule si `includeReadonlyMeta`).
 *
 * @param {Object} [options]
 * @param {boolean} [options.includeReadonlyMeta=true] - Faux pour la création
 * @returns {Record<string, object>}
 */
export function buildSpellFormFieldsConfig(options = {}) {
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
            showInCompact: false,
            accept: 'image/*',
            help: 'Illustration du sort. Formats courants : JPEG, PNG, WebP, GIF.',
        },
        image_filter: {
            type: 'spellImageFilter',
            label: 'Filtre d’image',
            required: false,
            showInCompact: false,
            help: 'Pour un sort élémentaire Dofus devenu basique : teinte beige ou violet, ou réglages libres. Image d’origine = aucun filtre.',
        },
        category: {
            type: 'select',
            label: 'Catégorie',
            required: false,
            options: getSpellCategoryOptions(),
            optionBadge: {
                enabled: true,
                color: 'auto',
                autoLabelFrom: 'label',
                autoScheme: 'labelHash',
                autoTone: 'light',
                variant: 'soft',
            },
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
            type: 'text',
            label: 'Niveau (formule ou valeur)',
            required: false,
            showInCompact: true,
        },
        pa: {
            type: 'text',
            label: 'Coût PA (formule ou valeur)',
            required: false,
            showInCompact: true,
        },
        pa_from_wakfu_reserve: {
            type: 'checkbox',
            label: 'PA depuis la réserve de Wakfu',
            help: 'Décoché (défaut) : PA du tour en combat (sorts de classe). Coché : coût pris dans la réserve (ex. sorts appris).',
            required: false,
            showInCompact: true,
        },
        effect: {
            type: 'textarea',
            label: 'Description des effets du sort',
            required: false,
            help: 'Texte libre pour décrire les effets. Le paramétrage détaillé (degrés, sous-effets, invocations…) se fait dans la section Effets après création ou sur la fiche du sort.',
        },
        element: {
            type: 'elementPrimaries',
            label: 'Élément(s)',
            required: false,
            help: '« Aucun » : sort non lié à un élément. Sinon, cochez les primaires (dont Sagesse et Vitalité) ; la valeur enregistrée est un masque 1–127.',
        },
        is_magic: {
            type: 'physiqueWakfu',
            label: 'Physique ou Wakfu',
            help: 'Physique : le sort puise dans la force physique. Wakfu : le sort puise dans le Wakfu (équivalent du « magique » côté Dofus).',
            required: false,
            showInCompact: true,
        },
        sight_line: {
            type: 'checkbox',
            label: 'Ligne de vue requise',
            required: false,
        },
        cast_in_line: {
            type: 'checkbox',
            label: 'Lancer uniquement en ligne',
            required: false,
        },
        cast_in_diagonal: {
            type: 'checkbox',
            label: 'Lancer en diagonale',
            required: false,
        },
        target_type: {
            type: 'select',
            label: 'Type de ciblage',
            required: false,
            options: SPELL_TARGET_TYPE_OPTIONS(),
            help: 'Déduit des triggers DofusDB lors du scraping.',
        },
        max_stack: {
            type: 'number',
            label: 'Cumul maximal',
            required: false,
            min: 0,
            max: 10,
            help: '0 = non limité.',
        },
        global_cooldown: {
            type: 'number',
            label: 'Temps de relance global',
            required: false,
            min: 0,
            max: 10,
        },
        allows_reaction: {
            type: 'checkbox',
            label: 'Utilisable en réaction',
            help: 'Si activé, le sort peut être lancé en réaction : une réaction par round et par créature ; les PA dépensés pour la réaction ne sont pas réattribués au début du tour suivant.',
            required: false,
            showInCompact: true,
        },
        casting_time: {
            type: 'text',
            label: "Temps d'incantation",
            required: false,
            showInCompact: true,
            help: 'Ex. instantané, 1 action, 10 min. Laisser vide si non renseigné.',
        },
        ritual_available: {
            type: 'checkbox',
            label: 'Rituel disponible',
            required: false,
            showInCompact: true,
        },
        cast_per_turn: {
            type: 'text',
            label: 'Lancers par tour',
            required: false,
        },
        cast_per_target: {
            type: 'text',
            label: 'Lancers par cible',
            required: false,
        },
        number_between_two_cast: {
            type: 'text',
            label: 'Délai entre deux lancers (tours)',
            required: false,
        },
        duration: {
            type: 'text',
            label: 'Durée de l\'effet',
            required: false,
            help: 'Durée globale du sort : instantané, 1 tour, 3 tours, concentration, etc.',
        },
        po_min: {
            type: 'poRange',
            label: 'Portée',
            required: false,
            placeholder: '4 ou 2-8',
            help: 'Une valeur seule fixe les deux bornes. Exemple : 2-8 pour une portée de 2 à 8.',
        },
        po_max: {
            type: 'hidden',
            label: 'PO max (stockage)',
            required: false,
        },
        area: {
            type: 'areaNotation',
            label: 'Zone',
            sourceKey: 'default_area',
            required: false,
            help: 'Zone par défaut utilisée lorsque le sort ne possède aucun degré.',
        },
        po_editable: {
            type: 'checkbox',
            label: 'Portée modifiable en jeu',
            required: false,
        },
        resolution_mode: {
            type: 'select',
            label: 'Mode de résolution',
            required: false,
            options: SPELL_RESOLUTION_MODE_OPTIONS(),
        },
        attack_characteristic_key: {
            type: 'select',
            label: 'Caractéristique d’attaque',
            required: false,
            options: resolveSpellAttackSaveCharacteristicOptions,
            optionBadge: {
                enabled: true,
                autoLabelFrom: 'label',
                variant: 'soft',
            },
            visibleWhen: { field: 'resolution_mode', value: 'attack_roll' },
        },
        save_characteristic_key: {
            type: 'select',
            label: 'Caractéristique de sauvegarde',
            required: false,
            options: resolveSpellAttackSaveCharacteristicOptions,
            optionBadge: {
                enabled: true,
                autoLabelFrom: 'label',
                variant: 'soft',
            },
            visibleWhen: { field: 'resolution_mode', value: 'saving_throw' },
        },
        save_dc_formula: {
            type: 'text',
            label: 'Formule du DD',
            required: false,
            visibleWhen: { field: 'resolution_mode', value: 'saving_throw' },
        },
        save_success_note: {
            type: 'textarea',
            label: 'Effet si la sauvegarde réussit',
            required: false,
            visibleWhen: { field: 'resolution_mode', value: 'saving_throw' },
        },
        spares_chosen_targets: {
            type: 'checkbox',
            label: 'Épargne',
            help: 'Au lancement, le lanceur choisit des créatures touchées (souvent ses allié·e·s) : elles ne subissent aucun dégât du sort, mais reçoivent ses autres effets (déplacement, état, retrait, bonus…), sans jet si elles consentent. Règle 3.3.2.3.',
            required: false,
            uiIcon: 'fa-solid fa-hand-holding-heart',
            uiColor: '#c026d3',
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
            help: 'Activer seulement si un ID DofusDB est renseigné pour permettre la synchro automatique.',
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

/** Sections formulaire — édition : description, globales, cast de base (si pas de degrés), métadonnées. */
export const SPELL_FORM_FIELD_SECTIONS_EDIT = [
    {
        id: 'general',
        title: 'Description du sort',
        subtitle: 'Nom, texte et illustration.',
        fieldKeys: ['name', 'description', 'image', 'image_filter', 'effect'],
    },
    {
        id: 'global_properties',
        title: 'Propriétés hors degrés',
        subtitle: 'Catégorie, types, éléments, ciblage, résolution — non surchargées par les degrés.',
        fieldKeys: [
            'category',
            'state',
            'spellTypes',
            'is_magic',
            'pa_from_wakfu_reserve',
            'element',
            'target_type',
            'ritual_available',
            'allows_reaction',
            'resolution_mode',
            'attack_characteristic_key',
            'save_characteristic_key',
            'save_dc_formula',
            'save_success_note',
            'spares_chosen_targets',
        ],
    },
    {
        id: 'base_cast_properties',
        title: 'Propriétés communes avec les degrés',
        subtitle:
            'Valeurs par défaut du sort, surchargées par les degrés lorsqu’ils existent.',
        collapsedByDefault: true,
        collapsedActionLabel: 'Afficher',
        expandedActionLabel: 'Masquer',
        fieldKeys: [
            'level',
            'pa',
            'po_min',
            'po_editable',
            'area',
            'sight_line',
            'cast_in_line',
            'cast_in_diagonal',
            'max_stack',
            'global_cooldown',
            'casting_time',
            'duration',
            'cast_per_turn',
            'cast_per_target',
            'number_between_two_cast',
        ],
    },
    {
        id: 'metadata',
        title: 'Métadonnées',
        subtitle: 'Identifiants externes, synchro, niveaux d’accès et horodatage.',
        collapsedByDefault: true,
        collapsedActionLabel: 'Afficher',
        expandedActionLabel: 'Masquer',
        lateSlot: true,
        span: 2,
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

/** Sections formulaire — création (pas d’ID / dates). */
export const SPELL_FORM_FIELD_SECTIONS_CREATE = [
    SPELL_FORM_FIELD_SECTIONS_EDIT[0],
    SPELL_FORM_FIELD_SECTIONS_EDIT[1],
    SPELL_FORM_FIELD_SECTIONS_EDIT[2],
    {
        id: 'admin',
        title: 'Métadonnées & droits',
        subtitle: 'Identifiants externes, synchro et niveaux d’accès.',
        collapsedByDefault: true,
        lateSlot: true,
        span: 2,
        fieldKeys: ['official_id', 'dofusdb_id', 'auto_update', 'read_level', 'write_level'],
    },
];

/**
 * Valeurs par défaut pour la création d’un sort (alignées modèle / StoreSpellRequest).
 * `auto_update` à false tant qu’aucun ID DofusDB n’est associé au scraping.
 *
 * @returns {Record<string, unknown>}
 */
/**
 * Fusionne le champ `spellTypes` (IDs multiples) pour les formulaires sort.
 *
 * @param {Record<string, object>} baseConfig
 * @param {Array<{ id: number, name: string, color?: string|null, icon?: string|null }>} availableSpellTypes
 * @returns {Record<string, object>}
 */
export function mergeSpellTypesFieldIntoSpellFormConfig(baseConfig, availableSpellTypes = []) {
    const options = (availableSpellTypes || []).map((t) => ({
        value: Number(t.id),
        label: String(t.name ?? `#${t.id}`),
        color: t.color ?? null,
        icon: t.icon != null && String(t.icon).trim() !== '' ? String(t.icon) : null,
    }));
    return {
        ...baseConfig,
        spellTypes: {
            type: 'spellTypesMulti',
            label: 'Types de sort',
            required: false,
            help: 'Plusieurs types possibles pour un même sort (ex. offensif + entrave).',
            options,
        },
    };
}

export function getSpellCreateDefaultEntity() {
    return {
        name: '',
        description: '',
        effect: '',
        level: '1',
        pa: '3',
        pa_from_wakfu_reserve: false,
        po_min: '1',
        po_max: '1',
        area: 'point',
        po_editable: true,
        cast_per_turn: '1',
        cast_per_target: '0',
        sight_line: true,
        cast_in_line: false,
        cast_in_diagonal: false,
        target_type: null,
        max_stack: 0,
        global_cooldown: 0,
        allows_reaction: false,
        casting_time: '',
        ritual_available: false,
        number_between_two_cast: '0',
        duration: '',
        element: null,
        category: 1,
        spellTypes: [],
        is_magic: true,
        resolution_mode: 'attack_roll',
        attack_characteristic_key: '',
        save_characteristic_key: '',
        save_dc_formula: '',
        save_success_note: '',
        spares_chosen_targets: false,
        state: 'draft',
        read_level: 0,
        write_level: 3,
        auto_update: false,
        official_id: '',
        dofusdb_id: '',
        image: '',
        image_filter: null,
    };
}
