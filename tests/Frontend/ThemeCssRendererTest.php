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

use PHPUnit\Framework\TestCase;
use WSC\SuluOrestbidaCookieConsentBundle\Frontend\ThemeCssRenderer;

/**
 * Prüft das Theme-CSS je Theme und den Schutz gegen CSS-Injection.
 */
final class ThemeCssRendererTest extends TestCase
{
    public function testLightThemeOnlySetsTheRadius(): void
    {
        self::assertSame(
            ":root,\n#cc-main {\n    --cc-modal-border-radius: 12px;\n    --cc-btn-border-radius: 12px;\n}\n",
            (new ThemeCssRenderer())->render(['theme' => 'light', 'borderRadius' => 12]),
        );
    }

    public function testDarkThemeOverridesTheDarkBase(): void
    {
        $css = (new ThemeCssRenderer())->render(['theme' => 'dark_turquoise', 'borderRadius' => 8]);

        self::assertStringContainsString('--cc-btn-primary-bg: #60fed2;', $css);
        // Category blocks and footer follow the dark base instead of staying light
        self::assertStringContainsString('--cc-cookie-category-block-bg: #1e2428;', $css);
        self::assertStringContainsString('--cc-footer-bg: #0c0e0f;', $css);
        self::assertSame(1, \substr_count($css, '--cc-btn-primary-bg:'));
    }

    public function testLightFunkyHasNoDarkBase(): void
    {
        $css = (new ThemeCssRenderer())->render(['theme' => 'light_funky']);

        self::assertStringContainsString('--cc-bg: #f9faff;', $css);
        self::assertStringNotContainsString('--cc-footer-bg', $css);
    }

    public function testCustomThemeUsesTheConfiguredColors(): void
    {
        $css = (new ThemeCssRenderer())->render([
            'theme' => 'custom',
            'customBackgroundColor' => '#102030',
            'customPrimaryButtonBgColor' => '#abc',
        ]);

        self::assertStringContainsString('--cc-bg: #102030;', $css);
        self::assertStringContainsString('--cc-btn-primary-bg: #abc;', $css);
        self::assertStringContainsString('--cc-btn-secondary-bg: #eeeeee;', $css);
    }

    public function testInjectedValuesAreNeutralized(): void
    {
        $css = (new ThemeCssRenderer())->render([
            'theme' => 'custom',
            'customBackgroundColor' => 'red;}body{display:none',
            'customTextColor' => 'url(https://domain.xx/x.png)',
        ]);

        self::assertStringContainsString('--cc-bg: initial;', $css);
        self::assertStringContainsString('--cc-primary-color: initial;', $css);
        self::assertStringNotContainsString('display:none', $css);
        self::assertStringNotContainsString('url(', $css);
    }

    public function testRadiusIsClamped(): void
    {
        self::assertStringContainsString('--cc-btn-border-radius: 50px;', (new ThemeCssRenderer())->render(['borderRadius' => 999]));
        self::assertStringContainsString('--cc-btn-border-radius: 8px;', (new ThemeCssRenderer())->render(['borderRadius' => '5']));
    }
}
