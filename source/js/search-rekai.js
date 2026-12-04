/**
 * Rek.ai tips on the Typesense search page.
 *
 * The mount is rendered by the typesense_search/before_results slot. This
 * script no-ops when that slot, or Rek.ai, is absent. Page suggestions and
 * questions are separate requests. A missing or empty response leaves that
 * part out of the box.
 */

const SUGGESTION_LIMIT = 6;
const QUESTION_LIMIT = 3;

let callbackInstalled = false;
let questionTogglesBound = false;
let requestGeneration = 0;
let requestBusy = false;
let queuedTerm = '';
let settled = { generation: 0, pages: false, questions: false };

/**
 * Temporary stand-in for predict.rekai.se, which returns no rows locally.
 * Set this to false to use the live response again.
 */
const TEMPORARY_FAKE_PREDICTIONS = false;

const FAKE_FORSKOLA = [
    ['Öppen förskola', '/utbildning-barnomsorg/forskola/oppen-forskola'],
    ['Skolval till förskoleklass och årskurs 7', '/utbildning-barnomsorg/grundskola/val-av-skola'],
    ['Avgifter och regler', '/utbildning-barnomsorg/forskola/avgifter-och-regler'],
    ['Svenska kyrkan - Barn & Familj', '/navetinsatser/svenska-kyrkan-barn-familj'],
    ['Svenska kyrkan- Barn & Familj', '/navetinsatser/svenska-kyrkan-barn-familj-2'],
    ['Byte av skola vid flytt', '/utbildning-barnomsorg/grundskola/val-av-skola/byte-av-skola-vid-flytt'],
    ['Barn och Utbildning', '/kommun-politik/kommunens-organisation/forvaltningar-och-namnder/barn-och-utbildning'],
    ['Barnhälsovård', '/omsorg-stod/familj-barn-och-ungdom/familjens-hus-tabelund/barnhalsovard'],
    ['Söka gymnasieskola', '/utbildning-barnomsorg/gymnasium/val-och-antagning'],
    ['Skolkurator', '/navetinsatser/skolkurator'],
];

const FAKE_OTHER = [
    ['Bibliotek', '/kultur-fritid/bibliotek'],
    ['Kontakt', '/kommunen/kontakt'],
    ['Jobba hos oss', '/arbete-och-arbetsmarknad/jobba-hos-oss'],
    ['Lediga jobb', '/arbete-och-arbetsmarknad/lediga-jobb'],
];

const FAKE_FORSKOLA_QUESTIONS = [
    {
        question: 'Hur anmäler jag mitt barn till förskola?',
        answer: 'Ansökan görs i e-tjänsten. Skicka in den senast fyra månader innan du vill att barnet ska börja.',
        url: '/utbildning-barnomsorg/forskola/ansok-om-forskola',
    },
    {
        question: 'Vad kostar förskolan?',
        answer: 'Avgiften styrs av hushållets inkomst. Maxtaxan sätter det högsta beloppet en familj betalar.',
        url: '/utbildning-barnomsorg/forskola/avgifter-och-regler',
    },
    {
        question: 'Kan jag välja vilken förskola vi vill ha?',
        answer: 'I ansökan anger du vilka förskolor du önskar. Platserna fördelas efter kötid och kommunens regler.',
        url: '',
    },
];

/**
 * @param {string} term
 * @returns {{ predictions: { title: string, url: string, type: string }[] }}
 */
function fakePredictionResponse(term) {
    const normalized = term.toLocaleLowerCase('sv');
    const pages = normalized.includes('förskola') || normalized.includes('forskola') || normalized.includes('barn')
        ? FAKE_FORSKOLA
        : FAKE_OTHER;

    return {
        predictions: pages.map(([title, url]) => ({ title, url, type: 'page' })),
    };
}

/**
 * @param {string} term
 * @returns {{ predictions: { question: string, answer: string, url: string }[] }}
 */
function fakeQuestionResponse(term) {
    const normalized = term.toLocaleLowerCase('sv');
    const questions = normalized.includes('förskola') || normalized.includes('forskola') || normalized.includes('barn')
        ? FAKE_FORSKOLA_QUESTIONS
        : [];

    return { predictions: questions };
}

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
 * @param {string} href
 * @returns {boolean}
 */
function isOtherPage(href) {
    if (href === '') {
        return false;
    }

    try {
        const next = new URL(href).pathname.replace(/\/+$/, '') || '/';
        const current = window.location.pathname.replace(/\/+$/, '') || '/';

        return next !== current;
    } catch {
        return false;
    }
}

/**
 * @param {unknown[]} predictions
 * @returns {boolean}
 */
function isQuestionPayload(predictions) {
    return predictions.length > 0 && predictions.every((item) => (
        item
        && typeof item === 'object'
        && 'question' in item
        && typeof item.question === 'string'
        && !('title' in item && typeof item.title === 'string' && item.title.trim() !== '')
    ));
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
    list.setAttribute('aria-labelledby', 'eslov-rekai-pages-label');

    for (const item of predictions) {
        if (list.childElementCount >= SUGGESTION_LIMIT) {
            break;
        }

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
 * @param {HTMLElement} mount
 * @param {unknown[]} predictions
 * @returns {number}
 */
function renderQuestions(mount, predictions) {
    const list = document.createElement('ul');
    list.className = 'eslov-search-tips__question-list';
    list.setAttribute('aria-labelledby', 'eslov-rekai-questions-label');

    for (const item of predictions) {
        if (list.childElementCount >= QUESTION_LIMIT) {
            break;
        }

        if (!item || typeof item !== 'object') {
            continue;
        }

        const question = 'question' in item && typeof item.question === 'string' ? item.question.trim() : '';
        const answer = 'answer' in item && typeof item.answer === 'string' ? item.answer.trim() : '';

        if (question === '' || answer === '') {
            continue;
        }

        const answerId = `eslov-rekai-answer-${list.childElementCount + 1}`;
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'eslov-search-tips__question';
        button.setAttribute('aria-expanded', 'false');
        button.setAttribute('aria-controls', answerId);

        const label = document.createElement('span');
        label.className = 'eslov-search-tips__question-text';
        label.textContent = question;

        const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chevron.setAttribute('class', 'eslov-search-tips__chevron');
        chevron.setAttribute('viewBox', '0 0 16 16');
        chevron.setAttribute('aria-hidden', 'true');
        chevron.setAttribute('focusable', 'false');
        const chevronPath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        chevronPath.setAttribute('d', 'M3.2 5.7 8 10.4l4.8-4.7');
        chevronPath.setAttribute('fill', 'none');
        chevronPath.setAttribute('stroke', 'currentColor');
        chevronPath.setAttribute('stroke-width', '1.6');
        chevronPath.setAttribute('stroke-linecap', 'round');
        chevronPath.setAttribute('stroke-linejoin', 'round');
        chevron.append(chevronPath);
        button.append(label, chevron);

        const panel = document.createElement('div');
        panel.id = answerId;
        panel.className = 'eslov-search-tips__answer';
        panel.hidden = true;

        const answerText = document.createElement('p');
        answerText.textContent = answer;
        panel.append(answerText);

        const href = predictionHref('url' in item ? item.url : '');

        if (isOtherPage(href)) {
            const more = document.createElement('p');
            more.className = 'eslov-search-tips__more';
            const link = document.createElement('a');
            link.href = href;
            link.textContent = 'Läs mer';
            more.append(link);
            panel.append(more);
        }

        const row = document.createElement('li');
        row.className = 'eslov-search-tips__question-item';
        row.append(button, panel);
        list.append(row);
    }

    mount.replaceChildren(list);

    return list.childElementCount;
}

/**
 * @param {HTMLElement} button
 */
function toggleQuestion(button) {
    const list = button.closest('.eslov-search-tips__question-list');

    if (!(list instanceof HTMLElement)) {
        return;
    }

    const shouldOpen = button.getAttribute('aria-expanded') !== 'true';

    for (const other of list.querySelectorAll('.eslov-search-tips__question')) {
        const open = other === button && shouldOpen;
        other.setAttribute('aria-expanded', open ? 'true' : 'false');
        const panelId = other.getAttribute('aria-controls');
        const panel = panelId ? document.getElementById(panelId) : null;

        if (panel instanceof HTMLElement) {
            panel.hidden = !open;
        }
    }
}

function refreshBox() {
    const wrapper = document.querySelector('[data-eslov-rekai-tips]');
    const pages = document.querySelector('[data-eslov-rekai-pages]');
    const questions = document.querySelector('[data-eslov-rekai-questions]');
    const tipsEl = document.getElementById('searchtips');
    const questionsEl = document.getElementById('searchquestions');

    if (!(wrapper instanceof HTMLElement) || !(pages instanceof HTMLElement) || !(questions instanceof HTMLElement)) {
        return;
    }

    const pageCount = tipsEl instanceof HTMLElement ? tipsEl.querySelectorAll('.rek-prediction__item').length : 0;
    const questionCount = questionsEl instanceof HTMLElement
        ? questionsEl.querySelectorAll('.eslov-search-tips__question').length
        : 0;

    pages.hidden = pageCount === 0;
    questions.hidden = questionCount === 0;
    wrapper.hidden = pageCount === 0 && questionCount === 0;
}

/**
 * @param {'pages' | 'questions'} kind
 * @param {number} generation
 */
function partDone(kind, generation) {
    if (generation !== requestGeneration || !requestBusy) {
        return;
    }

    if (settled.generation !== generation) {
        settled = { generation, pages: false, questions: false };
    }

    if (settled[kind]) {
        return;
    }

    settled[kind] = true;
    refreshBox();

    if (!settled.pages || !settled.questions) {
        return;
    }

    finishRequest(generation);
}

/**
 * @param {unknown} data
 * @param {unknown} element
 */
function onRekaiPredictionDone(data, element) {
    if (!(element instanceof HTMLElement) || element.id !== 'searchtips') {
        return;
    }

    const generation = Number(element.getAttribute('data-eslov-rekai-generation'));

    if (!Number.isFinite(generation) || generation !== requestGeneration) {
        return;
    }

    const predictions = data && typeof data === 'object' && Array.isArray(data.predictions)
        ? data.predictions
        : [];

    if (isQuestionPayload(predictions)) {
        return;
    }

    const term = (element.getAttribute('data-term') ?? '').trim();
    const count = term === '' ? 0 : renderPredictions(element, predictions);

    if (count === 0) {
        element.replaceChildren();
    }

    partDone('pages', generation);
}

/**
 * @param {unknown} data
 * @param {number} generation
 */
function onQuestionsDone(data, generation) {
    const mount = document.getElementById('searchquestions');

    if (!(mount instanceof HTMLElement) || generation !== requestGeneration) {
        return;
    }

    const predictions = data && typeof data === 'object' && Array.isArray(data.predictions)
        ? data.predictions
        : [];
    const count = renderQuestions(mount, predictions);

    if (count === 0) {
        mount.replaceChildren();
    }

    partDone('questions', generation);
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

        // The sample data is drawn by hand. Rek.ai still calls this with an
        // empty page list and would wipe those links.
        if (TEMPORARY_FAKE_PREDICTIONS) {
            return;
        }

        onRekaiPredictionDone(data, element);
    };
}

function bindQuestionToggles() {
    if (questionTogglesBound) {
        return;
    }

    const root = document.querySelector('[data-eslov-rekai-questions]');

    if (!(root instanceof HTMLElement)) {
        return;
    }

    questionTogglesBound = true;
    root.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        const button = target?.closest('.eslov-search-tips__question');

        if (!(button instanceof HTMLButtonElement) || !root.contains(button)) {
            return;
        }

        toggleQuestion(button);
    });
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

function clearTips() {
    const wrapper = document.querySelector('[data-eslov-rekai-tips]');
    const pages = document.querySelector('[data-eslov-rekai-pages]');
    const questions = document.querySelector('[data-eslov-rekai-questions]');
    const tipsEl = document.getElementById('searchtips');
    const questionsEl = document.getElementById('searchquestions');

    if (wrapper instanceof HTMLElement) {
        wrapper.hidden = true;
    }

    if (pages instanceof HTMLElement) {
        pages.hidden = true;
    }

    if (questions instanceof HTMLElement) {
        questions.hidden = true;
    }

    tipsEl?.replaceChildren();
    questionsEl?.replaceChildren();
    tipsEl?.removeAttribute('data-term');
    tipsEl?.removeAttribute('data-eslov-rekai-generation');
}

/**
 * @param {number} generation
 */
function requestQuestions(generation, term) {
    if (TEMPORARY_FAKE_PREDICTIONS) {
        return;
    }

    if (typeof window.__rekai?.predict !== 'function') {
        onQuestionsDone({ predictions: [] }, generation);
        return;
    }

    try {
        window.__rekai.predict({
            params: {
                entitytype: 'rekai-qna',
                nrofhits: QUESTION_LIMIT,
                term,
            },
        }, (data) => onQuestionsDone(data, generation));
    } catch {
        onQuestionsDone({ predictions: [] }, generation);
    }
}

function runQueuedTerm() {
    const wrapper = document.querySelector('[data-eslov-rekai-tips]');
    const tipsEl = document.getElementById('searchtips');
    const questionsEl = document.getElementById('searchquestions');

    if (!(wrapper instanceof HTMLElement) || !(tipsEl instanceof HTMLElement) || !window.__rekai?.checkAndCreatePredictions) {
        return;
    }

    if (requestBusy) {
        return;
    }

    const term = queuedTerm.trim();

    if (term === '') {
        clearTips();
        return;
    }

    requestBusy = true;
    const generation = ++requestGeneration;
    settled = { generation, pages: false, questions: false };
    tipsEl.setAttribute('data-eslov-rekai-generation', String(generation));
    tipsEl.setAttribute('data-term', term);
    tipsEl.replaceChildren();
    questionsEl?.replaceChildren();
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

    if (TEMPORARY_FAKE_PREDICTIONS) {
        window.setTimeout(() => {
            if (generation !== requestGeneration) {
                return;
            }

            onRekaiPredictionDone(fakePredictionResponse(term), tipsEl);
            onQuestionsDone(fakeQuestionResponse(term), generation);
        }, 350);

        return;
    }

    requestQuestions(generation, term);

    try {
        window.__rekai.checkAndCreatePredictions(window.__rekai.customer);
    } catch {
        onRekaiPredictionDone({ predictions: [] }, tipsEl);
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

    const term = String(rawQuery ?? '').trim();
    const currentTerm = (tipsEl.getAttribute('data-term') ?? '').trim();

    // Leaving the field commits the same search again. Keep the box as it is.
    if (term === currentTerm) {
        queuedTerm = term;
        return;
    }

    queuedTerm = term;
    runQueuedTerm();
}

function bindSearchUpdates() {
    installPredictionCallback();
    bindQuestionToggles();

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
