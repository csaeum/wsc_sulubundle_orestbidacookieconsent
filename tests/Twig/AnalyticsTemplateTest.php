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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;
use WSC\SuluOrestbidaCookieConsentBundle\Twig\AnalyticsExtension;

/**
 * Rendert die consent-aware Overrides der Sulu-Analytics-Templates gegen das echte Views-Verzeichnis
 * und prüft, dass nichts ohne Zustimmung ausführbar ist.
 */
final class AnalyticsTemplateTest extends TestCase
{
    private Environment $twig;

    protected function setUp(): void
    {
        $loader = new FilesystemLoader();
        $loader->addPath(__DIR__ . '/../../src/Resources/views/SuluWebsiteBundle', 'SuluWebsite');

        /** @var array<string, mixed> $config */
        $config = (new Processor())->processConfiguration(new Configuration(), [[]]);

        $this->twig = new Environment($loader);
        $this->twig->addExtension(new AnalyticsExtension($config));
    }

    public function testGoogleTagManagerRendersOnlyADataBlock(): void
    {
        $html = $this->render('google_tag_manager/head-open', ['type' => 'google_tag_manager', 'content' => 'GTM-ABC123']);

        self::assertStringContainsString('data-wsc-analytics="google_tag_manager" data-wsc-category="marketing">{"id":"GTM-ABC123"}', $html);
        self::assertStringNotContainsString('googletagmanager.com', $html);
        $this->assertNoExecutableScript($html);
    }

    public function testMatomoRendersOnlyADataBlock(): void
    {
        $html = $this->render('matomo/head-close', ['type' => 'matomo', 'content' => ['url' => 'https://domain.xx/matomo/', 'siteId' => '7']]);

        self::assertStringContainsString('data-wsc-analytics="matomo" data-wsc-category="analytics"', $html);
        self::assertStringContainsString('"siteId":"7"', $html);
        self::assertStringNotContainsString('matomo.js', $html);
        $this->assertNoExecutableScript($html);
    }

    public function testGoogleRendersOnlyADataBlock(): void
    {
        $html = $this->render('google/head-close', ['type' => 'google', 'content' => 'UA-123-1']);

        self::assertStringContainsString('data-wsc-analytics="google" data-wsc-category="analytics">{"id":"UA-123-1"}', $html);
        self::assertStringNotContainsString('analytics.js', $html);
        $this->assertNoExecutableScript($html);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function noscriptTemplates(): iterable
    {
        yield 'google tag manager' => ['google_tag_manager/body-open'];
        yield 'matomo' => ['matomo/body-open'];
    }

    #[DataProvider('noscriptTemplates')]
    public function testNoscriptTrackingIsRemoved(string $template): void
    {
        // Without JavaScript there is no way to consent, so the noscript tracking must not exist
        $html = $this->render($template, ['type' => 'x', 'content' => ['url' => 'https://domain.xx', 'siteId' => '1']]);

        self::assertSame('', \trim($html));
    }

    public function testCustomContentIsBoundToTheCategoryAtItsPositionOnly(): void
    {
        $analytics = ['type' => 'custom', 'content' => ['position' => 'headClose', 'value' => '<script>x()</script>']];

        self::assertSame(
            '<script type="text/plain" data-category="marketing">x()</script>',
            \trim($this->render('custom/head-close', $analytics)),
        );
        self::assertSame('', \trim($this->render('custom/head-open', $analytics)));
        self::assertSame('', \trim($this->render('custom/body-open', $analytics)));
        self::assertSame('', \trim($this->render('custom/body-close', $analytics)));
    }

    /**
     * @param array<string, mixed> $analytics
     */
    private function render(string $template, array $analytics): string
    {
        return $this->twig->render('@SuluWebsite/Analytics/' . $template . '.html.twig', ['analytics' => $analytics]);
    }

    private function assertNoExecutableScript(string $html): void
    {
        self::assertSame(
            \substr_count($html, '<script type="application/json"'),
            \substr_count($html, '<script'),
        );
    }
}
