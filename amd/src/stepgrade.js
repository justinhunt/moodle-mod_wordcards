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
 * Saves the score of a practice step, and holds back the buttons at the end of the step until it is saved.
 *
 * The steps menu shows the next step only when the score is there, so leaving earlier would show the menu as it was.
 *
 * @module     mod_wordcards/stepgrade
 * @copyright  2026 Poodll
 * @license    https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

const SELECTORS = {
    buttons: '#wordcards-try-again, #wordcards-close-results',
    container: '#try-again-or-next',
    error: '[data-region="stepgrade-error"]',
    result: '.wc-result',
    saveagain: '[data-action="stepgrade-save"]',
};

let args = null;
let state = 'idle';
let isLastStep = false;

/**
 * Show how the saving stands. It does nothing if there is no score to save.
 */
const update = () => {
    if (state === 'idle') {
        return;
    }
    document.querySelectorAll(SELECTORS.buttons).forEach(button => {
        button.disabled = state !== 'saved';
    });
    document.querySelector(SELECTORS.container)?.classList.toggle('wc-laststep', isLastStep);
    const error = document.querySelector(SELECTORS.error);
    if (error) {
        error.hidden = state !== 'failed';
    }
};

/**
 * Call this when the results are on the page. It brings the score and the buttons into view, as the student may have
 * scrolled down during the activity, and shows how the saving stands.
 */
export const refresh = () => {
    update();
    document.querySelector(SELECTORS.result)?.scrollIntoView({block: 'nearest'});
};

const send = async() => {
    state = 'saving';
    update();
    try {
        // The answer is false if the step is not open any more, as after finishing in another window. The menu shows that.
        await Ajax.call([{methodname: 'mod_wordcards_report_step_grade', args}])[0];
        state = 'saved';
    } catch (e) {
        state = 'failed';
    }
    update();
};

/**
 * Save the score of a step.
 *
 * @param {number} modid the activity
 * @param {string} step the step that was done
 * @param {number} correct how many answers were right
 */
export const save = (modid, step, correct) => {
    args = {modid, step, correct};
    send();
};

/**
 * Set up the page of a step.
 *
 * @param {boolean} laststep whether finishing this step finishes them all, so that it cannot be done again
 */
export const init = laststep => {
    isLastStep = laststep;
    document.addEventListener('click', e => {
        if (e.target.closest(SELECTORS.saveagain) && state === 'failed') {
            send();
        }
    });
};
