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

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Compiler\AnalyticsTemplatePass;

/**
 * Priorität der Analytics-Templates: Projekt-Override gewinnt, dann dieses Bundle, dann das Sulu-Original.
 */
final class AnalyticsTemplatePassTest extends TestCase
{
    public function testInsertsBundlePathBeforeSuluViews(): void
    {
        $loader = new Definition(\stdClass::class);
        $loader->setMethodCalls([
            ['addPath', ['/project/templates/bundles/SuluWebsiteBundle', 'SuluWebsite']],
            ['addPath', ['/vendor/sulu/sulu/src/Sulu/Bundle/WebsiteBundle/Resources/views', 'SuluWebsite']],
            ['addPath', ['/vendor/other/views', 'Other']],
        ]);

        $container = new ContainerBuilder();
        $container->setDefinition('twig.loader.native_filesystem', $loader);

        (new AnalyticsTemplatePass())->process($container);

        $paths = [];
        foreach ($loader->getMethodCalls() as [$method, $arguments]) {
            if ('addPath' === $method && 'SuluWebsite' === ($arguments[1] ?? null)) {
                $paths[] = (string) $arguments[0];
            }
        }

        self::assertCount(3, $paths);
        self::assertStringContainsString('templates/bundles', $paths[0]);
        self::assertStringEndsWith('/Resources/views/SuluWebsiteBundle', $paths[1]);
        self::assertDirectoryExists($paths[1] . '/Analytics');
        self::assertStringContainsString('sulu/sulu', $paths[2]);
    }

    public function testWithoutSuluWebsiteBundleNothingIsInserted(): void
    {
        $loader = new Definition(\stdClass::class);
        $loader->setMethodCalls([['addPath', ['/vendor/other/views', 'Other']]]);

        $container = new ContainerBuilder();
        $container->setDefinition('twig.loader.native_filesystem', $loader);

        (new AnalyticsTemplatePass())->process($container);

        self::assertCount(1, $loader->getMethodCalls());
    }

    public function testWithoutLoaderDefinitionNothingHappens(): void
    {
        $container = new ContainerBuilder();

        (new AnalyticsTemplatePass())->process($container);

        self::assertFalse($container->hasDefinition('twig.loader.native_filesystem'));
    }
}
