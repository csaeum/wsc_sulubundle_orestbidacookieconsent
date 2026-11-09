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

namespace WSC\SuluOrestbidaCookieConsentBundle\Cache;

use Symfony\Component\HttpFoundation\Response;

/**
 * Cache-Regeln für die Website-Endpunkte (Konfiguration und Theme-CSS).
 *
 * Browser und Proxy halten die Antwort MAX_AGE Sekunden. Zusätzlich darf der Symfony-HttpCache sie
 * PROXY_TTL Sekunden halten: Ohne den Header X-Reverse-Proxy-TTL setzt Sulus CustomTtlListener die
 * Lebensdauer im Proxy auf 0, jede Anfrage ginge dann bis in die Anwendung. Weil der Proxy die
 * Antwort so lange hält, trägt sie das Tag TAG, mit dem Änderungen im Admin sie gezielt entwerten
 * (siehe ConsentCacheInvalidator).
 */
final class ConsentCache
{
    /** Lebensdauer im Browser und in Shared Caches in Sekunden. */
    public const MAX_AGE = 60;

    /** Lebensdauer im Sulu-HttpCache in Sekunden, bis zur Entwertung per Tag. */
    public const PROXY_TTL = 3600;

    /** Cache-Tag aller Antworten des Bundles. */
    public const TAG = 'wsc-consent';

    private function __construct()
    {
    }

    public static function apply(Response $response): void
    {
        $response->setPublic();
        $response->setMaxAge(self::MAX_AGE);
        $response->setSharedMaxAge(self::MAX_AGE);
        $response->setEtag(\hash('xxh128', (string) $response->getContent()));
        // Header names are those of Sulu (SuluHttpCache::HEADER_REVERSE_PROXY_TTL) and FOSHttpCache
        $response->headers->set('X-Reverse-Proxy-TTL', (string) self::PROXY_TTL);
        $response->headers->set('X-Cache-Tags', self::TAG);
    }
}
