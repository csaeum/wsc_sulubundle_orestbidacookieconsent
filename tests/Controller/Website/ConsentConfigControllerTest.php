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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Controller\Website;

use Sulu\Component\Localization\Localization;
use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;
use Sulu\Component\Webspace\Webspace;
use Symfony\Component\HttpFoundation\Request;
use WSC\SuluOrestbidaCookieConsentBundle\Controller\Website\ConsentConfigController;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\ConsentConfigTrait;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\OrmTestCase;

/**
 * Prüft Antwort und Cache-Header des Website-Endpunkts.
 */
final class ConsentConfigControllerTest extends OrmTestCase
{
    use ConsentConfigTrait;

    public function testResponseFollowsWebspaceAndLocaleOfTheRequest(): void
    {
        $this->seedBannerCookies();

        $response = $this->createController('en')->configAction(new Request());

        self::assertSame(200, $response->getStatusCode());
        $data = \json_decode((string) $response->getContent(), true);
        self::assertIsArray($data);
        self::assertSame('en', $data['locale']);
        self::assertSame('Analytics tool', $data['cookies'][1]['title']);
    }

    public function testResponseIsPubliclyCacheable(): void
    {
        $response = $this->createController('de')->configAction(new Request());

        self::assertTrue($response->headers->hasCacheControlDirective('public'));
        self::assertSame((string) ConsentConfigController::MAX_AGE, $response->headers->getCacheControlDirective('max-age'));
        self::assertSame((string) ConsentConfigController::MAX_AGE, $response->headers->getCacheControlDirective('s-maxage'));
        self::assertSame([], $response->getVary());
        self::assertNotNull($response->getEtag());
        self::assertSame('3600', $response->headers->get('X-Reverse-Proxy-TTL'));
        self::assertSame('wsc-consent', $response->headers->get('X-Cache-Tags'));
    }

    public function testUnchangedConfigurationAnswersNotModified(): void
    {
        $etag = (string) $this->createController('de')->configAction(new Request())->getEtag();

        $request = new Request();
        $request->headers->set('If-None-Match', $etag);
        $response = $this->createController('de')->configAction($request);

        self::assertSame(304, $response->getStatusCode());
        self::assertSame('', $response->getContent());
    }

    public function testRequestOutsideAWebspaceIsDisabled(): void
    {
        $requestAnalyzer = $this->createStub(RequestAnalyzerInterface::class);
        $controller = new ConsentConfigController($requestAnalyzer, $this->createBuilder());

        self::assertSame('{"enabled":false}', $controller->configAction(new Request())->getContent());
    }

    private function createController(string $locale): ConsentConfigController
    {
        $webspace = new Webspace();
        $webspace->setKey('domain-xx');
        $default = new Localization('de');
        $default->setDefault(true);
        $webspace->addLocalization($default);
        $webspace->addLocalization(new Localization('en'));

        $requestAnalyzer = $this->createStub(RequestAnalyzerInterface::class);
        $requestAnalyzer->method('getWebspace')->willReturn($webspace);
        $requestAnalyzer->method('getCurrentLocalization')->willReturn(new Localization($locale));

        return new ConsentConfigController($requestAnalyzer, $this->createBuilder());
    }
}
