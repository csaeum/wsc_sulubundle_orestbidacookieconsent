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
 * CookieConsent 3.1.0, und Template und Script kommen ohne Inline-Code aus (CSP).
 */
final class FrontendAssetsTest extends TestCase
{
    private const ASSET_DIR = __DIR__ . '/../../src/Resources/public/cookieconsent/';

    /**
     * SHA256 von vanilla-cookieconsent@3.1.0/dist (npm). Bei einem Update der Library hier und in
     * docs/frontend.md nachziehen.
     */
    private const LIBRARY_CHECKSUMS = [
        'cookieconsent.umd.js' => 'bc6e2f2e6381fc025b27a6b0afb5a0e1fc689c6f9fc40a78708adb2054ef4575',
        'cookieconsent.css' => 'ca046b8b1b1094107205988e7096a687b241c8ef5f3fefe5e543ed28d26646c1',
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

    public function testFrontendScriptCreatesNoInlineStyles(): void
    {
        $script = (string) \file_get_contents(self::ASSET_DIR . 'wsc-cookie-consent.js');

        self::assertStringNotContainsString('style=', $script);
        self::assertStringNotContainsString('eval(', $script);
        self::assertStringNotContainsString('new Function', $script);
    }
}
