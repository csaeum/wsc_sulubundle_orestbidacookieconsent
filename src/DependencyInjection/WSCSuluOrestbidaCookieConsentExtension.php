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

namespace WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\Config\Resource\DirectoryResource;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use WSC\SuluOrestbidaCookieConsentBundle\Admin\WSCSuluOrestbidaCookieConsentAdmin;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\CategoryInUseException;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\ConfigurationNotEmptyException;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\InvalidConfigurationFileException;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\TechnicalNameNotUniqueException;

/**
 * Lädt die Bundle-Konfiguration und die Service-Definitionen und meldet die
 * Bundle-Migrationen bei Doctrine an.
 */
final class WSCSuluOrestbidaCookieConsentExtension extends Extension implements PrependExtensionInterface
{
    public const ALIAS = 'wsc_sulu_orestbida_cookie_consent';

    public const MIGRATIONS_NAMESPACE = 'WSC\\SuluOrestbidaCookieConsentBundle\\Migrations';

    public function prepend(ContainerBuilder $container): void
    {
        // Same pattern as the Sulu core bundles: bundle migrations run with doctrine:migrations:migrate
        if ($container->hasExtension('doctrine_migrations')) {
            $container->prependExtensionConfig('doctrine_migrations', [
                'migrations_paths' => [
                    self::MIGRATIONS_NAMESPACE => \dirname(__DIR__) . '/Migrations',
                ],
            ]);
        }

        // Blocked deletions and duplicate names are conflicts, not server errors
        if ($container->hasExtension('fos_rest')) {
            $container->prependExtensionConfig('fos_rest', [
                'exception' => [
                    'codes' => [
                        CategoryInUseException::class => 409,
                        TechnicalNameNotUniqueException::class => 409,
                        ConfigurationNotEmptyException::class => 409,
                        InvalidConfigurationFileException::class => 400,
                    ],
                ],
            ]);
        }

        if ($container->hasExtension('sulu_admin')) {
            $container->prependExtensionConfig('sulu_admin', [
                'lists' => [
                    'directories' => [\dirname(__DIR__) . '/Resources/config/lists'],
                ],
                'forms' => [
                    'directories' => [\dirname(__DIR__) . '/Resources/config/forms'],
                ],
                'resources' => [
                    WSCSuluOrestbidaCookieConsentAdmin::COOKIE_RESOURCE_KEY => [
                        'routes' => [
                            'list' => 'wsc_sulu_orestbida_cookie_consent.get_cookies',
                            'detail' => 'wsc_sulu_orestbida_cookie_consent.get_cookie',
                        ],
                    ],
                ],
            ]);
        }
    }

    /**
     * @param array<array<mixed>> $configs
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $container->setParameter(self::ALIAS . '.config', $config);
        $container->setParameter(self::ALIAS . '.asset_versions', $this->calculateAssetVersions($container));

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');
    }

    /**
     * Kurzer Inhalts-Hash je Frontend-Asset für das Cache-Busting. Wird einmal beim Container-Build
     * berechnet; die Dateien sind Container-Ressourcen, im Debug-Modus erneuert eine Änderung den Cache.
     *
     * @return array<string, string> Dateiname => Hash
     */
    private function calculateAssetVersions(ContainerBuilder $container): array
    {
        $directory = \dirname(__DIR__) . '/Resources/public/cookieconsent';
        if (!\is_dir($directory)) {
            return [];
        }

        $container->addResource(new DirectoryResource($directory, '/\.(js|css)$/'));

        $versions = [];
        // Two plain globs instead of GLOB_BRACE: that flag does not exist on musl (Alpine) builds of PHP
        $files = \array_merge(
            \glob($directory . '/*.js') ?: [],
            \glob($directory . '/*.css') ?: [],
        );
        \sort($files);
        foreach ($files as $file) {
            $hash = \hash_file('sha256', $file);
            if (false === $hash) {
                continue;
            }
            $container->addResource(new FileResource($file));
            $versions[\basename($file)] = \substr($hash, 0, 10);
        }

        return $versions;
    }

    public function getAlias(): string
    {
        return self::ALIAS;
    }
}
