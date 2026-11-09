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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Service;

use Symfony\Component\Config\Definition\Processor;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\WebspaceConsentSettings;
use WSC\SuluOrestbidaCookieConsentBundle\Service\WebspaceConsentSettingsResolver;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\OrmTestCase;

/**
 * Prüft Defaults, Überschreibung pro Webspace und die Eingabeprüfung des Resolvers.
 */
final class WebspaceConsentSettingsResolverTest extends OrmTestCase
{
    public function testWithoutStoredSettingsTheDefaultsApply(): void
    {
        $resolver = $this->createResolver();

        self::assertSame($resolver->getDefaults(), $resolver->resolve('domain-xx'));
        self::assertSame('bottom_center', $resolver->resolve('domain-xx')['position']);
    }

    public function testBundleConfigurationChangesTheDefaults(): void
    {
        $resolver = $this->createResolver([
            'enabled' => false,
            'banner' => ['layout' => 'bar', 'custom_text_color' => '#000000'],
            'settings_button' => ['icon' => 'shield'],
        ]);

        $defaults = $resolver->getDefaults();
        self::assertFalse($defaults['enabled']);
        self::assertSame('bar', $defaults['layout']);
        self::assertSame('#000000', $defaults['customTextColor']);
        self::assertSame('shield', $defaults['settingsButtonIcon']);
    }

    public function testStoredSettingsOverrideOnlyTheirOwnWebspace(): void
    {
        $this->entityManager->persist(new WebspaceConsentSettings('domain-xx', ['theme' => 'elegant_black', 'revision' => 3]));
        $this->entityManager->flush();

        $resolver = $this->createResolver();

        $settings = $resolver->resolve('domain-xx');
        self::assertSame('elegant_black', $settings['theme']);
        self::assertSame(3, $settings['revision']);
        self::assertSame('box', $settings['layout']);
        self::assertSame('light', $resolver->resolve('kunde-xx')['theme']);
    }

    public function testNormalizeKeepsOnlyKnownAndValidValues(): void
    {
        $normalized = $this->createResolver()->normalize([
            'unknown' => 'x',
            'enabled' => 'yes',
            'hideFromBots' => false,
            'position' => 'top',
            'layout' => 'sidebar',
            'revision' => '4',
            'borderRadius' => -5,
            'customBackgroundColor' => '#abcdef',
            'customTextColor' => 'red; background:url(https://domain.xx)',
            'acceptAllText' => '  Alle annehmen  ',
            'privacyUrl' => ['https://domain.xx/datenschutz'],
        ]);

        self::assertSame([
            'position' => 'top',
            'revision' => 4,
            'hideFromBots' => false,
            'acceptAllText' => 'Alle annehmen',
            'borderRadius' => 0,
            'customBackgroundColor' => '#abcdef',
        ], $normalized);
    }

    public function testStoredInvalidValuesFallBackToDefaults(): void
    {
        $this->entityManager->persist(new WebspaceConsentSettings('domain-xx', ['theme' => 'removed_theme']));
        $this->entityManager->flush();

        self::assertSame('light', $this->createResolver()->resolve('domain-xx')['theme']);
    }

    public function testLongTextsAreCut(): void
    {
        $normalized = $this->createResolver()->normalize(['acceptAllText' => \str_repeat('a', 600)]);

        self::assertSame(500, \mb_strlen((string) $normalized['acceptAllText']));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function createResolver(array $config = []): WebspaceConsentSettingsResolver
    {
        /** @var array<string, mixed> $processed */
        $processed = (new Processor())->processConfiguration(new Configuration(), [$config]);

        return new WebspaceConsentSettingsResolver($this->entityManager, $processed);
    }
}
