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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Twig;

use PHPUnit\Framework\TestCase;
use Sulu\Component\Localization\Localization;
use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;
use Sulu\Component\Webspace\PortalInformation;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Asset\PathPackage;
use Symfony\Component\Asset\VersionStrategy\EmptyVersionStrategy;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use WSC\SuluOrestbidaCookieConsentBundle\Frontend\AssetUrlGenerator;
use WSC\SuluOrestbidaCookieConsentBundle\Twig\CookieConsentExtension;

/**
 * Prüft die Ausgabe von wsc_cookie_consent().
 */
final class CookieConsentExtensionTest extends TestCase
{
    public function testRendersAssetsAndConfigUrlOfTheCurrentPortal(): void
    {
        $html = $this->createExtension('de/')->renderCookieConsent();

        self::assertStringContainsString('data-config-url="/de/wsc/consent-config.json"', $html);
        self::assertStringContainsString('<link rel="stylesheet" href="/de/wsc/consent-theme.css">', $html);
        // The theme comes after the library stylesheet
        self::assertGreaterThan(\strpos($html, 'cookieconsent.css'), \strpos($html, 'consent-theme.css'));
        self::assertStringContainsString('href="/bundles/wscsuluorestbidacookieconsent/cookieconsent/cookieconsent.css"', $html);
        self::assertStringContainsString('href="/bundles/wscsuluorestbidacookieconsent/cookieconsent/wsc-cookie-consent.css"', $html);
        self::assertStringContainsString('<script defer src="/bundles/wscsuluorestbidacookieconsent/cookieconsent/cookieconsent.umd.js"></script>', $html);
        self::assertStringContainsString('<script defer src="/bundles/wscsuluorestbidacookieconsent/cookieconsent/wsc-cookie-consent.js"></script>', $html);
        // The public interface exists before the banner script publishes to it
        self::assertLessThan(\strpos($html, 'wsc-cookie-consent.js'), \strpos($html, 'wsc-consent-api.js'));
        // The analytics loader exists before the banner script calls it
        self::assertLessThan(\strpos($html, 'wsc-cookie-consent.js'), \strpos($html, 'wsc-consent-analytics.js'));
    }

    public function testDefaultLanguageHasNoPrefix(): void
    {
        self::assertStringContainsString(
            'data-config-url="/wsc/consent-config.json"',
            $this->createExtension('')->renderCookieConsent(),
        );
    }

    public function testFunctionIsRegistered(): void
    {
        $functions = $this->createExtension('')->getFunctions();

        self::assertSame('wsc_cookie_consent', $functions[0]->getName());
        self::assertSame(['html'], $functions[0]->getSafe(new \Twig\Node\Node()));
    }

    public function testConsentLinkUsesTheTranslatedDefaultLabel(): void
    {
        self::assertSame(
            '<a href="#" class="wsc-consent-preferences-link" data-cc="show-preferencesModal">de:wsc.consent.preferencesButton.label</a>',
            $this->createExtension('')->renderConsentLink(),
        );
    }

    public function testConsentLinkEscapesLabelAndClass(): void
    {
        self::assertSame(
            '<a href="#" class="footer&quot; onclick=&quot;x" data-cc="show-preferencesModal">&lt;b&gt;Cookies&lt;/b&gt;</a>',
            $this->createExtension('')->renderConsentLink('<b>Cookies</b>', 'footer" onclick="x'),
        );
    }

    public function testScriptHelperRendersAnInertScriptForExternalSources(): void
    {
        self::assertSame(
            '<script type="text/plain" data-category="analytics" data-service="matomo" src="https://domain.xx/a.js?x=1&amp;y=&quot;2&quot;"></script>',
            $this->createExtension('')->renderConsentScript('analytics', 'https://domain.xx/a.js?x=1&y="2"', null, 'matomo'),
        );
    }

    public function testScriptHelperEscapesAttributesButKeepsInlineContent(): void
    {
        self::assertSame(
            '<script type="text/plain" data-category="a&quot; onload=&quot;x">window.x = 1;</script>',
            $this->createExtension('')->renderConsentScript('a" onload="x', null, 'window.x = 1;'),
        );
    }

    public function testIframeHelperRendersAPlaceholderWithoutAnIframe(): void
    {
        $html = $this->createExtension('')->renderConsentIframe('https://domain.xx/embed?a=1&b=2', 'marketing', 'Video "A"', 400);

        self::assertStringContainsString('data-wsc-iframe-src="https://domain.xx/embed?a=1&amp;b=2"', $html);
        self::assertStringContainsString('data-wsc-iframe-category="marketing"', $html);
        self::assertStringContainsString('data-wsc-iframe-height="400"', $html);
        self::assertStringContainsString('data-wsc-iframe-title="Video &quot;A&quot;"', $html);
        self::assertStringContainsString('de:wsc.consent.iframePlaceholder.title', $html);
        self::assertStringContainsString('de:wsc.consent.iframePlaceholder.button', $html);
        self::assertStringNotContainsString('<iframe', $html);
        self::assertStringNotContainsString('style=', $html);
    }

    public function testIframeHelperFallsBackToTheUrlAsTitle(): void
    {
        self::assertStringContainsString(
            'data-wsc-iframe-title="https://domain.xx/embed"',
            $this->createExtension('')->renderConsentIframe('https://domain.xx/embed', 'marketing'),
        );
    }

    public function testAssetUrlsCarryTheContentHash(): void
    {
        $html = $this->createExtension('', ['wsc-cookie-consent.js' => 'abc1234567', 'cookieconsent.css' => 'def7654321'])->renderCookieConsent();

        self::assertStringContainsString('/cookieconsent/wsc-cookie-consent.js?v=abc1234567"', $html);
        self::assertStringContainsString('/cookieconsent/cookieconsent.css?v=def7654321"', $html);
        // Files without a known hash keep their plain URL
        self::assertStringContainsString('/cookieconsent/wsc-consent-api.js"', $html);
    }

    public function testTailwindThemeAdapterIsOffByDefault(): void
    {
        $html = $this->createExtension('', [], ['integrations' => ['tailwind_theme' => ['enabled' => false, 'services' => []]]])
            ->renderCookieConsent();

        self::assertStringNotContainsString('wsc-consent-iw-adapter.js', $html);
        self::assertStringNotContainsString('data-wsc-iw-services', $html);
    }

    public function testTailwindThemeAdapterComesWithTheServiceMapping(): void
    {
        $html = $this->createExtension('', [], ['integrations' => ['tailwind_theme' => ['enabled' => true, 'services' => []]]])
            ->renderCookieConsent();

        self::assertStringContainsString(
            'data-wsc-iw-services="{&quot;youtube&quot;:&quot;youtube-video&quot;,&quot;vimeo&quot;:&quot;vimeo-video&quot;}"',
            $html,
        );
        self::assertStringContainsString('<script defer src="/bundles/wscsuluorestbidacookieconsent/cookieconsent/wsc-consent-iw-adapter.js"></script>', $html);
        // The adapter listens before the banner script reports that it is ready
        self::assertLessThan(\strpos($html, 'wsc-cookie-consent.js'), \strpos($html, 'wsc-consent-iw-adapter.js'));
        self::assertGreaterThan(\strpos($html, 'wsc-consent-api.js'), \strpos($html, 'wsc-consent-iw-adapter.js'));
    }

    public function testOwnTailwindThemeServicesExtendAndOverrideTheDefaults(): void
    {
        $extension = $this->createExtension('', [], ['integrations' => ['tailwind_theme' => [
            'enabled' => true,
            'services' => ['youtube' => 'youtube-nocookie', 'maps' => 'mapbox'],
        ]]]);

        self::assertSame(
            ['youtube' => 'youtube-nocookie', 'vimeo' => 'vimeo-video', 'maps' => 'mapbox'],
            $extension->getTailwindThemeServices(),
        );
    }

    public function testTailwindThemeServicesAreNullWithoutIntegration(): void
    {
        self::assertNull($this->createExtension('')->getTailwindThemeServices());
    }

    /**
     * @param array<string, string> $assetVersions
     * @param array<string, mixed>  $config
     */
    private function createExtension(string $prefix, array $assetVersions = [], array $config = []): CookieConsentExtension
    {
        $loader = new FilesystemLoader();
        $loader->addPath(\dirname(__DIR__, 2) . '/src/Resources/views', 'WSCSuluOrestbidaCookieConsent');

        $routes = new RouteCollection();
        $routes->add(CookieConsentExtension::CONFIG_ROUTE, new Route('/{prefix}wsc/consent-config.json'));
        $routes->add(CookieConsentExtension::THEME_ROUTE, new Route('/{prefix}wsc/consent-theme.css'));
        $router = $this->createStub(RouterInterface::class);
        $router->method('getRouteCollection')->willReturn($routes);
        $router->method('generate')->willReturnCallback(
            static fn (string $name, array $parameters = []): string => '/' . ($parameters['prefix'] ?? '')
                . (CookieConsentExtension::THEME_ROUTE === $name ? 'wsc/consent-theme.css' : 'wsc/consent-config.json'),
        );

        $portalInformation = $this->createStub(PortalInformation::class);
        $portalInformation->method('getPrefix')->willReturn($prefix);
        $requestAnalyzer = $this->createStub(RequestAnalyzerInterface::class);
        $requestAnalyzer->method('getPortalInformation')->willReturn($portalInformation);
        $requestAnalyzer->method('getCurrentLocalization')->willReturn(new Localization('de'));

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(
            static fn (string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string => $locale . ':' . $id,
        );

        return new CookieConsentExtension(
            new Environment($loader, ['strict_variables' => true]),
            $router,
            $requestAnalyzer,
            new AssetUrlGenerator(new Packages(new PathPackage('/', new EmptyVersionStrategy())), $assetVersions),
            $translator,
            $config,
        );
    }
}
