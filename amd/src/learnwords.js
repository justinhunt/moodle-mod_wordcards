// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * The Learn Words step: go through the cards, say which words are known already, and show it in a quick check.
 *
 * @module     mod_wordcards/learnwords
 * @copyright  2026 Poodll
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {get_string as getString} from 'core/str';
import cardactions from 'mod_wordcards/cardactions';

const COMPONENT = 'mod_wordcards';
const SWIPE_DISTANCE = 70;
const TAP_DISTANCE = 8;
const FLY_TIME = 200;
const OPTION_COUNT = 5;

/** @type {HTMLElement} the page, and a finder for its parts */
let root;
const region = name => root.querySelector(`[data-region="${name}"]`);
const action = name => root.querySelector(`[data-action="${name}"]`);

let cards = [];
let segments = [];
let hints = [];
let position = 0;
/** @type {Set<string>} the ids of the words the student says they know */
let chosen = new Set();
let quiz = null;
/** @type {boolean} true while a card moves or something is being saved */
let busy = false;
let screen = 'cards';
let knownToSave = [];

const canClaim = () => root.dataset.canclaim === '1';
const isRtl = () => getComputedStyle(root).direction === 'rtl';
const card = () => cards[position];
const isLast = () => position === cards.length - 1;
const canChoose = () => canClaim() && !card().dataset.learned && !chosen.has(card().dataset.termid)
    && chosen.size < Number(root.dataset.max);

const announce = text => {
    region('live').textContent = text;
};

const shuffle = list => {
    const result = [...list];
    for (let i = result.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [result[i], result[j]] = [result[j], result[i]];
    }
    return result;
};

/**
 * Remember the place in the cards, so that leaving part way loses nothing. Browsers can refuse storage.
 */
const remember = () => {
    if (!canClaim()) {
        return;
    }
    try {
        sessionStorage.setItem(root.dataset.storagekey, JSON.stringify({at: card().dataset.termid, chosen: [...chosen]}));
    } catch (e) {
        // The student starts from the first card if they leave.
    }
};

const forget = () => {
    try {
        sessionStorage.removeItem(root.dataset.storagekey);
    } catch (e) {
        // Then nothing was stored either.
    }
};

/**
 * Go back to where the student was, leaving out words that have since been removed or learned.
 */
const recall = () => {
    if (!canClaim()) {
        return;
    }
    let saved;
    try {
        saved = JSON.parse(sessionStorage.getItem(root.dataset.storagekey));
    } catch (e) {
        saved = null;
    }
    if (!saved || !Array.isArray(saved.chosen)) {
        return;
    }
    position = Math.max(0, cards.findIndex(item => item.dataset.termid === saved.at));
    const open = cards.filter(item => !item.dataset.learned).map(item => item.dataset.termid);
    chosen = new Set(saved.chosen.filter(id => open.includes(id)).slice(0, Number(root.dataset.max)));
};

/**
 * Show one side of a two sided card.
 *
 * @param {HTMLElement} item the card
 * @param {boolean} showback
 */
const turnTo = (item, showback) => {
    const back = item.querySelector('[data-face="details"]');
    if (back) {
        back.hidden = !showback;
        item.querySelector('[data-face="term"]').hidden = showback;
    }
};

const stopMedia = () => {
    root.querySelector('audio').pause();
    cardactions.clearYouGlish();
};

/**
 * Show the current card and everything that depends on it.
 */
const drawCard = () => {
    const known = chosen.has(card().dataset.termid);
    cards.forEach((item, i) => {
        item.hidden = i !== position;
        item.style.transition = item.style.transform = item.style.opacity = '';
        item.classList.toggle('wc-learn-known', known && i === position);
        if (!item.dataset.learned) {
            item.querySelector('[data-region="badge"]').hidden = !chosen.has(item.dataset.termid);
        }
    });
    // Have the next picture ready.
    cards[position + 1]?.querySelectorAll('img').forEach(img => img.setAttribute('loading', 'eager'));

    segments.forEach((segment, i) => {
        const good = cards[i].dataset.learned || chosen.has(cards[i].dataset.termid);
        segment.className = [good ? 'wc-good' : (i < position ? 'wc-seen' : ''), i === position ? 'wc-current' : ''].join(' ');
    });
    region('position').textContent = card().dataset.position;

    const next = action('next');
    const nextlabel = region('nextlabel');
    next.disabled = false;
    nextlabel.textContent = isLast() ? nextlabel.dataset.finish : nextlabel.dataset.next;
    next.querySelector('.fa').className = 'fa ' + (isLast() ? 'fa-check' : 'fa-arrow-right');
    if (position === 0 && document.activeElement === action('back')) {
        next.focus();
    }
    action('back').disabled = position === 0;

    // While the finger is down for a swipe the page must not scroll with it.
    root.classList.toggle('wc-learn-swipedown', canChoose());
    if (canClaim()) {
        const know = action('know');
        const label = region('knowlabel');
        const hint = region('hint');
        if (know === document.activeElement && !known && !canChoose()) {
            next.focus();
        }
        know.disabled = !known && !canChoose();
        know.hidden = Boolean(card().dataset.learned);
        label.textContent = known ? label.dataset.undo : label.dataset.know;
        region('knowicon').className = 'fa ' + (known ? 'fa-undo' : 'fa-arrow-down');
        hint.hidden = know.hidden;
        hint.textContent = known ? hint.dataset.chosen : hints[Number(root.dataset.max) - chosen.size];
    }
};

/**
 * Show one of the screens: cards, intro, quiz or result.
 *
 * @param {string} name
 * @param {string|null} focus the region to move the focus to
 */
const showScreen = (name, focus = null) => {
    screen = name;
    root.querySelectorAll('[data-screen]').forEach(section => {
        section.hidden = section.dataset.screen !== name;
    });
    region('segments').hidden = name === 'intro' || name === 'result';
    if (name !== 'cards') {
        getString('learn_check', COMPONENT).then(text => {
            if (screen !== 'cards') {
                region('position').textContent = text;
            }
            return text;
        }).catch(() => null);
    }
    if (focus) {
        region(focus).focus({preventScroll: true});
        if (root.getBoundingClientRect().top < 0) {
            root.scrollIntoView();
        }
    }
};

/**
 * Move the card off the screen, then do something and show the new current card.
 *
 * @param {number} x how far it goes sideways
 * @param {number} y how far it goes down
 * @param {Function} then
 */
const flyAway = (x, y, then) => {
    const finish = () => {
        busy = false;
        stopMedia();
        then();
        turnTo(card(), false);
        drawCard();
        remember();
        announce(`${card().dataset.term}, ${card().dataset.position}`);
    };
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        finish();
        // As long as the card would take to move, so that a double click counts once here too.
        busy = true;
        setTimeout(() => {
            busy = false;
        }, FLY_TIME);
        return;
    }
    busy = true;
    const item = card();
    item.style.transition = `transform ${FLY_TIME}ms ease-in, opacity ${FLY_TIME}ms`;
    item.style.transform = `translate(${x}px, ${y}px) rotate(${x / 40}deg)`;
    item.style.opacity = 0;
    setTimeout(finish, FLY_TIME);
};

const putBack = () => {
    card().style.transition = `transform ${FLY_TIME}ms`;
    card().style.transform = '';
};

/**
 * Save that the student has been through the words, and which of them they know.
 *
 * @param {string[]} known term ids
 * @param {Function} then what to do when it is saved
 */
const save = async(known, then) => {
    busy = true;
    knownToSave = known;
    region('error').hidden = true;
    action('next').disabled = true;
    let saved;
    try {
        saved = await Ajax.call([{
            methodname: 'mod_wordcards_complete_learn',
            args: {modid: Number(root.dataset.modid), knowntermids: known.map(Number)},
        }])[0];
    } catch (e) {
        busy = false;
        action('next').disabled = false;
        region('error').hidden = false;
        action('retry').focus();
        return;
    }
    busy = false;
    forget();
    if (saved) {
        then();
    } else {
        // It was already done, in another window. The menu shows how things stand.
        goHome();
    }
};

const goHome = () => {
    window.location.assign(root.dataset.homeurl);
};

const listItem = (text, extra = '', good = null) => {
    const li = document.createElement('li');
    if (good !== null) {
        const icon = document.createElement('i');
        icon.className = 'fa ' + (good ? 'fa-check' : 'fa-times');
        icon.setAttribute('aria-hidden', 'true');
        li.classList.add(good ? 'wc-good' : 'wc-bad');
        li.append(icon);
    }
    li.append(Object.assign(document.createElement('span'), {textContent: text}));
    if (extra) {
        li.append(Object.assign(document.createElement('b'), {textContent: extra}));
    }
    return li;
};

/**
 * The cards of the words the student has chosen, in order.
 *
 * @returns {HTMLElement[]}
 */
const chosenCards = () => cards.filter(item => chosen.has(item.dataset.termid));

const showIntro = async() => {
    const count = chosen.size;
    region('chosen').replaceChildren(...chosenCards().map(item => listItem(item.dataset.term)));
    region('introtitle').textContent = await getString(count === 1 ? 'learn_checkone' : 'learn_checkmany', COMPONENT, count);
    showScreen('intro', 'introtitle');
};

const showResult = async() => {
    const list = region('results');
    const text = region('resulttext');
    const known = quiz.results.filter(Boolean).length;
    list.replaceChildren(...quiz.items.map((item, i) => listItem(
        item.dataset.term, quiz.results[i] ? list.dataset.known : list.dataset.practice, quiz.results[i])));
    text.textContent = known === quiz.items.length ? text.dataset.all : text.dataset.some;
    region('resulttitle').textContent = await getString('learn_result', COMPONENT, {known, total: quiz.items.length});
    showScreen('result', 'resulttitle');
};

/**
 * The words to choose between: the right one, and others that could not also be right.
 *
 * @param {HTMLElement} answer
 * @returns {HTMLElement[]}
 */
const pickOptions = answer => {
    const meaning = item => item.querySelector('[data-region="definition"]').textContent.trim();
    const seen = new Set([answer.dataset.term]);
    const others = shuffle(cards).filter(item => {
        const usable = !seen.has(item.dataset.term) && meaning(item) !== meaning(answer);
        seen.add(item.dataset.term);
        return usable;
    });
    return shuffle([answer, ...others.slice(0, OPTION_COUNT - 1)]);
};

const drawQuestion = () => {
    const answer = quiz.items[quiz.at];
    quiz.answered = false;
    region('question').innerHTML = answer.querySelector('[data-region="definition"]').innerHTML;
    region('options').replaceChildren(...pickOptions(answer).map((item, i) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.action = 'answer';
        button.dataset.termid = item.dataset.termid;
        const number = Object.assign(document.createElement('kbd'), {textContent: i + 1});
        number.setAttribute('aria-hidden', 'true');
        button.append(number, Object.assign(document.createElement('span'), {textContent: item.dataset.term}));
        const li = document.createElement('li');
        li.append(button);
        return li;
    }));
    region('segments').replaceChildren(...quiz.items.map((item, i) => {
        const segment = document.createElement('i');
        const result = quiz.results[i];
        const outcome = result ? 'wc-good' : 'wc-bad';
        segment.className = [result === undefined ? '' : outcome, i === quiz.at ? 'wc-current' : ''].join(' ');
        return segment;
    }));
    showScreen('quiz', 'question');
};

const startQuiz = () => {
    quiz = {items: shuffle(chosenCards()), at: 0, results: [], answered: false};
    drawQuestion();
};

const answerQuestion = button => {
    if (quiz.answered || busy) {
        return;
    }
    quiz.answered = true;
    const answer = quiz.items[quiz.at];
    const right = button.dataset.termid === answer.dataset.termid;
    quiz.results.push(right);
    region('options').querySelectorAll('button').forEach(option => {
        const isAnswer = option.dataset.termid === answer.dataset.termid;
        option.setAttribute('aria-disabled', 'true');
        if (isAnswer || option === button) {
            option.classList.add(isAnswer ? 'wc-good' : 'wc-bad');
            const icon = document.createElement('i');
            icon.className = 'fa ' + (isAnswer ? 'fa-check' : 'fa-times');
            icon.setAttribute('aria-hidden', 'true');
            option.append(icon);
        }
    });
    getString(right ? 'learn_correct' : 'learn_incorrect', COMPONENT, answer.dataset.term).then(announce).catch(() => null);

    setTimeout(() => {
        quiz.at++;
        if (quiz.at < quiz.items.length) {
            drawQuestion();
            return;
        }
        save(quiz.items.filter((item, i) => quiz.results[i]).map(item => item.dataset.termid), showResult);
    }, right ? 900 : 1800);
};

/**
 * Go to the next or previous card. After the last card this step is finished.
 *
 * @param {number} direction 1 or -1
 */
const move = direction => {
    if (busy) {
        return;
    }
    if (direction > 0 && isLast()) {
        putBack();
        if (chosen.size) {
            stopMedia();
            showIntro();
        } else {
            save([], goHome);
        }
        return;
    }
    if (position + direction < 0) {
        putBack();
        return;
    }
    flyAway(direction * (isRtl() ? 1 : -1) * 460, 0, () => {
        position += direction;
    });
};

/**
 * Say that the word on this card is known already, or take that back.
 */
const know = () => {
    if (busy) {
        return;
    }
    const id = card().dataset.termid;
    if (chosen.has(id)) {
        chosen.delete(id);
    } else if (!canChoose()) {
        putBack();
        return;
    } else if (!isLast()) {
        flyAway(0, 420, () => {
            chosen.add(id);
            position++;
        });
        return;
    } else {
        putBack();
        chosen.add(id);
    }
    drawCard();
    remember();
    announce(region('hint').textContent);
};

const turn = byButton => {
    const back = card().querySelector('[data-face="details"]');
    if (!back) {
        return;
    }
    stopMedia();
    turnTo(card(), back.hidden);
    if (byButton) {
        card().querySelector('[data-face]:not([hidden]) [data-action="turn"]').focus({preventScroll: true});
    }
};

const registerSwipes = () => {
    const stack = root.querySelector('.wc-learn-stack');
    let drag = null;
    const distance = e => ({x: e.clientX - drag.x, y: e.clientY - drag.y});

    stack.addEventListener('pointerdown', e => {
        if (busy || drag || e.button !== 0 || e.target.closest('button, a, iframe, .term-video')) {
            return;
        }
        // A drag down from the middle of a tall card is more likely someone trying to see the top of it.
        const topvisible = card().getBoundingClientRect().top >= 0;
        drag = {id: e.pointerId, x: e.clientX, y: e.clientY, down: topvisible && canChoose()};
        stack.setPointerCapture(e.pointerId);
        card().style.transition = 'none';
    });
    stack.addEventListener('pointermove', e => {
        if (!drag || e.pointerId !== drag.id) {
            return;
        }
        const {x, y} = distance(e);
        const sideways = Math.abs(x) > Math.abs(y);
        const down = !sideways && drag.down ? Math.max(0, y) : 0;
        card().style.transform = `translate(${sideways ? x : 0}px, ${down}px) rotate(${sideways ? x / 40 : 0}deg)`;
    });
    stack.addEventListener('pointerup', e => {
        if (!drag || e.pointerId !== drag.id) {
            return;
        }
        const {x, y} = distance(e);
        const down = drag.down;
        drag = null;
        if (Math.hypot(x, y) < TAP_DISTANCE) {
            putBack();
            turn(false);
        } else if (Math.abs(x) > Math.abs(y) && Math.abs(x) > SWIPE_DISTANCE) {
            move((x < 0) === !isRtl() ? 1 : -1);
        } else if (down && y > SWIPE_DISTANCE && y >= Math.abs(x)) {
            know();
        } else {
            putBack();
        }
    });
    stack.addEventListener('pointercancel', () => {
        drag = null;
        putBack();
    });
};

const registerKeys = () => {
    document.addEventListener('keydown', e => {
        // Leave the keys alone when they are meant for something else, such as a menu or a dialogue.
        if (e.ctrlKey || e.metaKey || e.altKey || e.shiftKey || e.defaultPrevented
                || (e.target !== document.body && !root.contains(e.target))) {
            return;
        }
        if (screen === 'quiz' && e.key >= '1' && e.key <= String(OPTION_COUNT)) {
            region('options').querySelectorAll('button')[Number(e.key) - 1]?.click();
            return;
        }
        if (screen !== 'cards') {
            return;
        }
        const keys = {
            ArrowRight: () => move(isRtl() ? -1 : 1),
            ArrowLeft: () => move(isRtl() ? 1 : -1),
        };
        if (canChoose()) {
            keys.ArrowDown = know;
        }
        if (keys[e.key]) {
            e.preventDefault();
            if (!e.repeat) {
                keys[e.key]();
            }
        }
    });
};

const registerButtons = () => {
    const actions = {
        next: () => move(1),
        back: () => move(-1),
        know,
        turn: () => turn(true),
        check: startQuiz,
        cards: () => {
            showScreen('cards');
            drawCard();
            action('next').focus();
        },
        answer: answerQuestion,
        retry: () => save(knownToSave, quiz ? showResult : goHome),
    };
    root.addEventListener('click', e => {
        const button = e.target.closest('[data-action]');
        if (button && !button.disabled && actions[button.dataset.action]) {
            actions[button.dataset.action](button);
        }
    });
};

/**
 * Set up the page.
 */
export const init = () => {
    root = document.querySelector('[data-region="wc-learn"]');
    if (!root) {
        return;
    }
    cards = [...root.querySelectorAll('.wc-learn-card')];
    segments = [...region('segments').children];
    hints = JSON.parse(root.dataset.hints);
    recall();
    registerButtons();
    registerSwipes();
    registerKeys();
    drawCard();
    // Coming back with the browser's Back button can show this page as it was before it was finished.
    window.addEventListener('pageshow', e => {
        if (e.persisted) {
            window.location.reload();
        }
    });
};
