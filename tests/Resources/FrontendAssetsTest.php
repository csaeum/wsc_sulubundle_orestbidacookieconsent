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

/**
 * Wacht über die ausgelieferten Frontend-Dateien: Die Library ist unverändert
 * CookieConsent 3.3.0, und Template und Script kommen ohne Inline-Code aus (CSP).
 */
final class FrontendAssetsTest extends TestCase
{
    private const ASSET_DIR = __DIR__ . '/../../src/Resources/public/cookieconsent/';

    /**
     * SHA256 von vanilla-cookieconsent@3.3.0/dist (npm). Bei einem Update der Library hier und in
     * docs/frontend.md nachziehen.
     */
    private const LIBRARY_CHECKSUMS = [
        'cookieconsent.umd.js' => '713454aea8cf898e9e7ef10d980f75c58bab3086bd372ac811c0c1318d292f1c',
        'cookieconsent.css' => '1a9c7616ef583089ba3ea79a645a26aff9fd6050a9ec1c6028b91662979bb73d',
    ];

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function libraryFiles(): iterable
    {
        foreach (self::LIBRARY_CHECKSUMS as $file => $checksum) {
            yield $file => [$file, $checksum];
        }
    }

    #[DataProvider('libraryFiles')]
    public function testLibraryIsTheUnmodifiedRelease(string $file, string $checksum): void
    {
        self::assertSame($checksum, \hash_file('sha256', self::ASSET_DIR . $file));
    }

    public function testTemplateHasNoInlineScriptOrStyle(): void
    {
        $template = (string) \file_get_contents(__DIR__ . '/../../src/Resources/views/cookie-consent.html.twig');
        $markup = (string) \preg_replace('/\{#.*?#\}/s', '', $template);

        self::assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/i', $markup);
        self::assertStringNotContainsStringIgnoringCase('<style', $markup);
        self::assertStringNotContainsStringIgnoringCase('style=', $markup);
        self::assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $markup);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function bundleScripts(): iterable
    {
        yield 'banner' => ['wsc-cookie-consent.js'];
        yield 'analytics' => ['wsc-consent-analytics.js'];
        yield 'api' => ['wsc-consent-api.js'];
        yield 'consent mode' => ['wsc-consent-mode.js'];
        yield 'tailwind theme adapter' => ['wsc-consent-iw-adapter.js'];
    }

    #[DataProvider('bundleScripts')]
    public function testFrontendScriptCreatesNoInlineStyles(string $file): void
    {
        $script = (string) \file_get_contents(self::ASSET_DIR . $file);

        self::assertStringNotContainsString('style=', $script);
        self::assertStringNotContainsString('eval(', $script);
        self::assertStringNotContainsString('new Function', $script);
    }

    /**
     * Die Schnittstelle darf kein Folge-Bundle kennen (Abhängigkeit nur in eine Richtung).
     */
    public function testBundleKnowsNoFollowUpBundle(): void
    {
        $files = \array_merge(
            (array) \glob(__DIR__ . '/../../src/Resources/public/cookieconsent/wsc-*.js'),
            (array) \glob(__DIR__ . '/../../src/Resources/js/**/*.js'),
        );
        self::assertNotEmpty($files);

        foreach ($files as $file) {
            self::assertIsString($file);
            $code = (string) \file_get_contents($file);
            self::assertStringNotContainsStringIgnoringCase('walkeros', $code, $file);
            // The Google scripts (consent mode, GTM loader) need the dataLayer of Google itself
            if (!\str_ends_with($file, 'wsc-consent-mode.js') && !\str_ends_with($file, 'wsc-consent-analytics.js')) {
                self::assertStringNotContainsStringIgnoringCase('datalayer', $code, $file);
            }
        }
    }
}
