<?php

declare(strict_types=1);

/*
 * This file is part of WSC Sulu Orestbida Cookie Consent Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace WSC\SuluOrestbidaCookieConsentBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Sulu-Bundle für DSGVO-konformen Cookie-Consent auf Basis von Orestbida CookieConsent v3.
 *
 * Consent-Kategorien kommen aus der Sulu-Kategorieverwaltung, Analytics-Einträge
 * der Sulu-Analytics-Verwaltung werden consent-aware ausgespielt.
 */
final class WSCSuluOrestbidaCookieConsentBundle extends Bundle
{
}
