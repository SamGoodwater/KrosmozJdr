import { ref, computed, nextTick } from 'vue';
import { BREAKPOINT_MD_PX } from '@/Composables/layout/viewport-breakpoints';

/** Marge minimale entre le panneau et le bord de la fenêtre. */
const VIEWPORT_MARGIN = 8;

/**
 * Composable pour le positionnement intelligent d'éléments flottants
 * Réutilisable pour dropdowns, tooltips, popovers, etc.
 *
 * Un placement haut ou bas reste sur cet axe : le panneau ne part pas
 * sur le côté, sinon un menu aligné en bas remonte et se fait couper.
 * S'il ne tient ni au-dessus ni en dessous, il garde le côté le plus
 * large et défile.
 *
 * @param {Object} options - Options de configuration
 * @param {string} options.placement - Placement initial ('top', 'bottom', 'left', 'right', etc.)
 * @param {number} options.offset - Distance entre trigger et contenu
 * @param {boolean} options.autoPlacement - Auto-ajustement selon l'espace disponible
 * @param {boolean} options.responsive - Adaptation mobile/desktop
 * @returns {Object} - Méthodes et propriétés réactives
 *
 * @example
 * const positioning = usePositioning({ placement: 'bottom-end' });
 */
export function usePositioning(options = {}) {
  const {
    placement = 'bottom-end',
    offset = 8,
    autoPlacement = true,
    responsive = true
  } = options;

  const triggerRef = ref(null);
  const contentRef = ref(null);
  const currentPlacement = ref(placement);
  const positionStyle = ref({});

  /**
   * Espace libre d'un côté du déclencheur, marge et écart compris.
   *
   * @param {DOMRect} trigger
   * @param {{ width: number, height: number }} viewport
   * @param {string} direction
   * @returns {number}
   */
  const availableSpace = (trigger, viewport, direction) => {
    if (direction === 'bottom') {
      return viewport.height - trigger.bottom - offset - VIEWPORT_MARGIN;
    }
    if (direction === 'top') {
      return trigger.top - offset - VIEWPORT_MARGIN;
    }
    if (direction === 'left') {
      return trigger.left - offset - VIEWPORT_MARGIN;
    }
    return viewport.width - trigger.right - offset - VIEWPORT_MARGIN;
  };

  /**
   * Choisit un placement qui reste sur l'axe demandé.
   *
   * @param {DOMRect} trigger
   * @param {{ width: number, height: number }} content
   * @param {{ width: number, height: number }} viewport
   * @param {string} preferredPlacement
   * @returns {string}
   */
  const calculateOptimalPlacement = (trigger, content, viewport, preferredPlacement) => {
    const [preferredDirection, preferredAlignment = 'end'] = preferredPlacement.split('-');
    const vertical = preferredDirection === 'top' || preferredDirection === 'bottom';
    const size = vertical ? content.height : content.width;

    if (size <= availableSpace(trigger, viewport, preferredDirection)) {
      return preferredPlacement;
    }

    if (!autoPlacement) {
      return preferredPlacement;
    }

    const opposite = {
      bottom: 'top',
      top: 'bottom',
      left: 'right',
      right: 'left',
    }[preferredDirection];

    if (opposite && size <= availableSpace(trigger, viewport, opposite)) {
      return `${opposite}-${preferredAlignment}`;
    }

    if (!opposite) {
      return preferredPlacement;
    }

    const preferredSpace = availableSpace(trigger, viewport, preferredDirection);
    const oppositeSpace = availableSpace(trigger, viewport, opposite);
    return `${oppositeSpace > preferredSpace ? opposite : preferredDirection}-${preferredAlignment}`;
  };

  // Calcul de la position optimale
  const calculatePosition = async () => {
    if (!triggerRef.value || !contentRef.value) return;

    contentRef.value.style.maxHeight = '';
    contentRef.value.style.overflowY = '';
    await nextTick();

    const trigger = triggerRef.value.getBoundingClientRect();
    const contentRect = contentRef.value.getBoundingClientRect();
    const content = { width: contentRect.width, height: contentRect.height };
    const viewport = {
      width: window.innerWidth,
      height: window.innerHeight
    };

    let finalPlacement = placement;
    if (autoPlacement) {
      finalPlacement = calculateOptimalPlacement(trigger, content, viewport, placement);
    }

    const [direction] = finalPlacement.split('-');
    const vertical = direction === 'top' || direction === 'bottom';
    let visibleHeight = content.height;
    let maxHeight = '';
    let overflowY = '';

    if (vertical) {
      const space = Math.max(0, availableSpace(trigger, viewport, direction));
      if (content.height > space) {
        visibleHeight = Math.max(96, space);
        maxHeight = `${visibleHeight}px`;
        overflowY = 'auto';
      }
    }

    let position = calculatePositionByPlacement(
      trigger,
      { width: content.width, height: visibleHeight },
      finalPlacement,
      offset
    );

    if (responsive) {
      position = adjustForMobile(position, trigger, { width: content.width, height: visibleHeight }, viewport);
    }

    const numericLeft = String(position.left).endsWith('px') ? Number.parseFloat(position.left) : NaN;
    if (Number.isFinite(numericLeft)) {
      const maxLeft = Math.max(VIEWPORT_MARGIN, viewport.width - content.width - VIEWPORT_MARGIN);
      position.left = `${Math.min(Math.max(VIEWPORT_MARGIN, numericLeft), maxLeft)}px`;
    }

    const numericTop = Number.parseFloat(position.top);
    if (Number.isFinite(numericTop)) {
      const maxTop = Math.max(VIEWPORT_MARGIN, viewport.height - visibleHeight - VIEWPORT_MARGIN);
      position.top = `${Math.min(Math.max(VIEWPORT_MARGIN, numericTop), maxTop)}px`;
    }

    positionStyle.value = {
      position: 'fixed',
      zIndex: 1000,
      ...position,
      ...(maxHeight ? { maxHeight, overflowY } : {}),
    };

    currentPlacement.value = finalPlacement;
  };

  // Calcul de la position selon le placement
  const calculatePositionByPlacement = (trigger, content, placement, gap) => {
    const [direction, alignment] = placement.split('-');

    let left, top;

    switch (direction) {
      case 'bottom':
        top = trigger.bottom + gap;
        left = calculateHorizontalAlignment(trigger, content, alignment);
        break;
      case 'top':
        top = trigger.top - content.height - gap;
        left = calculateHorizontalAlignment(trigger, content, alignment);
        break;
      case 'left':
        left = trigger.left - content.width - gap;
        top = calculateVerticalAlignment(trigger, content, alignment);
        break;
      case 'right':
        left = trigger.right + gap;
        top = calculateVerticalAlignment(trigger, content, alignment);
        break;
      default:
        top = trigger.bottom + gap;
        left = trigger.left;
    }

    return { left: `${left}px`, top: `${top}px` };
  };

  // Calcul de l'alignement horizontal
  const calculateHorizontalAlignment = (trigger, content, alignment) => {
    switch (alignment) {
      case 'start':
        return trigger.left;
      case 'center':
        return trigger.left + (trigger.width - content.width) / 2;
      case 'end':
        return trigger.right - content.width;
      default:
        return trigger.left;
    }
  };

  // Calcul de l'alignement vertical
  const calculateVerticalAlignment = (trigger, content, alignment) => {
    switch (alignment) {
      case 'start':
        return trigger.top;
      case 'center':
        return trigger.top + (trigger.height - content.height) / 2;
      case 'end':
        return trigger.bottom - content.height;
      default:
        return trigger.top;
    }
  };

  // Ajustements pour mobile
  const adjustForMobile = (position, trigger, content, viewport) => {
    const isMobile = viewport.width < BREAKPOINT_MD_PX;

    if (!isMobile) return position;

    // Sur mobile, centrer horizontalement et positionner en bas
    const mobilePosition = {
      ...position,
      left: '50%',
      transform: 'translateX(-50%)',
      maxWidth: `${viewport.width - 32}px`, // Marges de 16px de chaque côté
      width: 'auto'
    };

    // Si le contenu est trop haut, le positionner en haut
    if (parseInt(position.top) + content.height > viewport.height - 32) {
      mobilePosition.top = '16px';
      mobilePosition.bottom = 'auto';
    }

    return mobilePosition;
  };

  // Mise à jour de la position lors du resize
  const updatePosition = () => {
    calculatePosition();
  };

  // Classes CSS pour le placement
  const placementClasses = computed(() => {
    const [direction, alignment] = currentPlacement.value.split('-');
    return [
      `dropdown-${direction}`,
      `dropdown-${alignment}`
    ];
  });

  return {
    // Refs
    triggerRef,
    contentRef,

    // Propriétés réactives
    currentPlacement,
    positionStyle,
    placementClasses,

    // Méthodes
    calculatePosition,
    updatePosition
  };
}
