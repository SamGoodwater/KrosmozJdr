/**
 * Composable pour gérer la sauvegarde des sections
 *
 * @description
 * Auto-save avec debounce + file d’attente par section.
 * - Fusionne les payloads successifs (content + settings + title) au lieu de les annuler.
 * - Séquence les PATCH in-flight (AbortController) pour éviter un last-write-wins inversé.
 *
 * @example
 * const { saveSection } = useSectionSave();
 * saveSection(sectionId, { data: { content: newContent } });
 * saveSectionImmediate(sectionId, { title: 'Nouveau titre' });
 */
import { useSectionAPI } from './useSectionAPI';

/**
 * Debounce avec cancel.
 *
 * @param {Function} func
 * @param {number} wait
 * @returns {Function & { cancel: Function }}
 */
function debounce(func, wait) {
  let timeout;
  const debouncedFn = function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };

  debouncedFn.cancel = () => {
    clearTimeout(timeout);
  };

  return debouncedFn;
}

/**
 * Fusion profonde superficielle des clés `data` / `settings` / `params`.
 *
 * @param {Object} base
 * @param {Object} next
 * @returns {Object}
 */
function mergeSectionUpdates(base, next) {
  const out = { ...(base || {}) };
  for (const [key, value] of Object.entries(next || {})) {
    if (
      value !== null
      && typeof value === 'object'
      && !Array.isArray(value)
      && typeof out[key] === 'object'
      && out[key] !== null
      && !Array.isArray(out[key])
    ) {
      out[key] = { ...out[key], ...value };
    } else {
      out[key] = value;
    }
  }
  return out;
}

/** @type {Map<string|number, { pending: Object, timer: Function|null, abort: AbortController|null, chain: Promise<void> }>} */
const queues = new Map();

const sectionAPI = useSectionAPI();

/**
 * @param {Number|Object} delayOrOptions
 * @returns {{delay:number,onQueued:Function|null,onSuccess:Function|null,onError:Function|null}}
 */
const normalizeSaveOptions = (delayOrOptions) => {
  if (typeof delayOrOptions === 'number') {
    return {
      delay: delayOrOptions,
      onQueued: null,
      onSuccess: null,
      onError: null,
    };
  }

  const opts = (delayOrOptions && typeof delayOrOptions === 'object') ? delayOrOptions : {};
  return {
    delay: Number(opts.delay) > 0 ? Number(opts.delay) : 500,
    onQueued: typeof opts.onQueued === 'function' ? opts.onQueued : null,
    onSuccess: typeof opts.onSuccess === 'function' ? opts.onSuccess : null,
    onError: typeof opts.onError === 'function' ? opts.onError : null,
  };
};

/**
 * @param {number|string} sectionId
 */
function ensureQueue(sectionId) {
  if (!queues.has(sectionId)) {
    queues.set(sectionId, {
      pending: {},
      timer: null,
      abort: null,
      chain: Promise.resolve(),
    });
  }
  return queues.get(sectionId);
}

/**
 * Envoie le payload fusionné, en abortant une requête précédente encore ouverte.
 *
 * @param {number|string} sectionId
 * @param {Object} updates
 * @param {{onSuccess?: Function, onError?: Function}} options
 * @returns {Promise<void>}
 */
function flushSection(sectionId, updates, options = {}) {
  const queue = ensureQueue(sectionId);

  if (queue.abort) {
    queue.abort.abort();
    queue.abort = null;
  }

  const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
  queue.abort = controller;

  return sectionAPI.updateSection(sectionId, updates, {
    silent: true,
    signal: controller?.signal,
    onSuccess: () => options?.onSuccess?.(),
    onError: (errors) => {
      if (controller?.signal?.aborted) {
        return;
      }
      console.error('Erreur lors de la sauvegarde de la section:', errors);
      options?.onError?.(errors);
    },
  }).catch((err) => {
    if (controller?.signal?.aborted || err?.name === 'CanceledError' || err?.code === 'ERR_CANCELED') {
      return;
    }
  }).finally(() => {
    if (queue.abort === controller) {
      queue.abort = null;
    }
  });
}

/**
 * Planifie un flush après debounce, en fusionnant avec le pending.
 *
 * @param {number|string} sectionId
 * @param {Object} updates
 * @param {Number|Object} delayOrOptions
 */
const saveSection = (sectionId, updates, delayOrOptions = 500) => {
  const options = normalizeSaveOptions(delayOrOptions);
  const queue = ensureQueue(sectionId);

  queue.pending = mergeSectionUpdates(queue.pending, updates);

  if (queue.timer) {
    queue.timer.cancel();
  }

  const debouncedFn = debounce(() => {
    const payload = queue.pending;
    queue.pending = {};
    queue.timer = null;

    queue.chain = queue.chain
      .catch(() => {})
      .then(() => flushSection(sectionId, payload, {
        onSuccess: options.onSuccess,
        onError: options.onError,
      }));
  }, options.delay);

  queue.timer = debouncedFn;
  debouncedFn();
  options.onQueued?.();
};

/**
 * Flush immédiat : fusionne avec le pending, annule le timer, enchaîne après l’in-flight.
 *
 * @param {number|string} sectionId
 * @param {Object} updates
 * @param {Object} options
 */
const saveSectionImmediate = (sectionId, updates, options = {}) => {
  const queue = ensureQueue(sectionId);

  if (queue.timer) {
    queue.timer.cancel();
    queue.timer = null;
  }

  const payload = mergeSectionUpdates(queue.pending, updates);
  queue.pending = {};

  queue.chain = queue.chain
    .catch(() => {})
    .then(() => flushSection(sectionId, payload, options));
};

/**
 * @returns {{ saveSection: Function, saveSectionImmediate: Function }}
 */
export function useSectionSave() {
  return {
    saveSection,
    saveSectionImmediate,
  };
}
