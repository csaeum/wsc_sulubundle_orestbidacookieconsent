/*
 * This file is part of WSC Sulu Orestbida Cookie Consent Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import {viewRegistry} from 'sulu-admin-bundle/containers';
import CookieConsentOverview from './views/CookieConsentOverview/CookieConsentOverview';

// View names must match the constants in WSCSuluOrestbidaCookieConsentAdmin
viewRegistry.add('wsc.cookie_consent_overview', CookieConsentOverview);
