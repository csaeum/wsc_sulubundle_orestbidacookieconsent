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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Frontend;

use Sulu\Route\Application\Routing\Generator\RouteGeneratorInterface;
use Sulu\Route\Domain\Model\Route;
use Sulu\Route\Domain\Repository\RouteRepositoryInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\WebspaceConsentSettings;
use WSC\SuluOrestbidaCookieConsentBundle\Frontend\ConsentConfigBuilder;
use WSC\SuluOrestbidaCookieConsentBundle\Service\LegalUrlResolver;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\ConsentConfigTrait;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\OrmTestCase;

/**
 * Prüft die Banner-Konfiguration je Webspace und Sprache.
 */
final class ConsentConfigBuilderTest extends OrmTestCase
{
    use ConsentConfigTrait;

    public function testGermanConfigurationContainsOnlyAssignedActiveCookies(): void
    {
        $this->seedBannerCookies();

        $config = $this->createBuilder()->build('domain-xx', 'de', 'de');

        self::assertTrue($config['enabled']);
        self::assertSame('de', $config['locale']);
        self::assertSame(
            [
                ['key' => 'necessary', 'title' => 'Notwendig', 'description' => null, 'readOnly' => true],
                ['key' => 'analytics', 'title' => 'Statistik', 'description' => null, 'readOnly' => false],
            ],
            $config['categories'],
        );
        self::assertSame(['session', 'analytics-tool'], \array_column($config['cookies'], 'technicalName'));
        self::assertSame('Analyse-Tool', $config['cookies'][1]['title']);
        self::assertSame('Beispiel-Anbieter GmbH', $config['cookies'][1]['provider']);
        self::assertSame('https://cdn.domain.xx/tag.js', $config['cookies'][1]['scriptUrl']);
        self::assertSame([['name' => '_at', 'duration' => '2 Jahre', 'description' => null]], $config['cookies'][1]['items']);
        self::assertSame('de:wsc.consent.consentModal.title', $config['translations']['consentModal.title']);
    }

    public function testEnglishConfigurationUsesEnglishTexts(): void
    {
        $this->seedBannerCookies();

        $config = $this->createBuilder()->build('domain-xx', 'en', 'de');

        self::assertSame('en', $config['locale']);
        self::assertSame('Necessary', $config['categories'][0]['title']);
        self::assertSame('Analytics tool', $config['cookies'][1]['title']);
        self::assertSame('2 years', $config['cookies'][1]['items'][0]['duration']);
        self::assertSame('en:wsc.consent.footer.privacy', $config['translations']['footer.privacy']);
    }

    public function testMissingLanguageFallsBackToWebspaceDefault(): void
    {
        $this->seedBannerCookies();

        $config = $this->createBuilder()->build('domain-xx', 'fr', 'de');

        self::assertSame('fr', $config['locale']);
        // No French data: German webspace default
        self::assertSame('Statistik', $config['categories'][1]['title']);
        self::assertSame('Sitzung', $config['cookies'][0]['title']);
        self::assertSame('2 Jahre', $config['cookies'][1]['items'][0]['duration']);
        // UI texts always come in the requested locale (translator fallback applies there)
        self::assertSame('fr:wsc.consent.consentModal.title', $config['translations']['consentModal.title']);
    }

    public function testUnknownWebspaceHasNoCookies(): void
    {
        $this->seedBannerCookies();

        $config = $this->createBuilder()->build('kunde-xx', 'de', 'de');

        self::assertSame([], $config['categories']);
        self::assertSame([], $config['cookies']);
    }

    public function testWebspaceSettingsAreApplied(): void
    {
        $this->entityManager->persist(new WebspaceConsentSettings('domain-xx', [
            'theme' => 'elegant_black',
            'acceptAllText' => 'Alles klar',
            'privacyUrl' => 'https://domain.xx/datenschutz',
        ]));
        $this->entityManager->flush();

        $config = $this->createBuilder()->build('domain-xx', 'de', 'de');

        self::assertSame('elegant_black', $config['config']['theme']);
        self::assertArrayNotHasKey('privacyUrl', $config['config']);
        self::assertSame('Alles klar', $config['translations']['consentModal.acceptAll']);
        self::assertSame('Alles klar', $config['translations']['preferencesModal.acceptAll']);
        self::assertSame(['privacy' => 'https://domain.xx/datenschutz', 'imprint' => null], $config['legalUrls']);
    }

    public function testSelectedPageWinsOverTheManualUrlAndFallsBackToIt(): void
    {
        $this->entityManager->persist(new WebspaceConsentSettings('domain-xx', [
            'privacyPageUuid' => 'uuid-privacy',
            'privacyUrl' => 'https://domain.xx/manuell',
            'imprintPageUuid' => 'uuid-gone',
            'imprintUrl' => 'https://domain.xx/impressum',
        ]));
        $this->entityManager->flush();

        $repository = $this->createStub(RouteRepositoryInterface::class);
        $repository->method('findOneBy')->willReturnCallback(
            static fn (array $filters): ?Route => 'uuid-privacy' === $filters['resourceId'] && 'de' === $filters['locale']
                ? new Route('pages', 'uuid-privacy', 'de', '/datenschutz', 'domain-xx')
                : null,
        );
        $generator = $this->createStub(RouteGeneratorInterface::class);
        $generator->method('generate')->willReturnCallback(
            static fn (string $slug, ?string $locale = null): string => '/' . $locale . $slug,
        );

        $config = $this->createBuilder([], new LegalUrlResolver($repository, $generator))->build('domain-xx', 'de', 'de');

        self::assertSame(
            ['privacy' => '/de/datenschutz', 'imprint' => 'https://domain.xx/impressum'],
            $config['legalUrls'],
        );
    }

    public function testDisabledBundleDeliversOnlyTheFlag(): void
    {
        self::assertSame(['enabled' => false], $this->createBuilder(['enabled' => false])->build('domain-xx', 'de', 'de'));
    }

    public function testLocaleCandidates(): void
    {
        self::assertSame(['de_AT', 'de', 'en'], ConsentConfigBuilder::localeCandidates('de_AT', 'en'));
        self::assertSame(['de'], ConsentConfigBuilder::localeCandidates('de', 'de'));
    }
}
