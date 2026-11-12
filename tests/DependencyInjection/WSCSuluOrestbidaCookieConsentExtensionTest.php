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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\DependencyInjection;

use Doctrine\Bundle\MigrationsBundle\DependencyInjection\DoctrineMigrationsExtension;
use FOS\RestBundle\DependencyInjection\FOSRestExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\WSCSuluOrestbidaCookieConsentExtension;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\CategoryInUseException;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\ConfigurationNotEmptyException;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\InvalidConfigurationFileException;

/**
 * Prüft Alias, Standardwerte und Validierung der Bundle-Konfiguration.
 */
final class WSCSuluOrestbidaCookieConsentExtensionTest extends TestCase
{
    public function testAlias(): void
    {
        $extension = new WSCSuluOrestbidaCookieConsentExtension();

        self::assertSame('wsc_sulu_orestbida_cookie_consent', $extension->getAlias());
    }

    public function testDefaults(): void
    {
        $config = $this->load([]);

        self::assertTrue($config['enabled']);
    }

    public function testBannerCanBeDisabled(): void
    {
        $config = $this->load([['enabled' => false]]);

        self::assertFalse($config['enabled']);
    }

    public function testTailwindThemeIntegrationIsOffByDefault(): void
    {
        $config = $this->load([]);

        self::assertSame(['tailwind_theme' => ['enabled' => false, 'services' => []]], $config['integrations']);
    }

    public function testTailwindThemeIntegrationAcceptsTheShortForm(): void
    {
        $config = $this->load([['integrations' => ['tailwind_theme' => true]]]);

        self::assertSame(['tailwind_theme' => ['enabled' => true, 'services' => []]], $config['integrations']);
    }

    public function testTailwindThemeServicesKeepTheirKeys(): void
    {
        $config = $this->load([['integrations' => ['tailwind_theme' => ['services' => ['maps' => 'mapbox', 'my-tool' => 'my-tool']]]]]);

        self::assertSame(
            ['tailwind_theme' => ['services' => ['maps' => 'mapbox', 'my-tool' => 'my-tool'], 'enabled' => true]],
            $config['integrations'],
        );
    }

    public function testUnknownOptionIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load([['unknown_option' => true]]);
    }

    public function testMigrationsPathIsPrependedForDoctrineMigrations(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new DoctrineMigrationsExtension());

        (new WSCSuluOrestbidaCookieConsentExtension())->prepend($container);

        $paths = $container->getExtensionConfig('doctrine_migrations')[0]['migrations_paths'];
        self::assertArrayHasKey(WSCSuluOrestbidaCookieConsentExtension::MIGRATIONS_NAMESPACE, $paths);
        self::assertDirectoryExists($paths[WSCSuluOrestbidaCookieConsentExtension::MIGRATIONS_NAMESPACE]);
    }

    public function testCategoryInUseIsMappedToConflict(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new FOSRestExtension());

        (new WSCSuluOrestbidaCookieConsentExtension())->prepend($container);

        $codes = $container->getExtensionConfig('fos_rest')[0]['exception']['codes'];
        self::assertSame(409, $codes[CategoryInUseException::class]);
        self::assertSame(409, $codes[ConfigurationNotEmptyException::class]);
        self::assertSame(400, $codes[InvalidConfigurationFileException::class]);
    }

    public function testNothingIsPrependedWithoutDoctrineMigrations(): void
    {
        $container = new ContainerBuilder();

        (new WSCSuluOrestbidaCookieConsentExtension())->prepend($container);

        self::assertSame([], $container->getExtensionConfig('doctrine_migrations'));
    }

    public function testAssetVersionsAreContentHashesOfAllFrontendAssets(): void
    {
        $container = new ContainerBuilder();
        (new WSCSuluOrestbidaCookieConsentExtension())->load([], $container);

        $versions = $container->getParameter('wsc_sulu_orestbida_cookie_consent.asset_versions');
        self::assertIsArray($versions);

        $directory = \dirname(__DIR__, 2) . '/src/Resources/public/cookieconsent';
        $files = \array_map('basename', \glob($directory . '/*.{js,css}', \GLOB_BRACE) ?: []);
        \sort($files);
        $names = \array_keys($versions);
        \sort($names);

        self::assertSame($files, $names);
        foreach ($versions as $file => $version) {
            self::assertSame(\substr((string) \hash_file('sha256', $directory . '/' . $file), 0, 10), $version, (string) $file);
        }
        // The container is rebuilt in debug mode when an asset changes
        self::assertNotSame([], $container->getResources());
    }

    /**
     * Lädt die Extension mit der übergebenen Konfiguration und liefert das Ergebnis.
     *
     * @param array<array<mixed>> $configs
     *
     * @return array<string, mixed>
     */
    private function load(array $configs): array
    {
        $container = new ContainerBuilder();
        (new WSCSuluOrestbidaCookieConsentExtension())->load($configs, $container);

        $config = $container->getParameter('wsc_sulu_orestbida_cookie_consent.config');
        self::assertIsArray($config);

        /** @var array<string, mixed> $config */
        return $config;
    }
}
