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

use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;
use Sulu\Component\Webspace\Webspace;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\HttpFoundation\Request;
use WSC\SuluOrestbidaCookieConsentBundle\Controller\Website\ConsentThemeController;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\WebspaceConsentSettings;
use WSC\SuluOrestbidaCookieConsentBundle\Frontend\ThemeCssRenderer;
use WSC\SuluOrestbidaCookieConsentBundle\Service\WebspaceConsentSettingsResolver;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\OrmTestCase;

/**
 * Prüft, dass das Theme-CSS der Webspace-Einstellungen cachebar ausgeliefert wird.
 */
final class ConsentThemeControllerTest extends OrmTestCase
{
    public function testDeliversThemeOfTheWebspaceAsCacheableCss(): void
    {
        $this->entityManager->persist(new WebspaceConsentSettings('domain-xx', ['theme' => 'elegant_black']));
        $this->entityManager->flush();

        $response = $this->createController()->cssAction(new Request());

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('text/css; charset=utf-8', $response->headers->get('Content-Type'));
        self::assertStringContainsString('--cc-bg: #000;', (string) $response->getContent());
        self::assertTrue($response->headers->hasCacheControlDirective('public'));
        self::assertSame('60', $response->headers->getCacheControlDirective('s-maxage'));
        self::assertNotNull($response->getEtag());
    }

    public function testUnchangedThemeAnswersNotModified(): void
    {
        $request = new Request();
        $request->headers->set('If-None-Match', (string) $this->createController()->cssAction(new Request())->getEtag());

        self::assertSame(304, $this->createController()->cssAction($request)->getStatusCode());
    }

    private function createController(): ConsentThemeController
    {
        $webspace = new Webspace();
        $webspace->setKey('domain-xx');
        $requestAnalyzer = $this->createStub(RequestAnalyzerInterface::class);
        $requestAnalyzer->method('getWebspace')->willReturn($webspace);

        /** @var array<string, mixed> $config */
        $config = (new Processor())->processConfiguration(new Configuration(), []);

        return new ConsentThemeController(
            $requestAnalyzer,
            new WebspaceConsentSettingsResolver($this->entityManager, $config),
            new ThemeCssRenderer(),
        );
    }
}
