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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Cache;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use WSC\SuluOrestbidaCookieConsentBundle\Cache\ConsentCache;

/**
 * Prüft die Cache-Header der Website-Endpunkte.
 */
final class ConsentCacheTest extends TestCase
{
    public function testResponseIsPublicAndCarriesTagAndProxyTtl(): void
    {
        $response = new Response('body');

        ConsentCache::apply($response);

        self::assertTrue($response->headers->hasCacheControlDirective('public'));
        self::assertSame('60', $response->headers->getCacheControlDirective('max-age'));
        self::assertSame('60', $response->headers->getCacheControlDirective('s-maxage'));
        // Without this header the Sulu proxy keeps the response for 0 seconds
        self::assertSame('3600', $response->headers->get('X-Reverse-Proxy-TTL'));
        self::assertSame('wsc-consent', $response->headers->get('X-Cache-Tags'));
        self::assertNotNull($response->getEtag());
    }

    public function testProxyKeepsTheResponseLongerThanTheBrowser(): void
    {
        self::assertGreaterThan(ConsentCache::MAX_AGE, ConsentCache::PROXY_TTL);
    }
}
