/*
 * This file is part of WSC Sulu Orestbida Cookie Consent Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

/*
 * Public consent interface (version 1, see docs/js-api.md).
 *
 * Other bundles and theme scripts read the consent state only through this object and the
 * "wsc:consent" event. The bundle knows none of them. The banner script reports the state through
 * publish(), everything else is read-only.
 */
(function () {
    'use strict';

    var CATEGORIES = ['necessary', 'comfort', 'analytics', 'marketing', 'socialmedia'];
    var EVENT = 'wsc:consent';

    var current = null;
    var listeners = [];

    function snapshot(state) {
        var categories = {};
        CATEGORIES.forEach(function (key) {
            categories[key] = state.categories[key] === true;
        });

        var services = {};
        Object.keys(state.services || {}).forEach(function (name) {
            services[name] = state.services[name] === true;
        });

        return {version: 1, reason: state.reason, categories: categories, services: services};
    }

    function sameState(a, b) {
        var names = Object.keys(a.services);

        return CATEGORIES.every(function (key) {
            return a.categories[key] === b.categories[key];
        }) && names.length === Object.keys(b.services).length && names.every(function (name) {
            return a.services[name] === b.services[name];
        });
    }

    function copy(state) {
        return {
            version: state.version,
            reason: state.reason,
            categories: Object.assign({}, state.categories),
            services: Object.assign({}, state.services),
        };
    }

    window.wscConsent = {
        version: 1,

        /**
         * @returns {{version: number, reason: string, categories: Object<string, boolean>, services: Object<string, boolean>}|null}
         *          null as long as there is no decision
         */
        get: function () {
            return current ? copy(current) : null;
        },

        /**
         * @param {string} category consent category key
         * @returns {boolean} true only for an accepted category
         */
        has: function (category) {
            return !!current && current.categories[category] === true;
        },

        /**
         * Calls the callback with the current state at once (if there is a decision) and on every later
         * decision or change. Safe to call before or after the banner has started.
         *
         * @param {function(Object): void} callback
         */
        subscribe: function (callback) {
            if (typeof callback !== 'function') {
                return;
            }

            listeners.push(callback);
            if (current) {
                callback(copy(current));
            }
        },

        /**
         * Internal: called by the banner script. reason is "first" (first decision of the visitor),
         * "change" (later change) or "init" (stored decision of a returning visitor, on page load).
         * Identical states are not published twice.
         *
         * @param {string[]} accepted accepted category keys
         * @param {string} reason
         * @param {Object<string, boolean>} [services] every service of the banner (technical name) and its consent
         */
        publish: function (accepted, reason, services) {
            var categories = {};
            (accepted || []).forEach(function (key) {
                categories[key] = true;
            });

            var next = snapshot({reason: reason, categories: categories, services: services});
            if (current && sameState(current, next)) {
                return;
            }

            current = next;
            listeners.slice().forEach(function (listener) {
                try {
                    listener(copy(current));
                } catch (error) {
                    console.error('WSC Cookie Consent: listener failed', error);
                }
            });
            document.dispatchEvent(new CustomEvent(EVENT, {detail: copy(current)}));
        },
    };
})();
