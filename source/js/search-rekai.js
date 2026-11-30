/**
 * Rek.ai tips on the Typesense search page.
 *
 * The mount is rendered by the typesense_search/before_results slot. This
 * script no-ops when that slot, or Rek.ai, is absent.
 */

let callbackInstalled = false;

/**
 * Rek.ai calls the global rekPredictionDone(data, element) after it fills a
 * .rek-prediction node. It does not dispatch an event.
 *
 * @param {unknown} data
 * @param {unknown} element
 */
function onRekaiPredictionDone(data, element) {
    if (!(element instanceof HTMLElement) || element.id !== 'searchtips') {
        return;
    }

    const wrapper = element.closest('[data-eslov-rekai-tips]');

    if (!(wrapper instanceof HTMLElement)) {
        return;
    }

    const term = (element.getAttribute('data-term') ?? '').trim();
    const predictions = data && typeof data === 'object' && Array.isArray(data.predictions)
        ? data.predictions
        : [];

    wrapper.hidden = term === '' || predictions.length === 0;
}

function installPredictionCallback() {
    if (callbackInstalled) {
        return;
    }

    callbackInstalled = true;
    const previous = typeof window.rekPredictionDone === 'function' ? window.rekPredictionDone : null;

    window.rekPredictionDone = (data, element) => {
        if (previous) {
            previous(data, element);
        }

        onRekaiPredictionDone(data, element);
    };
}

/**
 * @param {string} rawQuery
 */
function syncRekaiTips(rawQuery) {
    const wrapper = document.querySelector('[data-eslov-rekai-tips]');
    const tipsEl = document.getElementById('searchtips');

    if (!(wrapper instanceof HTMLElement) || !(tipsEl instanceof HTMLElement) || !window.__rekai?.checkAndCreatePredictions) {
        return;
    }

    const term = String(rawQuery ?? '').trim();

    if (!term) {
        wrapper.hidden = true;
        tipsEl.innerHTML = '';
        tipsEl.removeAttribute('data-term');
        return;
    }

    tipsEl.setAttribute('data-term', term);
    wrapper.hidden = true;

    try {
        window.__rekai.checkAndCreatePredictions(window.__rekai.customer);
    } catch {
        wrapper.hidden = true;
    }
}

function bindSearchUpdates() {
    installPredictionCallback();

    if (typeof window.typesenseSearch?.on === 'function') {
        window.typesenseSearch.on('query', ({ query }) => syncRekaiTips(query));
        return;
    }

    const readUrlQuery = () => new URLSearchParams(window.location.search).get('s') ?? '';

    syncRekaiTips(readUrlQuery());
    window.addEventListener('urlstatechange', () => syncRekaiTips(readUrlQuery()));
    window.addEventListener('popstate', () => syncRekaiTips(readUrlQuery()));
}

if (typeof window.__rekai?.ready === 'function') {
    window.__rekai.ready(bindSearchUpdates);
}
