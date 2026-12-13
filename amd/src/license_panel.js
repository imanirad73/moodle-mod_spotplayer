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
 * Student licence panel: SpotPlayer app downloads and the SpotPlayer web player.
 *
 * Uses the scripts documented by SpotPlayer: /player/?f=js lists the apps in window.spotplayer_players,
 * /assets/js/app-api.js provides the SpotPlayer web player class.
 *
 * @module     mod_spotplayer/license_panel
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';
import Notification from 'core/notification';
// Handles the copy button of the licence key (data-action="copytoclipboard").
import 'core/copy_to_clipboard';

/** @type {Map<string, Promise>} Scripts already requested, by URL. */
const scripts = new Map();

/**
 * Load an external script once.
 *
 * @param {string} url Script URL.
 * @returns {Promise}
 */
const loadScript = (url) => {
    if (!scripts.has(url)) {
        scripts.set(url, new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = url;
            script.async = true;
            script.onload = resolve;
            script.onerror = () => {
                // Allow a later attempt to load it again, e.g. after a short network failure.
                scripts.delete(url);
                script.remove();
                reject(new Error('Cannot load ' + url));
            };
            document.head.appendChild(script);
        }));
    }
    return scripts.get(url);
};

/**
 * Resolve a path from the SpotPlayer list on the SpotPlayer domain.
 *
 * @param {*} path Path from the list.
 * @param {string} origin SpotPlayer origin.
 * @returns {string|null} Absolute URL on that origin, or null for anything else (other hosts, javascript: ...).
 */
const sameOriginUrl = (path, origin) => {
    if (!path) {
        return null;
    }
    try {
        const url = new URL(String(path), origin);
        return url.origin === origin ? url.href : null;
    } catch (error) {
        return null;
    }
};

/**
 * Show the SpotPlayer apps for download, using the list published by SpotPlayer.
 *
 * Values from the list are only used as text and as paths on the SpotPlayer domain.
 *
 * @param {HTMLElement} list The list element, with data-src.
 */
const showApps = async(list) => {
    const src = new URL(list.dataset.src);
    try {
        await loadScript(src.href);
    } catch (error) {
        list.hidden = true;
        return;
    }
    const players = Array.isArray(window.spotplayer_players) ? window.spotplayer_players : [];
    const comingSoon = await getString('app_comingsoon', 'mod_spotplayer');
    players.forEach((player) => {
        const item = document.createElement('li');
        item.className = 'mod_spotplayer-app';
        const fileUrl = player.disable ? null : sameOriginUrl(player.file, src.origin);
        const imageUrl = sameOriginUrl(player.image, src.origin);
        const link = document.createElement(fileUrl ? 'a' : 'span');
        if (fileUrl) {
            link.href = fileUrl;
            link.target = '_blank';
            link.rel = 'noopener';
        }
        if (imageUrl) {
            const image = document.createElement('img');
            image.src = imageUrl;
            image.alt = '';
            image.width = 48;
            image.height = 48;
            link.appendChild(image);
        }
        const name = document.createElement('span');
        name.className = 'd-block font-weight-bold fw-bold';
        name.textContent = String(player.name || '');
        link.appendChild(name);
        const version = document.createElement('small');
        version.className = 'd-block text-muted';
        version.textContent = player.file ? String(player.version || '') : comingSoon;
        link.appendChild(version);
        item.appendChild(link);
        list.appendChild(item);
    });
};

/**
 * Open the SpotPlayer web player when the student asks for it.
 *
 * Opening activates the licence in this browser, which uses one of the licence's devices.
 *
 * @param {HTMLElement} section The web player section, with data-script, data-cookieurl, data-key, data-course.
 */
const setupWebPlayer = (section) => {
    const button = section.querySelector('[data-action="openplayer"]');
    const container = section.querySelector('[data-region="player"]');
    const errorBox = section.querySelector('[data-region="playererror"]');
    let player = null;

    button.addEventListener('click', async() => {
        button.disabled = true;
        errorBox.hidden = true;
        try {
            await loadScript(section.dataset.script);
            if (!player) {
                player = new window.SpotPlayer(container, section.dataset.cookieurl);
            }
            // Space above the player only while it is shown.
            container.classList.add('mt-3');
            await player.Open(section.dataset.key, section.dataset.course);
            button.hidden = true;
        } catch (error) {
            container.classList.remove('mt-3');
            // Errors raised by the player carry SpotPlayer's message, e.g. when all devices are in use.
            const lines = [await getString('webplayer_error', 'mod_spotplayer')];
            if (error && error.message) {
                lines.push(await getString('webplayer_error_detail', 'mod_spotplayer', String(error.message)));
            }
            errorBox.textContent = lines.join(' ');
            errorBox.hidden = false;
            button.disabled = false;
        }
    });
};

/**
 * Initialise the licence panels on the page.
 */
export const init = () => {
    document.querySelectorAll('[data-region="mod_spotplayer-panel"]').forEach((panel) => {
        const apps = panel.querySelector('[data-region="apps"]');
        if (apps) {
            showApps(apps).catch(Notification.exception);
        }
        const webplayer = panel.querySelector('[data-region="webplayer"]');
        if (webplayer) {
            setupWebPlayer(webplayer);
        }
    });
};
