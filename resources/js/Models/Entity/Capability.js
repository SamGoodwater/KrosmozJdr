/**
 * Modèle Capability pour le frontend
 * 
 * @description
 * Classe pour normaliser et manipuler les données de capability côté frontend.
 * 
 * @example
 * const capability = new Capability(props.capability);
 * console.log(capability.name); // Accès normalisé
 */
import { BaseModel } from '../BaseModel';
import { buildCharacteristicEffectCell } from '@/Composables/entity/useCharacteristicEffectFormatter';
import { getByDbColumnMap } from '@/Composables/store/useCharacteristicsStore';
import { isPoCac, PO_CAC_ICON, PO_CAC_LABEL, resolveDef, shouldHideCharacteristicLine } from '@/Composables/entity/useCharacteristicDisplay';
import { getFormatter } from '@/Utils/Formatters/FormatterRegistry.js';
import { resolveEntityRouteHref } from '@/Composables/entity/entityRouteRegistry';

export class Capability extends BaseModel {
    // ============================================
    // PROPRIÉTÉS DE BASE
    // ============================================

    get name() {
        return this._data.name || '';
    }

    get description() {
        const v = this._data.description;
        if (v === null || v === undefined || v === '') {
            return null;
        }
        return String(v);
    }

    get effect() {
        return this._data.effect || null;
    }

    get level() {
        return this._data.level || null;
    }

    get pa() {
        return this._data.pa || null;
    }

    /** PA pris dans la réserve de Wakfu (défaut true pour les capacités). */
    get paFromWakfuReserve() {
        const v = this._data.pa_from_wakfu_reserve;
        if (v === null || v === undefined) {
            return true;
        }
        return Boolean(v);
    }

    get po() {
        return this._data.po || null;
    }

    get poEditable() {
        const v = this._data.po_editable;
        if (v === null || v === undefined) {
            return null;
        }
        return Boolean(v);
    }

    get timeBeforeUseAgain() {
        return this._data.time_before_use_again || null;
    }

    get castingTime() {
        return this._data.casting_time || null;
    }

    get duration() {
        return this._data.duration || null;
    }

    get element() {
        return this._data.element || null;
    }

    get isMagic() {
        const v = this._data.is_magic;
        if (v === null || v === undefined) {
            return null;
        }
        return Boolean(v);
    }

    get ritualAvailable() {
        return this._data.ritual_available || null;
    }

    /** Capacité passive (sans activation type sort). */
    get isPassive() {
        return Boolean(this._data.is_passive);
    }

    get powerful() {
        return this._data.powerful || null;
    }

    get image() {
        return this._data.image || '';
    }

    // ============================================
    // RELATIONS
    // ============================================

    get createdBy() {
        return this._data.createdBy || null;
    }

    get specializations() {
        return this._data.specializations || [];
    }

    get creatures() {
        return this._data.creatures || [];
    }

    get conditions() {
        return this._data.conditions || [];
    }

    /**
     * Progression des paliers (`{ degrees, degree_levels, default_index }`).
     * @returns {{ degrees: Array, degree_levels: number[], default_index: number }|null}
     */
    get capabilityDegrees() {
        return this._data.capability_degrees || this._data.capabilityDegrees || null;
    }

    get degreeLevels() {
        const fromPayload = this.capabilityDegrees?.degree_levels;
        if (Array.isArray(fromPayload)) {
            return fromPayload.map((n) => Number(n)).filter((n) => Number.isFinite(n));
        }
        return Array.isArray(this._data.degree_levels)
            ? this._data.degree_levels.map((n) => Number(n)).filter((n) => Number.isFinite(n))
            : [];
    }

    get specializationsCount() {
        return Number(this._data.specializations_count ?? this.specializations.length ?? 0);
    }

    get creaturesCount() {
        return Number(this._data.creatures_count ?? this.creatures.length ?? 0);
    }

    /**
     * Retourne la map des caractéristiques capability indexées par db_column.
     * Source: store (Inertia share) ; fallback ctx pour compat.
     * @private
     */
    _getCapabilityCharacteristicsByColumn(options = {}) {
        const fromStore = getByDbColumnMap('capability');
        if (fromStore && Object.keys(fromStore).length > 0) return fromStore;
        return options?.ctx?.characteristics?.capability?.byDbColumn || {};
    }

    /**
     * Résout une caractéristique par ses colonnes candidates (ex: pa, po).
     * @private
     */
    _getCapabilityCharacteristicDef(options = {}, candidates = []) {
        const byColumn = this._getCapabilityCharacteristicsByColumn(options);
        for (const key of candidates) {
            const found = byColumn?.[key];
            if (found) return found;
        }
        return null;
    }

    // ============================================
    // FORMATAGE DES CELLULES (surcharge pour champs spécifiques)
    // ============================================

    /**
     * Génère une cellule pour un champ (surcharge pour gérer les champs spécifiques à Capability)
     * @param {string} fieldKey - Clé du champ
     * @param {Object} [options={}] - Options (size, context, config, ctx)
     * @returns {Object|null} Cell object ou null si valeur invalide
     */
    toCell(fieldKey, options = {}) {
        // D'abord, essayer la méthode de base (gère les formatters automatiquement)
        const baseCell = super.toCell(fieldKey, options);
        const overrideFields = new Set(['pa', 'po', 'capability_summary_cast', 'capability_summary_metier', 'effect']);
        
        // Si la méthode de base a trouvé quelque chose (formatter ou valeur par défaut valide), l'utiliser
        if (!overrideFields.has(fieldKey) && baseCell && (baseCell.type !== 'text' || (baseCell.value && baseCell.value !== '-'))) {
            return baseCell;
        }

        // Sinon, gérer les champs spécifiques à Capability
        const { size = 'md', format = {} } = options;
        
        switch (fieldKey) {
            case 'name':
                return this._toNameCell(format, size, options);
            case 'description':
                return this._toDescriptionCell(format, size, options);
            case 'effect':
                return this._toEffectCell(format, size, options);
            case 'level':
                return this._toLevelCell(format, size, options);
            case 'pa':
                return this._toPaCell(format, size, options);
            case 'po':
                return this._toPoCell(format, size, options);
            case 'po_editable':
                return this._toPoEditableCell(format, size, options);
            case 'time_before_use_again':
                return this._toTimeBeforeUseAgainCell(format, size, options);
            case 'casting_time':
                return this._toCastingTimeCell(format, size, options);
            case 'duration':
                return this._toDurationCell(format, size, options);
            case 'capability_summary_cast':
                return this._toCapabilitySummaryCastCell(format, size, options);
            case 'capability_summary_metier':
                return this._toCapabilitySummaryMetierCell(format, size, options);
            case 'capability_summary_relations':
                return this._toCapabilitySummaryRelationsCell(format, size, options);
            case 'element':
                return this._toElementCell(format, size, options);
            case 'is_magic':
                return this._toIsMagicCell(format, size, options);
            case 'ritual_available':
                return this._toRitualAvailableCell(format, size, options);
            case 'is_passive':
                return this._toIsPassiveCell(format, size, options);
            case 'powerful':
                return this._toPowerfulCell(format, size, options);
            case 'image':
                return this._toImageCell(format, size, options);
            case 'created_by':
                return this._toCreatedByCell(format, size, options);
            case 'created_at':
                return this._toCreatedAtCell(format, size, options);
            case 'updated_at':
                return this._toUpdatedAtCell(format, size, options);
            default:
                // Fallback vers la méthode de base
                return baseCell;
        }
    }

    /**
     * Génère une cellule pour le nom (lien vers la page de détail)
     * @private
     */
    _toNameCell(format, size, options) {
        const name = this.name || '-';
        const href = options.href || resolveEntityRouteHref('capabilities', 'show', this.id) || `/entities/capabilities/${this.id}`;
        
        return {
            type: 'route',
            value: name,
            params: {
                href,
                tooltip: name === '-' ? '' : name,
                truncate: format.truncate || (size === 'xs' || size === 'sm' ? 20 : null),
                searchValue: name === '-' ? '' : name,
                sortValue: name,
            },
        };
    }

    /**
     * Génère une cellule pour la description
     * @private
     */
    _toDescriptionCell(format, size, options) {
        const description = this.description || '-';
        
        return {
            type: 'text',
            value: description,
            params: {
                truncate: format.truncate || (size === 'xs' || size === 'sm' ? 30 : (size === 'md' ? 50 : null)),
                searchValue: description === '-' ? '' : description,
                sortValue: description,
            },
        };
    }

    /**
     * Génère une cellule pour l'effet
     * Pour le tableau, on préfère du texte sans balises HTML.
     * @private
     */
    _toEffectCell(format, size, options) {
        const raw = this.effect;
        const stripped = typeof raw === 'string' && raw.includes('<')
            ? raw.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim()
            : raw;
        return buildCharacteristicEffectCell({
            rawValues: [stripped ?? raw],
            options,
            sourceGroups: ['capability', 'spell'],
            format,
            size,
            chipsLayout: { maxRows: 3 },
        });
    }

    /**
     * Génère une cellule pour le niveau
     * @private
     */
    _toLevelCell(format, size, options) {
        // Utiliser le LevelFormatter via la méthode de base
        return super.toCell('level', options);
    }

    /**
     * Génère une cellule pour PA
     * @private
     */
    _toPaCell(format, size, options) {
        const pa = this.pa || '-';
        const paDef = this._getCapabilityCharacteristicDef(options, ['pa']);
        const paLabel = paDef?.short_name || paDef?.name || 'PA';

        if (paDef && pa !== '-') {
            return {
                type: 'chips',
                value: '',
                params: {
                    items: [
                        {
                            icon: paDef.icon || 'fa-solid fa-bolt',
                            color: paDef.color || null,
                            value: String(pa),
                            tooltip: `${paLabel}: ${pa}`,
                        },
                    ],
                    sortValue: Number(pa) || String(pa),
                    searchValue: String(pa),
                    filterValue: String(pa),
                },
            };
        }
        
        return {
            type: 'text',
            value: pa,
            params: {
                sortValue: pa === '-' ? '' : pa,
                searchValue: pa === '-' ? '' : pa,
            },
        };
    }

    /**
     * Génère une cellule pour PO
     * @private
     */
    _toPoCell(format, size, options) {
        const po = this.po || '-';
        const poDef = this._getCapabilityCharacteristicDef(options, ['po', 'po_max', 'po_min']);
        const poLabel = poDef?.short_name || poDef?.name || 'PO';

        if (poDef && po !== '-') {
            const cac = isPoCac(po);
            return {
                type: 'chips',
                value: '',
                params: {
                    items: [
                        {
                            icon: cac ? PO_CAC_ICON : (poDef.icon || 'fa-solid fa-crosshairs'),
                            color: poDef.color || null,
                            value: cac ? 'CàC' : String(po),
                            tooltip: cac ? PO_CAC_LABEL : `${poLabel}: ${po}`,
                        },
                    ],
                    sortValue: Number(po) || String(po),
                    searchValue: String(po),
                    filterValue: String(po),
                },
            };
        }
        
        return {
            type: 'text',
            value: po,
            params: {
                sortValue: po === '-' ? '' : po,
                searchValue: po === '-' ? '' : po,
            },
        };
    }

    /**
     * Génère une cellule pour po_editable
     * @private
     */
    _toPoEditableCell(format, size, options) {
        const poEditable = this.poEditable ?? false;
        const label = poEditable ? 'Oui' : 'Non';
        
        return {
            type: 'badge',
            value: label,
            params: {
                color: poEditable ? 'success' : 'neutral',
                sortValue: poEditable ? 1 : 0,
                searchValue: label,
            },
        };
    }

    /**
     * Génère une cellule pour time_before_use_again
     * @private
     */
    _toTimeBeforeUseAgainCell(format, size, options) {
        const time = this.timeBeforeUseAgain || '-';
        
        return {
            type: 'text',
            value: time,
            params: {
                sortValue: time === '-' ? '' : time,
                searchValue: time === '-' ? '' : time,
            },
        };
    }

    /**
     * Génère une cellule pour casting_time
     * @private
     */
    _toCastingTimeCell(format, size, options) {
        const castingTime = this.castingTime || '-';
        
        return {
            type: 'text',
            value: castingTime,
            params: {
                sortValue: castingTime === '-' ? '' : castingTime,
                searchValue: castingTime === '-' ? '' : castingTime,
            },
        };
    }

    /**
     * Génère une cellule pour duration
     * @private
     */
    _toDurationCell(format, size, options) {
        const duration = this.duration || '-';
        
        return {
            type: 'text',
            value: duration,
            params: {
                sortValue: duration === '-' ? '' : duration,
                searchValue: duration === '-' ? '' : duration,
            },
        };
    }

    /**
     * Génère une cellule résumé (type chips) pour les informations de cast.
     * Utilise les caractéristiques BDD (options.ctx) pour icône/couleur si disponibles.
     * @private
     */
    _toCapabilitySummaryCastCell(_format, _size, options = {}) {
        const normalizeToken = (raw) => {
            if (raw === null || raw === undefined || raw === false) return null;
            const s = String(raw).trim();
            if (s === '' || s.toLowerCase() === 'false') return null;
            return s;
        };

        const castValue = normalizeToken(this.castingTime);
        const durationValue = normalizeToken(this.duration);
        const cooldownValue = normalizeToken(this.timeBeforeUseAgain);

        const castDef = this._getCapabilityCharacteristicDef(options, ['casting_time']);
        const durationDef = this._getCapabilityCharacteristicDef(options, ['duration']);
        const cooldownDef = this._getCapabilityCharacteristicDef(options, ['time_before_use_again']);
        const castLabel = castDef?.short_name || castDef?.name || 'Cast';
        const durationLabel = durationDef?.short_name || durationDef?.name || 'Durée';
        const cooldownLabel = cooldownDef?.short_name || cooldownDef?.name || 'Relance';

        const items = [
            { icon: castDef?.icon || 'fa-solid fa-hourglass', color: castDef?.color || null, value: castValue, tooltip: castValue ? `${castLabel}: ${castValue}` : '' },
            { icon: durationDef?.icon || 'fa-solid fa-stopwatch', color: durationDef?.color || null, value: durationValue, tooltip: durationValue ? `${durationLabel}: ${durationValue}` : '' },
            { icon: cooldownDef?.icon || 'fa-solid fa-clock', color: cooldownDef?.color || null, value: cooldownValue, tooltip: cooldownValue ? `${cooldownLabel}: ${cooldownValue}` : '' },
        ].filter((it) => it.value !== null && it.value !== undefined && (String(it.value) !== '' || (it.icon && it.tooltip)));

        const searchValue = items.map((it) => String(it.value)).join(' ');

        return {
            type: 'chips',
            value: '',
            params: {
                items,
                sortValue: Number(this.level) || 0,
                searchValue,
                filterValue: searchValue,
            },
        };
    }

    /**
     * Génère une cellule résumé PA, PO, Magique, Rituel (chips).
     * Affiche les booléens en « Oui » / « Non ».
     * @private
     */
    _toCapabilitySummaryMetierCell(_format, _size, options) {
        const normalizeToken = (raw) => {
            if (raw === null || raw === undefined || raw === false) return null;
            const s = String(raw).trim();
            if (s === '' || s.toLowerCase() === 'false') return null;
            return s;
        };

        const paValue = normalizeToken(this.pa);
        const poValue = normalizeToken(this.po);
        const isMagic = this.isMagic ?? false;
        const ritualAvailable = this.ritualAvailable ?? false;
        const paDef = this._getCapabilityCharacteristicDef(options, ['pa']);
        const poDef = this._getCapabilityCharacteristicDef(options, ['po', 'po_max', 'po_min']);
        const isMagicDef = this._getCapabilityCharacteristicDef(options, ['is_magic']);
        const ritualDef = this._getCapabilityCharacteristicDef(options, ['ritual_available']);
        const paLabel = paDef?.short_name || paDef?.name || 'PA';
        const poLabel = poDef?.short_name || poDef?.name || 'PO';

        const poCac = poValue && isPoCac(poValue);
        const items = [
            {
                icon: paDef?.icon || 'fa-solid fa-bolt',
                color: paDef?.color || null,
                value: paValue,
                tooltip: paValue ? `${paLabel}: ${paValue}` : '',
            },
            {
                icon: poCac ? PO_CAC_ICON : (poDef?.icon || 'fa-solid fa-crosshairs'),
                color: poDef?.color || null,
                value: poCac ? '' : poValue,
                tooltip: poCac ? PO_CAC_LABEL : (poValue ? `${poLabel}: ${poValue}` : ''),
            },
            {
                icon: isMagicDef?.icon || 'fa-solid fa-wand-magic',
                color: isMagicDef?.color || null,
                value: isMagic ? 'Wakfu' : 'Physique',
                tooltip: isMagic
                    ? 'Wakfu : puise dans le Wakfu (magique côté Dofus).'
                    : 'Physique : puise dans la force physique.',
            },
            ...(ritualAvailable
                ? [{
                    icon: ritualDef?.icon || 'fa-solid fa-book',
                    color: ritualDef?.color || null,
                    value: 'Rituel',
                    tooltip: 'Rituel disponible',
                }]
                : []),
        ].filter((it) => it.value !== null && it.value !== undefined && (String(it.value) !== '' || (it.icon && it.tooltip)));

        const searchValue = items.map((it) => String(it.value)).join(' ');

        return {
            type: 'chips',
            value: '',
            params: {
                items,
                sortValue: String(this.level) || '0',
                searchValue,
                filterValue: searchValue,
            },
        };
    }

    /**
     * Génère une cellule résumé (chips) des relations métier de la capacité.
     * @private
     */
    _toCapabilitySummaryRelationsCell(_format, _size, _options) {
        const items = [
            {
                icon: 'fa-solid fa-user-gear',
                value: this.specializationsCount > 0 ? `${this.specializationsCount} spécialisation${this.specializationsCount > 1 ? 's' : ''}` : null,
                tooltip: this.specializationsCount > 0 ? `Spécialisations: ${this.specializationsCount}` : '',
            },
            {
                icon: 'fa-solid fa-dragon',
                value: this.creaturesCount > 0 ? `${this.creaturesCount} créature${this.creaturesCount > 1 ? 's' : ''}` : null,
                tooltip: this.creaturesCount > 0 ? `Créatures: ${this.creaturesCount}` : '',
            },
        ].filter((it) => it.value !== null);

        const searchValue = items.map((it) => String(it.value)).join(' ');

        return {
            type: 'chips',
            value: '',
            params: {
                items,
                sortValue: this.specializationsCount + this.creaturesCount,
                searchValue,
                filterValue: searchValue,
            },
        };
    }

    /**
     * Génère une cellule pour element
     * @private
     */
    _toElementCell(format, size, options) {
        // Utiliser le ElementFormatter via la méthode de base
        return super.toCell('element', options);
    }

    /**
     * Génère une cellule pour is_magic
     * @private
     */
    _toIsMagicCell(_format, _size, _options) {
        const isMagic = this.isMagic ?? false;
        const label = isMagic ? 'Wakfu' : 'Physique';
        return {
            type: 'badge',
            value: label,
            params: {
                color: isMagic ? 'success' : 'neutral',
                sortValue: isMagic ? 1 : 0,
                searchValue: label,
            },
        };
    }

    /**
     * Génère une cellule pour ritual_available
     * @private
     */
    _toRitualAvailableCell(format, size, options) {
        const ritualAvailable = this.ritualAvailable ?? false;
        const label = ritualAvailable ? 'Oui' : 'Non';
        
        return {
            type: 'badge',
            value: label,
            params: {
                color: ritualAvailable ? 'success' : 'neutral',
                sortValue: ritualAvailable ? 1 : 0,
                searchValue: label,
            },
        };
    }

    /**
     * Génère une cellule pour is_passive
     * @private
     */
    _toIsPassiveCell(_format, _size, _options) {
        const raw = this.isPassive;
        const def = resolveDef('is_passive', raw, { sourceGroups: ['capability', 'spell'] }) || {};
        if (shouldHideCharacteristicLine(def, raw)) {
            return {
                type: 'text',
                value: '',
                params: { sortValue: 0, searchValue: '' },
            };
        }

        const label = def._resolvedLabel || def.short_name || def.name || 'Passif';
        const descriptions = Array.isArray(def.descriptions)
            ? def.descriptions.join(' ')
            : (def.descriptions || '');
        const tooltip = def._resolvedSubtitle || def.helper || descriptions || label;

        return {
            type: 'chips',
            value: '',
            params: {
                items: [
                    {
                        key: def.key || 'is_passive',
                        icon: def._resolvedIcon || def.icon || '',
                        color: def._resolvedColor || def.color || '',
                        name: def.name || label,
                        shortLabel: def.short_name || label,
                        value: label,
                        tooltip,
                        helper: def.helper || '',
                        descriptions,
                        subtitle: def._resolvedSubtitle || '',
                        def,
                    },
                ],
                sortValue: raw ? 1 : 0,
                searchValue: raw ? label : '',
                filterValue: raw ? '1' : '0',
            },
        };
    }

    /**
     * Génère une cellule pour powerful
     * @private
     */
    _toPowerfulCell(format, size, options) {
        const powerful = this.powerful || '-';
        
        return {
            type: 'text',
            value: powerful,
            params: {
                truncate: format.truncate || (size === 'xs' || size === 'sm' ? 15 : null),
                sortValue: powerful === '-' ? '' : powerful,
                searchValue: powerful === '-' ? '' : powerful,
            },
        };
    }

    /**
     * Génère une cellule pour image.
     * Ne pas appeler super.toCell (évite la récursion avec BaseModel qui appelle _toImageCell).
     * @private
     */
    _toImageCell(format, size, options) {
        const FormatterClass = getFormatter('image');
        if (FormatterClass?.toCell) {
            const cell = FormatterClass.toCell(this._data.image, { ...options, size, format });
            if (cell?.type) return cell;
        }
        return {
            type: 'text',
            value: this.image || '-',
            params: { sortValue: this.image || '', searchValue: this.image || '' },
        };
    }

    /**
     * Génère une cellule pour created_by
     * @private
     */
    _toCreatedByCell(format, size, options) {
        // Utiliser le UserFormatter via la méthode de base
        return super.toCell('created_by', options);
    }

    /**
     * Génère une cellule pour la date de création
     * @private
     */
    _toCreatedAtCell(format, size, options) {
        // Utiliser le DateFormatter via la méthode de base
        return super.toCell('created_at', options);
    }

    /**
     * Génère une cellule pour la date de modification
     * @private
     */
    _toUpdatedAtCell(format, size, options) {
        // Utiliser le DateFormatter via la méthode de base
        return super.toCell('updated_at', options);
    }

    // ============================================
    // MÉTHODES UTILITAIRES
    // ============================================

    /**
     * Retourne les données pour un formulaire
     * @returns {Object}
     */
    toFormData() {
        return {
            name: this.name,
            description: this.description,
            effect: this.effect,
            level: this.level,
            pa: this.pa,
            pa_from_wakfu_reserve: this.paFromWakfuReserve,
            po: this.po,
            po_editable: this.poEditable,
            time_before_use_again: this.timeBeforeUseAgain,
            casting_time: this.castingTime,
            duration: this.duration,
            element: this.element,
            is_magic: this.isMagic,
            ritual_available: this.ritualAvailable,
            is_passive: this.isPassive,
            powerful: this.powerful,
            state: this.state,
            read_level: this.readLevel,
            write_level: this.writeLevel,
            image: this.image
        };
    }
}

export default Capability;
