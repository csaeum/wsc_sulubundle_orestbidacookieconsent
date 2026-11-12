/*
 * This file is part of WSC Sulu Orestbida Cookie Consent Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

/*
 * Optional adapter for the consent system of itech-world/sulu-tailwind-theme-bundle (window.iwConsent,
 * see docs/frontend.md). Included by wsc_cookie_consent() only with integrations.tailwind_theme enabled.
 *
 *   1. relays the consent of every banner service to the theme through window.iwConsentQueue, on every
 *      page view (a grant of the theme lasts for the page view only)
 *   2. early replay: the stored services of a returning visitor are granted from the consent cookie as
 *      soon as this script runs, the banner state confirms or corrects them afterwards
 *   3. a click on a theme placeholder or on the "Manage cookies" link of the theme opens the
 *      preferences, but only once the banner runs; otherwise the fallback of the theme applies
 *
 * Theme service keys map to technical cookie names through the data-wsc-iw-services attribute of the
 * root element (rendered on the server, no inline code). An unmapped key is the technical name itself.
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-wsc-cookie-consent]');
    if (!root) {
        return;
    }

    var mapping = loadMapping();
    // Theme key => last relayed value
    var relayed = {};
    var warned = false;

    function loadMapping() {
        try {
            var parsed = JSON.parse(root.getAttribute('data-wsc-iw-services') || '{}');
            if (parsed && typeof parsed === 'object') {
                return parsed;
            }
        } catch (error) {
            // A broken attribute is ignored, the theme keys are then the technical names
        }

        return {};
    }

    function technicalName(key) {
        return Object.prototype.hasOwnProperty.call(mapping, key) ? String(mapping[key]) : key;
    }

    function relay(key, allowed) {
        if (relayed[key] === allowed) {
            return;
        }

        relayed[key] = allowed;
        // Always the initialised form: the theme may install window.iwConsent before or after this script
        (window.iwConsentQueue = window.iwConsentQueue || []).push([allowed ? 'grant' : 'revoke', key]);
    }

    /**
     * @param {Object<string, boolean>} services technical name => consent
     * @param {boolean} grantOnly the early replay only grants, it never knows a full state
     */
    function apply(services, grantOnly) {
        var keys = Object.keys(services).concat(Object.keys(mapping));
        keys.forEach(function (key) {
            var name = technicalName(key);
            if (!Object.prototype.hasOwnProperty.call(services, name)) {
                return;
            }
            if (services[name] === true || !grantOnly) {
                relay(key, services[name] === true);
            }
        });

        // A key granted before but no longer part of the banner loses its grant
        if (!grantOnly) {
            Object.keys(relayed).forEach(function (key) {
                if (!Object.prototype.hasOwnProperty.call(services, technicalName(key))) {
                    relay(key, false);
                }
            });
        }
    }

    function revokeAll() {
        Object.keys(relayed).forEach(function (key) {
            relay(key, false);
        });
    }

    // Early replay for returning visitors, same cookie as the banner (format of CookieConsent 3.x)
    try {
        var match = document.cookie.match(/(?:^|;\s*)cc_cookie=([^;]+)/);
        var stored = match ? JSON.parse(decodeURIComponent(match[1])) : null;
        if (stored && stored.services && typeof stored.services === 'object') {
            var early = {};
            Object.keys(stored.services).forEach(function (category) {
                if (!Array.isArray(stored.categories) || stored.categories.indexOf(category) === -1) {
                    return;
                }
                (Array.isArray(stored.services[category]) ? stored.services[category] : []).forEach(function (name) {
                    early[String(name)] = true;
                });
            });
            apply(early, true);
        }
    } catch (error) {
        // A broken consent cookie is ignored, the banner flow takes over
    }

    if (window.wscConsent) {
        window.wscConsent.subscribe(function (state) {
            apply(state.services || {}, false);
        });
    }

    // Help for the setup: theme services the banner does not know stay blocked whatever the visitor accepts
    function warnAboutUnknownServices(bannerServices) {
        if (warned || !window.iwConsent || typeof window.iwConsent.services !== 'function') {
            return;
        }

        warned = true;
        window.iwConsent.services().forEach(function (key) {
            if (bannerServices.indexOf(technicalName(key)) === -1) {
                console.warn('WSC Cookie Consent: the theme waits on the service "' + key
                    + '", but no cookie with the technical name "' + technicalName(key)
                    + '" is assigned to this webspace. The content stays blocked.');
            }
        });
    }

    document.addEventListener('wsc:consent-ready', function (event) {
        // No valid decision (first visit or new revision): the early replay must not stay in force
        if (!window.wscConsent || window.wscConsent.get() === null) {
            revokeAll();
        }

        var bannerServices = event.detail && Array.isArray(event.detail.services) ? event.detail.services : [];
        if (window.iwConsent) {
            warnAboutUnknownServices(bannerServices);
        } else {
            window.addEventListener('load', function () {
                warnAboutUnknownServices(bannerServices);
            });
        }
    });

    // Placeholder click and "Manage cookies" link of the theme. Cancelled only when the banner runs,
    // otherwise (blocked script, failed configuration) the theme falls back to its own behaviour
    ['iw:consent-request', 'iw:consent-preferences'].forEach(function (name) {
        document.addEventListener(name, function (event) {
            if (!root.hasAttribute('data-wsc-cookie-consent-ready') || !window.CookieConsent) {
                return;
            }

            event.preventDefault();
            window.CookieConsent.showPreferences();
        });
    });
})();
