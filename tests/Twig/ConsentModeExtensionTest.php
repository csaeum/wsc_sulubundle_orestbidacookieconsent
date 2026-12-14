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
use Symfony\Component\Asset\Packages;
use Symfony\Component\Asset\PathPackage;
use Symfony\Component\Asset\VersionStrategy\EmptyVersionStrategy;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;
use WSC\SuluOrestbidaCookieConsentBundle\Frontend\AssetUrlGenerator;
use WSC\SuluOrestbidaCookieConsentBundle\Twig\ConsentModeExtension;

/**
 * Prüft die Konfiguration und die Ausgabe des Consent-Mode-Head-Scripts.
 */
final class ConsentModeExtensionTest extends TestCase
{
    public function testDisabledByDefaultRendersNothing(): void
    {
        self::assertSame('', $this->createExtension([])->renderHead());
    }

    public function testScriptUrlCarriesTheContentHash(): void
    {
        $html = $this->createExtension(['consent_mode' => ['enabled' => true]], ['wsc-consent-mode.js' => 'abc1234567'])->renderHead();

        self::assertStringContainsString('wsc-consent-mode.js?v=abc1234567" data-mapping="', $html);
    }

    public function testEnabledRendersASynchronousExternalScriptWithTheMapping(): void
    {
        $html = $this->createExtension(['consent_mode' => ['enabled' => true]])->renderHead();

        self::assertStringStartsWith(
            '<script src="/bundles/wscsuluorestbidacookieconsent/cookieconsent/wsc-consent-mode.js" data-mapping="',
            $html,
        );
        // Synchronous on purpose: no defer, no async, no inline code
        self::assertStringNotContainsString('defer', $html);
        self::assertStringNotContainsString('async', $html);
        self::assertStringEndsWith('"></script>', $html);

        $mapping = $this->extractMapping($html);
        self::assertSame(Configuration::DEFAULT_CONSENT_MODE_MAPPING, $mapping);
    }

    public function testCustomEntriesReplaceOnlyTheirCategory(): void
    {
        $extension = $this->createExtension(['consent_mode' => [
            'enabled' => true,
            'mapping' => ['analytics' => ['analytics_storage', 'ad_user_data']],
        ]]);

        $mapping = $extension->getMapping();

        self::assertSame(['analytics_storage', 'ad_user_data'], $mapping['analytics']);
        self::assertSame(Configuration::DEFAULT_CONSENT_MODE_MAPPING['marketing'], $mapping['marketing']);
        self::assertSame(Configuration::DEFAULT_CONSENT_MODE_MAPPING['necessary'], $mapping['necessary']);
    }

    public function testUnknownSignalIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->createExtension(['consent_mode' => ['mapping' => ['analytics' => ['statistics_storage']]]]);
    }

    public function testUnknownCategoryIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->createExtension(['consent_mode' => ['mapping' => ['statistics' => ['analytics_storage']]]]);
    }

    public function testFunctionIsRegistered(): void
    {
        $names = \array_map(
            static fn (\Twig\TwigFunction $function): string => $function->getName(),
            $this->createExtension([])->getFunctions(),
        );

        self::assertSame(['wsc_consent_head'], $names);
    }

    /**
     * @param array<string, mixed> $bundleConfig
     * @param array<string, string> $assetVersions
     */
    private function createExtension(array $bundleConfig, array $assetVersions = []): ConsentModeExtension
    {
        /** @var array<string, mixed> $config */
        $config = (new Processor())->processConfiguration(new Configuration(), [$bundleConfig]);

        return new ConsentModeExtension(new AssetUrlGenerator(new Packages(new PathPackage('/', new EmptyVersionStrategy())), $assetVersions), $config);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractMapping(string $html): array
    {
        self::assertSame(1, \preg_match('/data-mapping="([^"]*)"/', $html, $match));

        $mapping = \json_decode(\html_entity_decode($match[1], \ENT_QUOTES), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($mapping);

        /** @var array<string, mixed> $mapping */
        return $mapping;
    }
}
