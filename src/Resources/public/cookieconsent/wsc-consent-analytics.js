/*
 * This file is part of WSC Sulu Orestbida Cookie Consent Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

/*
 * Loads the analytics services of the Sulu analytics administration after the consent of their
 * category. The templates of the bundle render JSON data blocks instead of scripts:
 *
 *   <script type="application/json" data-wsc-analytics="matomo" data-wsc-category="analytics">{...}</script>
 *
 * A data block is not executable, so a strict CSP without 'unsafe-inline' works. The values are
 * validated before they end up in a script URL. Every service is loaded once, without reloading the
 * page, as soon as its category is accepted (first decision, later change, returning visitor).
 */
(function () {
    'use strict';

    function addScript(src) {
        var script = document.createElement('script');
        script.async = true;
        script.src = src;
        document.head.appendChild(script);
    }

    function isId(value, pattern) {
        return typeof value === 'string' && pattern.test(value);
    }

    var LOADERS = {
        google_tag_manager: function (data) {
            if (!isId(data.id, /^GTM-[A-Z0-9]{1,20}$/)) {
                return;
            }

            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
            addScript('https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(data.id));
        },

        matomo: function (data) {
            var base;
            try {
                base = new URL(String(data.url || ''));
            } catch (error) {
                return;
            }
            if (!/^https?:$/.test(base.protocol) || !isId(String(data.siteId), /^\d{1,10}$/)) {
                return;
            }

            var url = base.href.replace(/\/+$/, '');
            var paq = window._paq = window._paq || [];
            paq.push(['trackPageView']);
            paq.push(['enableLinkTracking']);
            paq.push(['setTrackerUrl', url + '/matomo.php']);
            paq.push(['setSiteId', String(data.siteId)]);
            addScript(url + '/matomo.js');
        },

        // Universal Analytics (analytics.js), the "google" type of the Sulu analytics administration
        google: function (data) {
            if (!isId(data.id, /^[A-Za-z0-9-]{3,30}$/)) {
                return;
            }

            window.GoogleAnalyticsObject = 'ga';
            window.ga = window.ga || function () {
                (window.ga.q = window.ga.q || []).push(arguments);
            };
            window.ga.l = 1 * new Date();
            window.ga('create', data.id, 'auto');
            window.ga('set', 'anonymizeIp', true);
            window.ga('send', 'pageview');
            addScript('https://www.google-analytics.com/analytics.js');
        },
    };

    function update() {
        if (!window.CookieConsent) {
            return;
        }

        document.querySelectorAll('script[type="application/json"][data-wsc-analytics]').forEach(function (block) {
            var loader = LOADERS[block.getAttribute('data-wsc-analytics')];
            if (!loader || block.hasAttribute('data-wsc-loaded')
                || !window.CookieConsent.acceptedCategory(block.getAttribute('data-wsc-category'))) {
                return;
            }

            var data;
            try {
                data = JSON.parse(block.textContent || '');
            } catch (error) {
                return;
            }

            block.setAttribute('data-wsc-loaded', '1');
            if (data && typeof data === 'object') {
                loader(data);
            }
        });
    }

    // Called by wsc-cookie-consent.js after the first decision, every change and at startup
    window.wscConsentAnalytics = {update: update};
})();
