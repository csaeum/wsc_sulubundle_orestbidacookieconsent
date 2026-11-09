/*
 * This file is part of WSC Sulu Orestbida Cookie Consent Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

/*
 * Starts Orestbida CookieConsent v3 with the configuration of the website endpoint.
 *
 * Loaded as a static file (no inline JavaScript). The endpoint URL comes from the
 * data-config-url attribute of the root element rendered by wsc_cookie_consent().
 * Every value from the endpoint is escaped before it ends up in HTML, and no style
 * attributes are generated, so a strict CSP without 'unsafe-inline' works.
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-wsc-cookie-consent]');
    var configUrl = root ? root.getAttribute('data-config-url') : '';

    if (!configUrl) {
        console.error('WSC Cookie Consent: data-config-url is missing');
        return;
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // Only http(s) and relative URLs end up in href attributes
    function safeUrl(value) {
        var url = String(value || '').trim();

        return /^(https?:\/\/|\/)/i.test(url) ? escapeHtml(url) : '';
    }

    function init() {
        if (typeof window.CookieConsent === 'undefined') {
            console.error('WSC Cookie Consent: library not loaded');
            return;
        }

        fetch(configUrl, {headers: {Accept: 'application/json'}, credentials: 'same-origin'})
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                return response.json();
            })
            .then(function (data) {
                if (data.enabled) {
                    run(data);
                }
            })
            .catch(function (error) {
                console.error('WSC Cookie Consent: configuration could not be loaded', error);
            });
    }

    function run(data) {
        var config = data.config || {};
        var t = data.translations || {};
        var lang = data.locale || 'en';
        var cookies = data.cookies || [];

        var categories = {};
        var sections = [{
            title: t['preferencesModal.sectionWelcome.title'],
            description: t['preferencesModal.sectionWelcome.description'],
        }];

        (data.categories || []).forEach(function (category) {
            var services = {};
            cookies.forEach(function (cookie) {
                if (cookie.category !== category.key) {
                    return;
                }

                var service = {label: serviceLabel(cookie, t)};
                if (!category.readOnly && cookie.items && cookie.items.length) {
                    // autoClearCookies removes these after a revoked consent
                    service.cookies = cookie.items.map(function (item) {
                        return {name: item.name};
                    });
                }
                services[cookie.technicalName] = service;
            });

            categories[category.key] = {
                enabled: !!category.readOnly,
                readOnly: !!category.readOnly,
                services: services,
            };

            sections.push({
                // An empty title breaks the preferences modal of the library
                title: escapeHtml(category.title || category.key),
                description: category.description ? escapeHtml(category.description) : '',
                linkedCategory: category.key,
            });
        });

        sections.push({
            title: t['preferencesModal.sectionMore.title'],
            description: t['preferencesModal.sectionMore.description'],
        });

        var translations = {};
        translations[lang] = {
            consentModal: {
                title: t['consentModal.title'],
                description: t['consentModal.description'],
                acceptAllBtn: t['consentModal.acceptAll'],
                acceptNecessaryBtn: t['consentModal.acceptNecessary'],
                showPreferencesBtn: t['consentModal.showPreferences'],
                footer: legalFooter(data.legalUrls || {}, t),
            },
            preferencesModal: {
                title: t['preferencesModal.title'],
                acceptAllBtn: t['preferencesModal.acceptAll'],
                acceptNecessaryBtn: t['preferencesModal.acceptNecessary'],
                savePreferencesBtn: t['preferencesModal.savePreferences'],
                closeIconLabel: t['preferencesModal.close'],
                sections: sections,
            },
        };

        if (config.settingsButtonEnabled) {
            // Must exist before run(): the library binds [data-cc] elements only at startup
            addSettingsButton(config.settingsButtonPosition, config.settingsButtonIcon, t['preferencesButton.ariaLabel']);
        }

        var buttons = {flipButtons: !!config.flipButtons, equalWeightButtons: config.equalWeightButtons !== false};

        window.CookieConsent.run({
            mode: 'opt-in',
            autoShow: true,
            revision: config.revision || 0,
            manageScriptTags: config.manageScriptTags !== false,
            autoClearCookies: config.autoClearCookies !== false,
            hideFromBots: config.hideFromBots !== false,
            disablePageInteraction: !!config.disablePageInteraction,
            cookie: {name: 'cc_cookie', sameSite: 'Lax', secure: window.location.protocol === 'https:'},
            guiOptions: {
                consentModal: Object.assign({
                    layout: config.layout || 'box',
                    position: POSITIONS[config.position] || POSITIONS.bottom_center,
                }, buttons),
                preferencesModal: Object.assign({layout: 'box'}, buttons),
            },
            categories: categories,
            language: {default: lang, translations: translations},
        });
    }

    // Settings values to library positions; "top" and "middle" need the explicit
    // "center", the library falls back to "right" otherwise
    var POSITIONS = {
        bottom_center: 'bottom center',
        bottom_left: 'bottom left',
        bottom_right: 'bottom right',
        top: 'top center',
        middle: 'middle center',
    };

    // Icons of the floating settings button, keys from settings_button.icon
    var BUTTON_ICONS = {cookie: '\uD83C\uDF6A', gear: '\u2699\uFE0E', shield: '\uD83D\uDEE1\uFE0E'};

    function addSettingsButton(position, icon, ariaLabel) {
        if (document.querySelector('.wsc-cc-settings-button')) {
            return;
        }

        var button = document.createElement('button');
        button.type = 'button';
        // The position only ends up in a class name, never in markup
        button.className = 'wsc-cc-settings-button wsc-cc-settings-button--'
            + String(position || 'bottom_left').replace(/[^a-z_]/g, '').replace('_', '-');
        button.setAttribute('data-cc', 'show-preferencesModal');
        if (ariaLabel) {
            button.setAttribute('aria-label', ariaLabel);
        }
        button.textContent = BUTTON_ICONS[icon] || BUTTON_ICONS.cookie;
        document.body.appendChild(button);
    }

    function legalFooter(urls, t) {
        var links = [];
        [['privacy', 'footer.privacy'], ['imprint', 'footer.imprint']].forEach(function (link) {
            var href = safeUrl(urls[link[0]]);
            if (href) {
                links.push('<a href="' + href + '">' + escapeHtml(t[link[1]] || '') + '</a>');
            }
        });

        return links.join('');
    }

    // Known keys (consent, eu, ...) are translated, free text from the admin is shown as is
    function label(t, prefix, value) {
        return escapeHtml(t[prefix + value] || value);
    }

    function serviceLabel(cookie, t) {
        var details = [];
        var add = function (key, value) {
            details.push('<li><strong>' + escapeHtml(t[key] || '') + ':</strong> ' + value + '</li>');
        };

        if (cookie.provider) add('service.provider', escapeHtml(cookie.provider));
        if (cookie.collectedData) add('service.dataCollected', escapeHtml(cookie.collectedData));
        if (cookie.purpose) add('service.dataPurpose', escapeHtml(cookie.purpose));
        if (cookie.legalBasis) add('service.legalBasis', label(t, 'legalBasis.', cookie.legalBasis));
        if (cookie.processingLocation) add('service.processingLocation', label(t, 'location.', cookie.processingLocation));
        if (safeUrl(cookie.privacyPolicyUrl)) {
            add('service.privacyPolicy', '<a href="' + safeUrl(cookie.privacyPolicyUrl) + '" target="_blank" rel="noopener noreferrer">'
                + escapeHtml(t['service.moreInfo'] || '') + '</a>');
        }

        var html = '<span class="wsc-cc-service__title">' + escapeHtml(cookie.title || cookie.technicalName) + '</span>';
        var body = '';
        if (cookie.description) {
            body += '<p class="wsc-cc-service__description">' + escapeHtml(cookie.description) + '</p>';
        }
        if (details.length) {
            body += '<ul class="wsc-cc-service__details">' + details.join('') + '</ul>';
        }
        if (cookie.items && cookie.items.length) {
            body += '<div class="wsc-cc-service__cookies"><strong>' + escapeHtml(t['service.cookieTable'] || '') + ':</strong>'
                + '<table class="wsc-cc-table"><thead><tr>'
                + '<th>' + escapeHtml(t['service.tableName'] || '') + '</th>'
                + '<th>' + escapeHtml(t['service.tableLifetime'] || '') + '</th>'
                + '<th>' + escapeHtml(t['service.tableDescription'] || '') + '</th>'
                + '</tr></thead><tbody>'
                + cookie.items.map(function (item) {
                    return '<tr><td><code>' + escapeHtml(item.name || '-') + '</code></td>'
                        + '<td>' + escapeHtml(item.duration || '-') + '</td>'
                        + '<td>' + escapeHtml(item.description || '-') + '</td></tr>';
                }).join('')
                + '</tbody></table></div>';
        }

        return body ? html + '<div class="wsc-cc-service">' + body + '</div>' : html;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
