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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Resources;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use WSC\SuluOrestbidaCookieConsentBundle\Frontend\ConsentConfigBuilder;
use WSC\SuluOrestbidaCookieConsentBundle\Twig\CookieConsentExtension;

/**
 * Jeder Banner-Text, den der Endpunkt ausliefert, ist in jeder Sprache übersetzt — und die
 * Dateien enthalten keine verwaisten Schlüssel.
 */
final class BannerTranslationsTest extends TestCase
{
    public const LOCALES = ['de', 'en', 'fr'];

    /**
     * @return iterable<string, array{string}>
     */
    public static function locales(): iterable
    {
        foreach (self::LOCALES as $locale) {
            yield $locale => [$locale];
        }
    }

    #[DataProvider('locales')]
    public function testEveryBannerTextIsTranslated(string $locale): void
    {
        $messages = $this->load($locale);
        $expected = \array_map(static fn (string $key): string => 'wsc.consent.' . $key, ConsentConfigBuilder::TRANSLATION_KEYS);
        // Used on the server only (Twig link and iframe placeholder), not part of the endpoint texts
        $expected[] = CookieConsentExtension::LINK_LABEL_KEY;
        $expected[] = CookieConsentExtension::IFRAME_TITLE_KEY;
        $expected[] = CookieConsentExtension::IFRAME_BUTTON_KEY;

        $keys = \array_keys($messages);
        \sort($keys);
        \sort($expected);
        self::assertSame($expected, $keys);

        foreach ($messages as $key => $text) {
            self::assertNotSame('', \trim($text), $key . ' is empty');
        }
    }

    public function testLanguagesDiffer(): void
    {
        self::assertNotSame($this->load('de')['wsc.consent.consentModal.title'], $this->load('en')['wsc.consent.consentModal.title']);
        self::assertNotSame($this->load('en')['wsc.consent.consentModal.title'], $this->load('fr')['wsc.consent.consentModal.title']);
    }

    /**
     * @return array<string, string>
     */
    private function load(string $locale): array
    {
        $file = __DIR__ . '/../../src/Resources/translations/messages.' . $locale . '.yaml';

        /** @var array<string, string> */
        return (new YamlFileLoader())->load($file, $locale)->all('messages');
    }
}
