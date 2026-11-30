/**
 * Rek.ai tips on the Typesense search page.
 *
 * The mount is rendered by the typesense_search/before_results slot. This
 * script no-ops when that slot, or Rek.ai, is absent.
 */

let callbackInstalled = false;
let requestGeneration = 0;
let requestBusy = false;
let queuedTerm = '';

/**
 * @param {unknown} url
 * @returns {string}
 */
function predictionHref(url) {
    if (typeof url !== 'string' || url.trim() === '') {
        return '';
    }

    try {
        const parsed = new URL(url, window.location.origin);

        if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
            return '';
        }

        return parsed.href;
    } catch {
        return '';
    }
}

/**
 * Rek.ai appends into an existing list. Draw the current response instead.
 *
 * @param {HTMLElement} tipsEl
 * @param {unknown[]} predictions
 * @returns {number}
 */
function renderPredictions(tipsEl, predictions) {
    const list = document.createElement('ul');
    list.className = 'rek-prediction__list';

    for (const item of predictions) {
        if (!item || typeof item !== 'object') {
            continue;
        }

        const title = 'title' in item && typeof item.title === 'string' ? item.title.trim() : '';
        const href = predictionHref('url' in item ? item.url : '');

        if (title === '' || href === '') {
            continue;
        }

        const link = document.createElement('a');
        link.className = 'rek-prediction__link';
        link.href = href;
        link.textContent = title;

        const row = document.createElement('li');
        row.className = 'rek-prediction__item';
        row.append(link);
        list.append(row);
    }

    tipsEl.replaceChildren(list);

    return list.childElementCount;
}

/**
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

    const generation = Number(element.getAttribute('data-eslov-rekai-generation'));

    if (!Number.isFinite(generation) || generation !== requestGeneration) {
        return;
    }

    const term = (element.getAttribute('data-term') ?? '').trim();
    const predictions = data && typeof data === 'object' && Array.isArray(data.predictions)
        ? data.predictions
        : [];
    const count = term === '' ? 0 : renderPredictions(element, predictions);

    if (count === 0) {
        element.replaceChildren();
    }

    wrapper.hidden = count === 0;
    finishRequest(generation);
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
 * @param {number} generation
 */
function finishRequest(generation) {
    if (generation !== requestGeneration || !requestBusy) {
        return;
    }

    requestBusy = false;

    const tipsEl = document.getElementById('searchtips');
    const currentTerm = tipsEl?.getAttribute('data-term') ?? '';

    if (queuedTerm !== currentTerm) {
        runQueuedTerm();
    }
}

function runQueuedTerm() {
    const wrapper = document.querySelector('[data-eslov-rekai-tips]');
    const tipsEl = document.getElementById('searchtips');

    if (!(wrapper instanceof HTMLElement) || !(tipsEl instanceof HTMLElement) || !window.__rekai?.checkAndCreatePredictions) {
        return;
    }

    if (requestBusy) {
        return;
    }

    const term = queuedTerm.trim();

    if (term === '') {
        wrapper.hidden = true;
        tipsEl.replaceChildren();
        tipsEl.removeAttribute('data-term');
        tipsEl.removeAttribute('data-eslov-rekai-generation');
        return;
    }

    requestBusy = true;
    const generation = ++requestGeneration;
    tipsEl.setAttribute('data-eslov-rekai-generation', String(generation));
    tipsEl.setAttribute('data-term', term);
    tipsEl.replaceChildren();
    wrapper.hidden = true;

    window.setTimeout(() => {
        if (generation !== requestGeneration || !requestBusy) {
            return;
        }

        requestGeneration += 1;
        requestBusy = false;

        const currentTerm = tipsEl.getAttribute('data-term') ?? '';

        if (queuedTerm !== currentTerm) {
            runQueuedTerm();
        }
    }, 8000);

    try {
        window.__rekai.checkAndCreatePredictions(window.__rekai.customer);
    } catch {
        requestBusy = false;
        wrapper.hidden = true;
    }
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

    queuedTerm = String(rawQuery ?? '').trim();
    runQueuedTerm();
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
