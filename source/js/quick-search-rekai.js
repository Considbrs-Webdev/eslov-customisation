/**
 * Rek.ai questions in the Typesense quick-search slot.
 *
 * typesense-search owns the slot and the dropdown. This script renders
 * approved questions into the slot element it is given. It does nothing
 * when that API, or Rek.ai, is absent.
 */

const QUESTION_LIMIT = 3;

/**
 * Temporary stand-in for predict.rekai.se, which returns no rows locally.
 * Set this to false to use the live response again.
 */
const TEMPORARY_FAKE_PREDICTIONS = false;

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

let listening = false;
const boundSlots = new WeakSet();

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
 * @param {unknown} data
 * @returns {{ question: string, answer: string, href: string }[]}
 */
function collectQuestions(data) {
    const predictions = data && typeof data === 'object' && Array.isArray(data.predictions)
        ? data.predictions
        : [];
    const questions = [];

    for (const item of predictions) {
        if (questions.length >= QUESTION_LIMIT) {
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

        questions.push({
            question,
            answer,
            href: predictionHref('url' in item ? item.url : ''),
        });
    }

    return questions;
}

/**
 * @param {HTMLElement} slotEl
 */
function clearSlot(slotEl) {
    slotEl.replaceChildren();
    slotEl.hidden = true;
}

/**
 * @param {HTMLButtonElement} button
 */
function toggleQuestion(button) {
    const expanded = button.getAttribute('aria-expanded') === 'true';
    const next = !expanded;
    button.setAttribute('aria-expanded', next ? 'true' : 'false');

    const indicator = button.querySelector('.eslov-qs-qna__indicator');

    if (indicator) {
        indicator.textContent = next ? '−' : '+';
    }

    const panelId = button.getAttribute('aria-controls');
    const slot = button.closest('.ts-qs-slot');
    const panel = panelId && slot instanceof HTMLElement
        ? slot.querySelector(`#${CSS.escape(panelId)}`)
        : null;

    if (panel instanceof HTMLElement) {
        panel.hidden = !next;
    }
}

/**
 * @param {HTMLElement} slotEl
 */
function bindSlotToggles(slotEl) {
    if (boundSlots.has(slotEl)) {
        return;
    }

    boundSlots.add(slotEl);
    slotEl.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        const button = target?.closest('.eslov-qs-qna__question');

        if (!(button instanceof HTMLButtonElement) || !slotEl.contains(button)) {
            return;
        }

        toggleQuestion(button);
    });
}

/**
 * @param {HTMLElement} slotEl
 * @param {string} instanceId
 * @param {{ question: string, answer: string, href: string }[]} questions
 */
function sparkleIcon() {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'eslov-qs-qna__mark');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');

    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('fill', 'currentColor');
    path.setAttribute('d', 'M12 1.15c.3 4.35 1.75 6.55 6.55 8.35-4.8 1.8-6.25 4-6.55 8.35-.3-4.35-1.75-6.55-6.55-8.35 4.8-1.8 6.25-4 6.55-8.35Z');
    svg.append(path);

    return svg;
}

function renderQuestions(slotEl, instanceId, questions) {
    const labelId = `${instanceId}-rekai-qna-label`;
    const root = document.createElement('div');
    root.className = 'eslov-qs-qna';

    const heading = document.createElement('p');
    heading.className = 'eslov-qs-qna__label';
    heading.id = labelId;

    const headingText = document.createElement('span');
    headingText.textContent = 'Frågor och svar';
    heading.append(sparkleIcon(), headingText);

    const list = document.createElement('ul');
    list.className = 'eslov-qs-qna__list';
    list.setAttribute('aria-labelledby', labelId);

    questions.forEach((item, index) => {
        const answerId = `${instanceId}-rekai-qna-${index}`;
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'eslov-qs-qna__question';
        button.setAttribute('aria-expanded', 'false');
        button.setAttribute('aria-controls', answerId);

        const label = document.createElement('span');
        label.className = 'eslov-qs-qna__question-text';
        label.textContent = item.question;

        const indicator = document.createElement('span');
        indicator.className = 'eslov-qs-qna__indicator';
        indicator.setAttribute('aria-hidden', 'true');
        indicator.textContent = '+';
        button.append(label, indicator);

        const panel = document.createElement('div');
        panel.id = answerId;
        panel.className = 'eslov-qs-qna__answer';
        panel.hidden = true;

        const answerText = document.createElement('p');
        answerText.textContent = item.answer;
        panel.append(answerText);

        if (isOtherPage(item.href)) {
            const more = document.createElement('p');
            more.className = 'eslov-qs-qna__more';
            const link = document.createElement('a');
            link.href = item.href;
            link.textContent = 'Läs mer';
            more.append(link);
            panel.append(more);
        }

        const row = document.createElement('li');
        row.className = 'eslov-qs-qna__item';
        row.append(button, panel);
        list.append(row);
    });

    root.append(heading, list);
    slotEl.replaceChildren(root);
    slotEl.hidden = false;
}

/**
 * @param {HTMLElement} slotEl
 * @param {string} instanceId
 * @param {unknown} data
 */
function showQuestions(slotEl, instanceId, data) {
    const questions = collectQuestions(data);

    if (questions.length === 0) {
        clearSlot(slotEl);
        return;
    }

    renderQuestions(slotEl, instanceId, questions);
}

/**
 * @param {HTMLElement} slotEl
 * @param {string} instanceId
 * @param {string} term
 * @param {number} requestId
 * @param {(id?: number) => boolean} isLatestRequest
 */
function requestQuestions(slotEl, instanceId, term, requestId, isLatestRequest) {
    const apply = (data) => {
        if (!isLatestRequest(requestId)) {
            return;
        }

        showQuestions(slotEl, instanceId, data);
    };

    if (TEMPORARY_FAKE_PREDICTIONS) {
        window.setTimeout(() => apply(fakeQuestionResponse(term)), 350);
        return;
    }

    if (typeof window.__rekai?.predict !== 'function') {
        clearSlot(slotEl);
        return;
    }

    try {
        window.__rekai.predict({
            params: {
                entitytype: 'rekai-qna',
                nrofhits: QUESTION_LIMIT,
                term,
            },
        }, apply);
    } catch {
        clearSlot(slotEl);
    }
}

/**
 * @param {{ instanceId?: string, query?: string, requestId?: number, isLatestRequest?: (id?: number) => boolean, slotEl?: HTMLElement }} detail
 */
function onQuery(detail) {
    const slotEl = detail?.slotEl;

    if (!(slotEl instanceof HTMLElement) || typeof detail.isLatestRequest !== 'function') {
        return;
    }

    const instanceId = typeof detail.instanceId === 'string' && detail.instanceId !== ''
        ? detail.instanceId
        : 'qs';
    const term = typeof detail.query === 'string' ? detail.query.trim() : '';

    bindSlotToggles(slotEl);
    slotEl.hidden = true;

    if (term === '') {
        slotEl.replaceChildren();
        return;
    }

    requestQuestions(slotEl, instanceId, term, detail.requestId, detail.isLatestRequest);
}

/**
 * @param {{ reason?: string, slotEl?: HTMLElement }} detail
 */
function onClose(detail) {
    const slotEl = detail?.slotEl;

    if (!(slotEl instanceof HTMLElement)) {
        return;
    }

    if (detail.reason === 'empty' || detail.reason === 'disabled') {
        clearSlot(slotEl);
    }
}

function listen() {
    if (listening || typeof window.typesenseQuickSearch?.on !== 'function') {
        return;
    }

    listening = true;
    window.typesenseQuickSearch.on('query', onQuery);
    window.typesenseQuickSearch.on('close', onClose);
}

function whenQuickSearchReady() {
    if (typeof window.typesenseQuickSearch?.on === 'function') {
        listen();
        return;
    }

    window.addEventListener('typesense-quick-search:ready', listen, { once: true });
}

function whenRekaiReady() {
    if (typeof window.__rekai?.ready === 'function') {
        window.__rekai.ready(whenQuickSearchReady);
        return;
    }

    window.addEventListener('rekai.load', () => {
        if (typeof window.__rekai?.ready === 'function') {
            window.__rekai.ready(whenQuickSearchReady);
            return;
        }

        whenQuickSearchReady();
    }, { once: true });
}

whenRekaiReady();
