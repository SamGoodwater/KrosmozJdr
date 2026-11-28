/**
 * Référentiel zones d'impact (Effect, Spell) — source de vérité frontend.
 *
 * Aligné avec App\Support\AreaNotation::describeInFrench et displayShape.
 * Icônes dans storage/app/public/images/icons/areas/ (point.svg, line.svg, etc.)
 *
 * @see docs/features/effects/README.md
 */

import { parseAreaNotationParts } from '@/Utils/Entity/areaNotation';

const AREA_ICON_BASE = 'icons/areas';

/** Formes de base supportées. */
export const AREA_SHAPES = Object.freeze(['point', 'line', 'cross', 'circle', 'rect']);

/** Icônes par forme (point, line, cross, circle, rect). */
export const AREA_SHAPE_ICONS = Object.freeze({
  point: `${AREA_ICON_BASE}/point.svg`,
  line: `${AREA_ICON_BASE}/line.svg`,
  cross: `${AREA_ICON_BASE}/cross.svg`,
  circle: `${AREA_ICON_BASE}/circle.svg`,
  rect: `${AREA_ICON_BASE}/rect.svg`,
});

/** Libellés par forme. */
export const AREA_SHAPE_LABELS = Object.freeze({
  point: 'Point',
  line: 'Ligne',
  cross: 'Croix',
  circle: 'Cercle',
  rect: 'Rectangle',
});

/**
 * Extrait le nom de forme depuis une notation (point, line-1x9, circle-0-2, etc.).
 *
 * @param {string|null} area - Notation zone (ex: "line-1x9", "circle-0-2")
 * @returns {string|null} Forme (point, line, cross, circle, rect) ou null
 */
export function getAreaShape(area) {
  if (area == null || typeof area !== 'string') return null;
  const trimmed = area.trim();
  if (!trimmed) return null;

  const dashIdx = trimmed.indexOf('-');
  const shape = dashIdx >= 0 ? trimmed.slice(0, dashIdx) : trimmed;

  return AREA_SHAPES.includes(shape) ? shape : shape === 'shape' ? 'point' : null;
}

/**
 * Forme de l’icône : un rectangle 1×N est une ligne, une case seule est un point.
 *
 * @param {string|null|undefined} area
 * @returns {string|null}
 *
 * @example
 * getAreaDisplayShape('rect-1x4') // 'line'
 */
export function getAreaDisplayShape(area) {
  const parts = parseAreaNotationParts(area);
  if (parts.mode !== 'known' || !parts.shape) {
    return getAreaShape(area);
  }
  if (parts.shape === 'line') {
    return (parts.a ?? 1) <= 1 ? 'point' : 'line';
  }
  if (parts.shape === 'rect') {
    const w = parts.a ?? 0;
    const h = parts.b ?? 0;
    if (w === 1 && h === 1) return 'point';
    if (w === 1 || h === 1) return 'line';
    return 'rect';
  }
  if (parts.shape === 'cross') {
    return (parts.b ?? 0) < 1 ? 'point' : 'cross';
  }
  if (parts.shape === 'circle') {
    if (parts.a === 0 && parts.b === 0) return 'point';
    if ((parts.a ?? 0) === 0 && (parts.b ?? 0) > 0) return 'rect';
    return 'circle';
  }
  return parts.shape;
}

/**
 * Retourne le chemin de l'icône pour une notation.
 *
 * @param {string|null} area - Notation zone
 * @returns {string} Chemin icône (ex: "icons/areas/point.svg")
 */
export function getAreaIcon(area) {
  const shape = getAreaDisplayShape(area);
  return shape && AREA_SHAPE_ICONS[shape] ? AREA_SHAPE_ICONS[shape] : `${AREA_ICON_BASE}/point.svg`;
}

/**
 * Libellé affiché pour une forme.
 *
 * @param {string|null} shape - Nom de forme
 * @returns {string}
 */
export function getAreaShapeLabel(shape) {
  return AREA_SHAPE_LABELS[shape ?? ''] ?? String(shape ?? '');
}

/**
 * Libellé court pour affichage tabulaire (icône + texte compact).
 *
 * @param {string|null|undefined} area - Notation zone
 * @returns {string}
 */
export function getAreaShortLabel(area) {
  return getAreaHumanReadable(area);
}

/**
 * Ligne récapitulative pour infobulle (forme lisible + notation complète).
 *
 * @param {string|null|undefined} area
 * @returns {string}
 */
export function getAreaSummaryLine(area) {
  return getAreaHumanReadable(area);
}

/**
 * Libellé joueur. Aligné sur {@link AreaNotation::describeInFrench}.
 * Un cercle plein (0 à R) est un rectangle de côté 2R+1. Un anneau reste un cercle.
 *
 * @param {string|null|undefined} area
 * @returns {string}
 *
 * @example
 * getAreaHumanReadable('circle-0-2') // 'Rectangle de 5 par 5'
 * getAreaHumanReadable('rect-1x4') // 'Ligne de 4'
 */
export function getAreaHumanReadable(area) {
  const parts = parseAreaNotationParts(area);
  if (parts.mode === 'empty') return '';
  if (parts.mode === 'shape') {
    const id = /^shape-(\d+)/.exec(parts.raw);
    return id ? `Forme ${id[1]}` : parts.raw;
  }
  if (parts.mode !== 'known' || !parts.shape) {
    return parts.raw;
  }

  if (parts.shape === 'point') return 'Unique';

  if (parts.shape === 'line') {
    const n = parts.a ?? 1;
    return n <= 1 ? 'Unique' : `Ligne de ${n}`;
  }

  if (parts.shape === 'rect') {
    const w = parts.a ?? 0;
    const h = parts.b ?? 0;
    if (w === 1 && h === 1) return 'Unique';
    if (w === 1 || h === 1) return `Ligne de ${Math.max(w, h)}`;
    return `Rectangle de ${w} par ${h}`;
  }

  if (parts.shape === 'cross') {
    const a = parts.a ?? 0;
    const b = parts.b ?? 0;
    if (b < 1) return 'Unique';
    if (a <= 0 || a === b) return `Croix de ${a <= 0 ? b : a}`;
    return `Croix de ${a} à ${b}`;
  }

  if (parts.shape === 'circle') {
    const a = parts.a ?? 0;
    const b = parts.b ?? 0;
    if (a === 0 && b === 0) return 'Unique';
    if (a === 0 && b > 0) {
      const side = 2 * b + 1;
      return `Rectangle de ${side} par ${side}`;
    }
    if (a === b) return `Cercle de ${a}`;
    return `Cercle de ${a} à ${b}`;
  }

  return parts.raw;
}
