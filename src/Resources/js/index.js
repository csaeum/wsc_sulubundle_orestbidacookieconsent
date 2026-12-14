/*
 * This file is part of WSC Sulu Orestbida Cookie Consent Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

// Entry point of the admin UI. The cookie list and form use the generic Sulu views,
// the webspace tab "Cookie Consent" is a custom view.
import {viewRegistry} from 'sulu-admin-bundle/containers';
import {initializer} from 'sulu-admin-bundle/services';
import {adminConfig} from './adminConfig';
import ImportExportView from './views/ImportExportView/ImportExportView';
import WebspaceConsentForm from './views/WebspaceConsentForm/WebspaceConsentForm';

// Names match WebspaceConsentAdmin::FORM_VIEW and WSCSuluOrestbidaCookieConsentAdmin::IMPORT_EXPORT_VIEW,
// the config key WSCSuluOrestbidaCookieConsentAdmin::CONFIG_KEY
viewRegistry.add('wsc_sulu_orestbida_cookie_consent.webspace_consent', WebspaceConsentForm);
viewRegistry.add('wsc_sulu_orestbida_cookie_consent.import_export', ImportExportView);

initializer.addUpdateConfigHook('wsc_sulu_orestbida_cookie_consent', (config) => {
    adminConfig.webspaceConsentEndpoint = config.endpoints.webspaceConsent;
    adminConfig.configurationExportEndpoint = config.endpoints.configurationExport;
    adminConfig.configurationImportEndpoint = config.endpoints.configurationImport;
});
