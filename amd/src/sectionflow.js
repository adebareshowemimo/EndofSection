// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Section Flow celebration page enhancements.
 *
 * @module     mod_endofsection/sectionflow
 * @copyright  2026 Adebare Showemimo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {get_string as getString} from 'core/str';

const CONFETTI_COLORS = ['#22c55e', '#3b82f6', '#f59e0b', '#ec4899', '#a855f7', '#ef4444'];
const CONFETTI_PIECES = 60;
const CONTINUE_SELECTOR = '.eos-continue-btn';

const prefersReducedMotion = () =>
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const animateProgressBar = () => {
    const bar = document.querySelector('.eos-progress-bar[data-target-width]');
    if (!bar) {
        return;
    }
    const target = parseFloat(bar.getAttribute('data-target-width')) || 0;
    if (prefersReducedMotion()) {
        bar.style.width = `${target}%`;
        return;
    }
    // Defer one frame so the transition can run.
    requestAnimationFrame(() => {
        bar.style.width = `${target}%`;
    });
};

const burstConfetti = () => {
    if (prefersReducedMotion()) {
        return;
    }
    const layer = document.createElement('div');
    layer.className = 'eos-confetti';
    layer.setAttribute('aria-hidden', 'true');
    document.body.appendChild(layer);

    for (let i = 0; i < CONFETTI_PIECES; i++) {
        const piece = document.createElement('span');
        piece.className = 'eos-confetti__piece';
        piece.style.left = `${Math.random() * 100}%`;
        piece.style.background = CONFETTI_COLORS[Math.floor(Math.random() * CONFETTI_COLORS.length)];
        const duration = 2.5 + Math.random() * 2.5;
        piece.style.animationDuration = `${duration}s`;
        piece.style.animationDelay = `${Math.random() * 0.4}s`;
        piece.style.transform = `rotate(${Math.random() * 360}deg)`;
        layer.appendChild(piece);
    }

    // Clean up the layer after the longest animation completes.
    window.setTimeout(() => {
        if (layer.parentNode) {
            layer.parentNode.removeChild(layer);
        }
    }, 6000);
};

/**
 * Build the HTML body of the locked-continue alert: a short intro line
 * followed by a bullet list of the activity names that still need completion.
 *
 * @param {Array} incomplete  array of {id, name} objects
 * @returns {Promise<string>}
 */
const buildLockedMessage = async (incomplete) => {
    const intro = await getString('lockedmessage', 'mod_endofsection');
    const items = incomplete
        .map((cm) => `<li>${cm.name}</li>`)
        .join('');
    return `<p>${intro}</p><ul class="mb-0">${items}</ul>`;
};

/**
 * If the lock is on and there are still required activities pending, intercept
 * clicks on the Continue button and show a Moodle-styled alert that lists what
 * still needs doing.
 *
 * @param {Array} incomplete  array of {id, name} objects
 */
const attachLockedContinueHandler = (incomplete) => {
    const buttons = document.querySelectorAll(CONTINUE_SELECTOR);
    buttons.forEach((button) => {
        if (button.dataset.eosLockBound === '1') {
            return;
        }
        button.dataset.eosLockBound = '1';
        button.classList.add('eos-continue-btn--locked');
        button.setAttribute('aria-disabled', 'true');
        button.addEventListener('click', async (e) => {
            e.preventDefault();
            e.stopPropagation();
            const [title, body] = await Promise.all([
                getString('lockedtitle', 'mod_endofsection'),
                buildLockedMessage(incomplete),
            ]);
            Notification.alert(title, body);
        });
    });
};

export const init = (config = {}) => {
    animateProgressBar();
    if (config.showconfetti) {
        burstConfetti();
    }
    if (config.lockcontinue && Array.isArray(config.incompleterequired) && config.incompleterequired.length > 0) {
        attachLockedContinueHandler(config.incompleterequired);
    }
};
