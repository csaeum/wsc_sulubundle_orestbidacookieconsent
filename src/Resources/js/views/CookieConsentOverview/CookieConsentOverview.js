/*
 * This file is part of WSC Sulu Orestbida Cookie Consent Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import React from 'react';
import {translate} from 'sulu-admin-bundle/utils';

// Entry view of the module; replaced by the cookie list once cookie management exists (#11)
export default function CookieConsentOverview() {
    return (
        <div style={{padding: '40px'}}>
            <h1>{translate('wsc.cookie_consent')}</h1>
            <p>{translate('wsc.cookie_consent_overview_text')}</p>
        </div>
    );
}
