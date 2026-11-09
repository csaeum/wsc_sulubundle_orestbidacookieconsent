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
use Symfony\Component\Config\Definition\Processor;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;
use WSC\SuluOrestbidaCookieConsentBundle\Twig\AnalyticsExtension;

/**
 * Prüft Kategorie-Zuordnung, JSON-Datenblock und das Umschreiben eigener Script-Tags.
 */
final class AnalyticsExtensionTest extends TestCase
{
    public function testDefaultMapping(): void
    {
        $extension = $this->createExtension();

        self::assertSame('analytics', $extension->getCategory('google'));
        self::assertSame('analytics', $extension->getCategory('matomo'));
        self::assertSame('marketing', $extension->getCategory('google_tag_manager'));
        self::assertSame('marketing', $extension->getCategory('custom'));
        self::assertSame('marketing', $extension->getCategory('unknown_type'));
    }

    public function testMappingCanBeChanged(): void
    {
        $extension = $this->createExtension(['analytics' => ['consent_mapping' => ['google_tag_manager' => 'analytics']]]);

        self::assertSame('analytics', $extension->getCategory('google_tag_manager'));
    }

    public function testInvalidCategoryIsRejectedWhenTheConfigurationIsProcessed(): void
    {
        $this->expectException(\Symfony\Component\Config\Definition\Exception\InvalidConfigurationException::class);

        $this->createExtension(['analytics' => ['consent_mapping' => ['matomo' => 'statistics']]]);
    }

    public function testDataBlockIsAnInertJsonBlock(): void
    {
        $html = $this->createExtension()->renderDataBlock('matomo', ['url' => 'https://domain.xx/matomo/', 'siteId' => '3']);

        self::assertSame(
            '<script type="application/json" data-wsc-analytics="matomo" data-wsc-category="analytics">'
            . '{"url":"https:\/\/domain.xx\/matomo\/","siteId":"3"}</script>',
            $html,
        );
    }

    public function testDataBlockCannotBreakOutOfTheScriptTag(): void
    {
        $html = $this->createExtension()->renderDataBlock('google_tag_manager', ['id' => '</script><img src=x onerror=alert(1)>"\'&']);

        self::assertSame(1, \substr_count($html, '</script>'));
        self::assertStringNotContainsString('<img', $html);
        self::assertStringContainsString('<', $html);
    }

    public function testCustomScriptsAreBoundToTheCategory(): void
    {
        $html = $this->createExtension()->renderCustomContent(
            '<script>a()</script><script src="/x.js" async></script><SCRIPT type="text/javascript" data-category="x" defer>b()</script>',
            'custom',
        );

        self::assertSame(
            '<script type="text/plain" data-category="marketing">a()</script>'
            . '<script type="text/plain" data-category="marketing" src="/x.js" async></script>'
            . '<script type="text/plain" data-category="marketing" defer>b()</script>',
            $html,
        );
    }

    public function testCustomDataBlocksAndPlainHtmlStayUntouched(): void
    {
        $content = '<script type="application/ld+json">{"@type":"Thing"}</script><div class="x">Hello</div><img src="/p.gif" alt="">';

        self::assertSame($content, $this->createExtension()->renderCustomContent($content, 'custom'));
        self::assertSame('', $this->createExtension()->renderCustomContent(null, 'custom'));
    }

    public function testFunctionsAreRegistered(): void
    {
        $names = \array_map(
            static fn (\Twig\TwigFunction $function): string => $function->getName(),
            $this->createExtension()->getFunctions(),
        );

        self::assertSame(['wsc_analytics_category', 'wsc_analytics_data', 'wsc_analytics_custom'], $names);
    }

    /**
     * @param array<string, mixed> $bundleConfig
     */
    private function createExtension(array $bundleConfig = []): AnalyticsExtension
    {
        /** @var array<string, mixed> $config */
        $config = (new Processor())->processConfiguration(new Configuration(), [$bundleConfig]);

        return new AnalyticsExtension($config);
    }
}
