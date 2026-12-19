/**
 * Modèle Item pour le frontend
 * 
 * @description
 * Classe pour normaliser et manipuler les données d'item côté frontend.
 * 
 * @example
 * const item = new Item(props.item);
 * console.log(item.name); // Accès normalisé
 * console.log(item.canUpdate); // Permissions
 */
import { BaseModel } from '../BaseModel';
import { buildCharacteristicEffectCell } from '@/Composables/entity/useCharacteristicEffectFormatter';
import { resolveEntityRouteHref } from '@/Composables/entity/entityRouteRegistry';
import { getRarityConfig, FIELD_HELPERS } from '@/Utils/Entity/SharedConstants';
import { buildKamasPriceTooltip } from '@/Utils/Entity/buildKamasPriceTooltip';

export class Item extends BaseModel {
    // ============================================
    // PROPRIÉTÉS DE BASE
    // ============================================

    get officialId() {
        return this._data.official_id || null;
    }

    get dofusdbId() {
        return this._data.dofusdb_id || null;
    }

    get name() {
        return this._data.name || '';
    }

    get level() {
        const v = this._data.level;
        if (v === null || v === undefined || v === '') {
            return null;
        }
        const n = Number(v);
        return Number.isFinite(n) ? n : null;
    }

    get description() {
        return this._data.description || '';
    }

    get effect() {
        return this._data.effect || null;
    }

    get bonus() {
        return this._data.bonus || null;
    }

    get bonusEntries() {
        return Array.isArray(this._data.bonus_entries) ? this._data.bonus_entries : [];
    }

    get recipe() {
        return this._data.recipe || null;
    }

    /**
     * Prix total pour affichage lecture (kamas entiers). Null si ≤ 0 ou absent.
     */
    get price() {
        const p = this._data.price;
        if (p === null || p === undefined || p === '') {
            return null;
        }
        const n = Math.round(Number(p));
        if (!Number.isFinite(n) || n <= 0) {
            return null;
        }
        return n;
    }

    get priceCalculated() {
        const v = this._data.price_calculated;
        if (v === null || v === undefined) {
            return null;
        }
        const n = Math.round(Number(v));
        return Number.isFinite(n) ? n : null;
    }

    get priceCustom() {
        const v = this._data.price_custom;
        if (v === null || v === undefined) {
            return null;
        }
        const n = Math.round(Number(v));
        return Number.isFinite(n) ? n : null;
    }

    get priceFormula() {
        return this._data.price_formula ?? null;
    }

    get priceTotalForced() {
        return Boolean(this._data.price_total_forced);
    }

    get priceIncludeBonus() {
        return this._data.price_include_bonus !== false;
    }

    get priceIncludeResources() {
        return Boolean(this._data.price_include_resources);
    }

    get priceResources() {
        const v = this._data.price_resources;
        if (v === null || v === undefined) {
            return null;
        }
        const n = Math.round(Number(v));
        return Number.isFinite(n) ? n : null;
    }

    /**
     * Total kamas (pour prévisualisation édition) : max(0, calculé + personnalisé).
     */
    get priceTotalComputed() {
        const c = this.priceCalculated ?? 0;
        const u = this.priceCustom ?? 0;
        return Math.max(0, Math.round(c + u));
    }

    get rarity() {
        const v = this._data.rarity;
        if (v === null || v === '') {
            return null;
        }
        if (v === undefined) {
            return 0;
        }
        const n = Number(v);
        return Number.isFinite(n) ? n : 0;
    }

    get dofusVersion() {
        return this._data.dofus_version || null;
    }

    get image() {
        return this._data.image || '';
    }

    get autoUpdate() {
        return this._data.auto_update ?? false;
    }

    get itemTypeId() {
        return this._data.item_type_id || null;
    }

    // ============================================
    // RELATIONS
    // ============================================

    get createdBy() {
        return this._data.createdBy || null;
    }

    get itemType() {
        return this._data.itemType || this._data.item_type || null;
    }

    get resources() {
        return this._data.resources || [];
    }

    get panoplies() {
        return this._data.panoplies || [];
    }

    get scenarios() {
        return this._data.scenarios || [];
    }

    get campaigns() {
        return this._data.campaigns || [];
    }

    get shops() {
        return this._data.shops || [];
    }

    get resourcesCount() {
        return Number(this._data.resources_count ?? this.resources.length ?? 0);
    }

    get panopliesCount() {
        return Number(this._data.panoplies_count ?? this.panoplies.length ?? 0);
    }

    get shopsCount() {
        return Number(this._data.shops_count ?? this.shops.length ?? 0);
    }

    get campaignsCount() {
        return Number(this._data.campaigns_count ?? this.campaigns.length ?? 0);
    }

    get scenariosCount() {
        return Number(this._data.scenarios_count ?? this.scenarios.length ?? 0);
    }

    // ============================================
    // FORMATAGE DES CELLULES (surcharge pour champs spécifiques)
    // ============================================

    /**
     * Génère une cellule pour un champ (surcharge pour gérer les champs spécifiques à Item)
     * @param {string} fieldKey - Clé du champ
     * @param {Object} [options={}] - Options (size, context, config, ctx)
     * @returns {Object|null} Cell object ou null si valeur invalide
     */
    toCell(fieldKey, options = {}) {
        // D'abord, essayer la méthode de base (gère les formatters automatiquement)
        const baseCell = super.toCell(fieldKey, options);
        const overrideFields = new Set(['effect', 'bonus']);
        
        // Si la méthode de base a trouvé quelque chose (formatter ou valeur par défaut valide), l'utiliser
        if (!overrideFields.has(fieldKey) && baseCell && (baseCell.type !== 'text' || (baseCell.value && baseCell.value !== '-'))) {
            return baseCell;
        }

        // Sinon, gérer les champs spécifiques à Item
        const { size = 'md', format = {} } = options;
        
        switch (fieldKey) {
            case 'name':
                return this._toNameCell(format, size, options);
            case 'description':
                return this._toDescriptionCell(format, size, options);
            case 'effect':
                return this._toEffectCell(format, size, options);
            case 'bonus':
                return this._toBonusCell(format, size, options);
            case 'recipe':
                return this._toRecipeCell(format, size, options);
            case 'image':
                return this._toImageCell(format, size, options);
            case 'item_type':
            case 'itemType':
                return this._toItemTypeCell(format, size, options);
            case 'item_summary_meta':
                return this._toItemSummaryMetaCell(format, size, options);
            case 'created_by':
            case 'createdBy':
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
        const href = options.href || resolveEntityRouteHref('items', 'show', this.id) || `/entities/items/${this.id}`;
        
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
     * Génère une cellule pour la description (texte tronqué)
     * @private
     */
    _toDescriptionCell(format, size, options) {
        const description = this.description || '';
        const maxLength = format.truncate || (size === 'xs' || size === 'sm' ? 30 : 50);
        const truncated = description.length > maxLength 
            ? description.slice(0, maxLength - 1) + '…'
            : description;
        
        return {
            type: 'text',
            value: truncated || '-',
            params: {
                tooltip: description || '',
                sortValue: description,
                searchValue: description,
            },
        };
    }

    /**
     * Génère une cellule pour l'effet
     * @private
     */
    _toEffectCell(format, size, options) {
        return buildCharacteristicEffectCell({
            rawValues: [this.effect],
            options,
            sourceGroups: ['item', 'panoply'],
            format,
            size,
            chipsLayout: { maxRows: 3 },
        });
    }

    /**
     * Génère une cellule pour le bonus
     * @private
     */
    _toBonusCell(format, size, options) {
        return buildCharacteristicEffectCell({
            rawValues: [this.bonus, this.effect],
            options,
            sourceGroups: ['item', 'panoply'],
            format,
            size,
            chipsLayout: { maxRows: 3 },
        });
    }

    /**
     * Génère une cellule pour la recette
     * @private
     */
    _toRecipeCell(format, size, options) {
        const recipe = this.recipe || '';
        const maxLength = format.truncate || (size === 'xs' || size === 'sm' ? 20 : 40);
        const truncated = recipe.length > maxLength 
            ? recipe.slice(0, maxLength - 1) + '…'
            : recipe;
        
        return {
            type: 'text',
            value: truncated || '-',
            params: {
                tooltip: recipe || '',
                sortValue: recipe,
                searchValue: recipe,
            },
        };
    }

    /**
     * Génère une cellule pour l'image (miniature)
     * @private
     */
    _toImageCell(format, size, options) {
        const imageUrl = this.image || '';
        
        if (!imageUrl) {
            return {
                type: 'text',
                value: '-',
                params: {
                    sortValue: '',
                    searchValue: '',
                },
            };
        }

        const imageSize = size === 'xs' || size === 'sm' ? 32 : 48;
        
        return {
            type: 'image',
            value: imageUrl,
            params: {
                alt: this.name || 'Item image',
                width: imageSize,
                height: imageSize,
                sortValue: imageUrl,
                searchValue: imageUrl,
            },
        };
    }

    /**
     * Génère une cellule pour le type d'item
     * @private
     */
    _toItemTypeCell(format, size, options) {
        const itemType = this.itemType;
        
        if (!itemType) {
            return {
                type: 'text',
                value: '-',
                params: {
                    sortValue: '',
                    searchValue: '',
                },
            };
        }

        const typeName = itemType.name || itemType.label || '-';

        return {
            type: 'badge',
            value: typeName,
            params: {
                color: 'auto',
                autoLabel: typeName,
                autoScheme: 'labelHash',
                autoTone: 'light',
                tooltip: typeName === '-' ? '' : FIELD_HELPERS.item_type,
                sortValue: typeName,
                searchValue: typeName,
            },
        };
    }

    /**
     * Génère une cellule résumé (type chips) pour les métadonnées clés de l'item.
     * @private
     */
    _toItemSummaryMetaCell(format, size, options) {
        const itemTypeName = this.itemType?.name || this.itemType?.label || null;
        const rarityValue = this.rarity;
        const rarityLabel = Number.isFinite(Number(rarityValue))
            ? (getRarityConfig(Number(rarityValue))?.label || String(rarityValue))
            : null;
        const levelValue = this.level != null ? String(this.level) : null;
        const priceValue = this.price != null ? String(this.price) : null;
        const versionValue = this.dofusVersion ? String(this.dofusVersion) : null;
        const dofusdbValue = this.dofusdbId ? `#${this.dofusdbId}` : null;
        const resourcesValue = this.resourcesCount > 0 ? `${this.resourcesCount} ressource${this.resourcesCount > 1 ? 's' : ''}` : null;
        const panopliesValue = this.panopliesCount > 0 ? `${this.panopliesCount} panoplie${this.panopliesCount > 1 ? 's' : ''}` : null;
        const shopsValue = this.shopsCount > 0 ? `${this.shopsCount} boutique${this.shopsCount > 1 ? 's' : ''}` : null;
        const campaignsValue = this.campaignsCount > 0 ? `${this.campaignsCount} campagne${this.campaignsCount > 1 ? 's' : ''}` : null;
        const scenariosValue = this.scenariosCount > 0 ? `${this.scenariosCount} scénario${this.scenariosCount > 1 ? 's' : ''}` : null;

        const items = [
            { icon: 'fa-solid fa-tags', value: itemTypeName, tooltip: itemTypeName ? `Type: ${itemTypeName}` : '' },
            { icon: 'fa-solid fa-level-up-alt', value: levelValue, tooltip: levelValue ? `Niveau: ${levelValue}` : '' },
            { icon: 'fa-solid fa-star', value: rarityLabel, tooltip: rarityLabel ? `Rareté: ${rarityLabel}` : '' },
            { icon: 'fa-solid fa-coins', value: priceValue, tooltip: priceValue ? buildKamasPriceTooltip({ entityType: 'item', priceCalculated: this.priceCalculated, priceCustom: this.priceCustom }) : '' },
            { icon: 'fa-solid fa-code-branch', value: versionValue, tooltip: versionValue ? `Version: ${versionValue}` : '' },
            { icon: 'fa-solid fa-up-right-from-square', value: dofusdbValue, tooltip: dofusdbValue ? `DofusDB: ${dofusdbValue}` : '' },
            { icon: 'fa-solid fa-flask', value: resourcesValue, tooltip: resourcesValue ? `Ressources: ${this.resourcesCount}` : '' },
            { icon: 'fa-solid fa-layer-group', value: panopliesValue, tooltip: panopliesValue ? `Panoplies: ${this.panopliesCount}` : '' },
            { icon: 'fa-solid fa-flag', value: campaignsValue, tooltip: campaignsValue ? `Campagnes: ${this.campaignsCount}` : '' },
            { icon: 'fa-solid fa-scroll', value: scenariosValue, tooltip: scenariosValue ? `Scénarios: ${this.scenariosCount}` : '' },
            { icon: 'fa-solid fa-store', value: shopsValue, tooltip: shopsValue ? `Boutiques: ${this.shopsCount}` : '' },
        ].filter((it) => it.value !== null && it.value !== undefined && String(it.value) !== '');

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
     * Génère une cellule pour le créateur
     * @private
     */
    _toCreatedByCell(format, size, options) {
        const createdBy = this.createdBy;
        
        if (!createdBy) {
            return {
                type: 'text',
                value: '-',
                params: {
                    sortValue: '',
                    searchValue: '',
                },
            };
        }

        const userName = createdBy.name || createdBy.email || '-';

        return {
            type: 'text',
            value: userName,
            params: {
                tooltip: userName === '-' ? '' : userName,
                sortValue: userName,
                searchValue: userName,
            },
        };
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
            official_id: this.officialId,
            dofusdb_id: this.dofusdbId,
            name: this.name,
            level: this.level,
            description: this.description,
            effect: this.effect,
            bonus: this.bonus,
            bonus_entries: this.bonusEntries,
            recipe: this.recipe,
            price_custom: this.priceCustom,
            price_formula: this.priceFormula,
            price_total_forced: this.priceTotalForced,
            price_include_bonus: this.priceIncludeBonus,
            price_include_resources: this.priceIncludeResources,
            rarity: this.rarity,
            dofus_version: this.dofusVersion,
            state: this.state,
            read_level: this.readLevel,
            write_level: this.writeLevel,
            image: this.image,
            auto_update: this.autoUpdate,
            item_type_id: this.itemTypeId
        };
    }
}

export default Item;
