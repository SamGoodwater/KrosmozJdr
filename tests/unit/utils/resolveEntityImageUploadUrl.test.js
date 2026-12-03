import { describe, expect, it } from 'vitest';
import { resolveEntityImageUploadUrl } from '@/Utils/entity/resolveEntityImageUploadUrl.js';

describe('resolveEntityImageUploadUrl', () => {
    it('câble le champ principal image vers l’endpoint générique', () => {
        expect(resolveEntityImageUploadUrl({
            fieldKey: 'image',
            entityType: 'monsters',
            entityId: 42,
            isImage: true,
        })).toBe('/api/entities/monsters/42/upload-image');
    });

    it('n’utilise pas l’endpoint pour les visuels secondaires de classe', () => {
        expect(resolveEntityImageUploadUrl({
            fieldKey: 'image_full_male',
            entityType: 'breeds',
            entityId: 7,
            isImage: true,
        })).toBeNull();
        expect(resolveEntityImageUploadUrl({
            fieldKey: 'image_full_female',
            entityType: 'breeds',
            entityId: 7,
            isImage: true,
        })).toBeNull();
        expect(resolveEntityImageUploadUrl({
            fieldKey: 'image_filter',
            entityType: 'spells',
            entityId: 3,
            isImage: true,
        })).toBeNull();
    });

    it('laisse une URL de config gagner, y compris hors champ image', () => {
        expect(resolveEntityImageUploadUrl({
            fieldKey: 'icon',
            entityType: 'breeds',
            entityId: 7,
            configuredUrl: ' /api/custom-icon ',
        })).toBe('/api/custom-icon');
    });

    it('refuse un id ou un type manquant', () => {
        expect(resolveEntityImageUploadUrl({
            fieldKey: 'image',
            entityType: 'items',
            entityId: null,
            isImage: true,
        })).toBeNull();
        expect(resolveEntityImageUploadUrl({
            fieldKey: 'image',
            entityType: '',
            entityId: 1,
            isImage: true,
        })).toBeNull();
    });
});
