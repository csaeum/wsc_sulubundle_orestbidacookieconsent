/*
 * This file is part of WSC Sulu Orestbida Cookie Consent Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

/*
 * Google Consent Mode v2, early head position.
 *
 * Included synchronously as the first element of the <head> by wsc_consent_head(), so it runs before
 * every container or gtag script, whichever analytics entry loads it:
 *   1. gtag stub and "consent default": everything denied except security_storage
 *   2. window.wscApplyGoogleConsent(): maps accepted consent categories to the consent signals; the
 *      mapping comes from the bundle configuration through the data-mapping attribute of this script
 *      tag (rendered on the server, no inline code), the built-in default is the fallback
 *   3. early replay: the stored decision of a returning visitor is read synchronously from the consent
 *      cookie and sent as "update" before the first event. First-time visitors get their update from
 *      the banner callback in wsc-cookie-consent.js.
 *
 * Identical states are never sent twice (wscLastConsentState), so the early replay and the later
 * banner callback do not repeat each other.
 */
(function () {
    'use strict';

    // Must be read while the script runs, document.currentScript is empty afterwards
    var scriptTag = document.currentScript;

    window.dataLayer = window.dataLayer || [];
    if (typeof window.gtag !== 'function') {
        window.gtag = function () {
            window.dataLayer.push(arguments);
        };
    }

    window.gtag('consent', 'default', {
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
        analytics_storage: 'denied',
        functionality_storage: 'denied',
        personalization_storage: 'denied',
        security_storage: 'granted',
    });

    // All known signals, the fixed order keeps the de-duplication key stable
    var ALL_SIGNALS = [
        'ad_storage',
        'ad_user_data',
        'ad_personalization',
        'analytics_storage',
        'functionality_storage',
        'personalization_storage',
        'security_storage',
    ];

    // Must match Configuration::DEFAULT_CONSENT_MODE_MAPPING
    var DEFAULT_MAPPING = {
        necessary: ['security_storage'],
        comfort: ['functionality_storage', 'personalization_storage'],
        analytics: ['analytics_storage'],
        marketing: ['ad_storage', 'ad_user_data', 'ad_personalization'],
        socialmedia: ['personalization_storage'],
    };

    function loadMapping() {
        try {
            var raw = scriptTag && scriptTag.getAttribute('data-mapping');
            var parsed = raw ? JSON.parse(raw) : null;
            if (parsed && typeof parsed === 'object') {
                return parsed;
            }
        } catch (error) {
            // A broken attribute is ignored, the default applies
        }

        return DEFAULT_MAPPING;
    }

    var mapping = loadMapping();

    /**
     * @param {string[]} categories accepted consent category keys
     */
    window.wscApplyGoogleConsent = function (categories) {
        var state = {};
        ALL_SIGNALS.forEach(function (signal) {
            state[signal] = 'denied';
        });
        // Security storage is always allowed
        state.security_storage = 'granted';

        (categories || []).forEach(function (category) {
            (Array.isArray(mapping[category]) ? mapping[category] : []).forEach(function (signal) {
                if (ALL_SIGNALS.indexOf(signal) !== -1) {
                    state[signal] = 'granted';
                }
            });
        });

        var key = JSON.stringify(state);
        if (window.wscLastConsentState === key) {
            return;
        }

        window.wscLastConsentState = key;
        window.gtag('consent', 'update', state);
    };

    // Early replay for returning visitors
    try {
        var match = document.cookie.match(/(?:^|;\s*)cc_cookie=([^;]+)/);
        var stored = match ? JSON.parse(decodeURIComponent(match[1])) : null;
        if (stored && Array.isArray(stored.categories)) {
            window.wscApplyGoogleConsent(stored.categories);
        }
    } catch (error) {
        // A broken consent cookie is ignored, the banner flow takes over
    }
})();
