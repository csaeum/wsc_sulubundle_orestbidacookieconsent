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

namespace WSC\SuluOrestbidaCookieConsentBundle\Frontend;

/**
 * Erzeugt das Theme-CSS des Banners aus den Webspace-Einstellungen: CSS-Variablen der
 * CookieConsent-Library als eigene Datei (CSP-konform, kein Inline-Style).
 *
 * Die Variablen stehen auf ":root, #cc-main": #cc-main schlägt den Dark-Mode der Library
 * (.cc--darkmode auf html) unabhängig von der Lade-Reihenfolge, :root reicht die Farben an
 * Elemente außerhalb des Banners weiter (Einstellungen-Button). Dunkle Themes setzen auf den
 * Dark-Mode-Werten der Library auf, damit Kategorie-Blöcke, Trennlinien und Footer passen.
 */
class ThemeCssRenderer
{
    /**
     * Dark-Mode-Werte aus cookieconsent.css 3.1.0 (.cc--darkmode).
     */
    private const DARK_BASE = [
        '--cc-bg' => '#161a1c',
        '--cc-primary-color' => '#ebf3f6',
        '--cc-secondary-color' => '#aebbc5',
        '--cc-btn-primary-bg' => '#c2d0e0',
        '--cc-btn-primary-color' => 'var(--cc-bg)',
        '--cc-btn-primary-border-color' => 'var(--cc-btn-primary-bg)',
        '--cc-btn-primary-hover-bg' => '#98a7b6',
        '--cc-btn-primary-hover-color' => '#000',
        '--cc-btn-primary-hover-border-color' => 'var(--cc-btn-primary-hover-bg)',
        '--cc-btn-secondary-bg' => '#242c31',
        '--cc-btn-secondary-color' => 'var(--cc-primary-color)',
        '--cc-btn-secondary-border-color' => 'var(--cc-btn-secondary-bg)',
        '--cc-btn-secondary-hover-bg' => '#353d43',
        '--cc-btn-secondary-hover-color' => '#fff',
        '--cc-btn-secondary-hover-border-color' => 'var(--cc-btn-secondary-hover-bg)',
        '--cc-separator-border-color' => '#222a30',
        '--cc-toggle-on-bg' => 'var(--cc-btn-primary-bg)',
        '--cc-toggle-off-bg' => '#525f6b',
        '--cc-toggle-on-knob-bg' => 'var(--cc-btn-primary-color)',
        '--cc-toggle-off-knob-bg' => 'var(--cc-btn-primary-color)',
        '--cc-toggle-readonly-bg' => '#343e45',
        '--cc-toggle-readonly-knob-bg' => '#5f6b72',
        '--cc-section-category-border' => '#1e2428',
        '--cc-cookie-category-block-bg' => '#1e2428',
        '--cc-cookie-category-block-border' => 'var(--cc-section-category-border)',
        '--cc-cookie-category-block-hover-bg' => '#242c31',
        '--cc-cookie-category-block-hover-border' => '#232a2f',
        '--cc-cookie-category-expanded-block-bg' => 'transparent',
        '--cc-cookie-category-expanded-block-hover-bg' => 'var(--cc-toggle-readonly-bg)',
        '--cc-overlay-bg' => 'rgba(0, 0, 0, 0.65)',
        '--cc-footer-bg' => '#0c0e0f',
        '--cc-footer-color' => 'var(--cc-secondary-color)',
        '--cc-footer-border-color' => '#060809',
    ];

    /**
     * Vordefinierte Themes (Werte der Orestbida-Demos, aus dem Shopware-Plugin portiert).
     * "dark" markiert Themes, die auf DARK_BASE aufsetzen.
     *
     * @var array<string, array{dark: bool, variables: array<string, string>}>
     */
    private const THEMES = [
        'dark_turquoise' => ['dark' => true, 'variables' => [
            '--cc-primary-color' => 'rgb(239, 244, 246)',
            '--cc-secondary-color' => '#b1bdc3',
            '--cc-btn-primary-bg' => '#60fed2',
            '--cc-btn-primary-color' => '#000',
            '--cc-btn-primary-hover-bg' => '#4dd4ae',
            '--cc-btn-secondary-hover-bg' => '#d4dae0',
            '--cc-btn-secondary-hover-color' => '#000',
            '--cc-toggle-on-bg' => '#60fed2',
            '--cc-toggle-on-knob-bg' => 'var(--cc-bg)',
        ]],
        'light_funky' => ['dark' => false, 'variables' => [
            '--cc-bg' => '#f9faff',
            '--cc-primary-color' => '#112954',
            '--cc-secondary-color' => '#112954',
            '--cc-btn-primary-bg' => '#3859d0',
            '--cc-btn-primary-color' => 'var(--cc-bg)',
            '--cc-btn-primary-hover-bg' => '#213657',
            '--cc-btn-primary-hover-color' => '#fff',
            '--cc-btn-secondary-bg' => '#dfe7f9',
            '--cc-btn-secondary-color' => 'var(--cc-secondary-color)',
            '--cc-btn-secondary-hover-bg' => '#c6d1ea',
            '--cc-btn-secondary-hover-color' => '#000',
            '--cc-toggle-on-bg' => '#3859d0',
            '--cc-toggle-on-knob-bg' => 'var(--cc-bg)',
        ]],
        'elegant_black' => ['dark' => true, 'variables' => [
            '--cc-bg' => '#000',
            '--cc-primary-color' => 'rgb(239, 244, 246)',
            '--cc-secondary-color' => '#b1bdc3',
            '--cc-btn-primary-bg' => '#ffffff',
            '--cc-btn-primary-color' => '#000',
            '--cc-btn-primary-hover-bg' => '#ccd4d8',
            '--cc-btn-secondary-bg' => 'rgba(255, 255, 255, 0.039)',
            '--cc-btn-secondary-hover-bg' => '#252729',
            '--cc-toggle-on-bg' => '#ffffff',
            '--cc-toggle-on-knob-bg' => 'var(--cc-bg)',
            '--cc-cookie-category-block-bg' => '#0d0d0d',
            '--cc-cookie-category-block-hover-bg' => '#1a1a1a',
            '--cc-section-category-border' => '#1a1a1a',
            '--cc-separator-border-color' => '#1a1a1a',
            '--cc-footer-bg' => '#0d0d0d',
        ]],
    ];

    private const SAFE_VALUE = '/^(#[0-9a-fA-F]{3,8}|rgba?\(\s*[0-9.,%\s]+\)|var\(--[a-z0-9-]+\)|transparent|[0-9]{1,3}px)$/';

    /**
     * @param array<string, mixed> $settings aufgelöste Webspace-Einstellungen
     */
    public function render(array $settings): string
    {
        $radius = \max(0, \min(50, \is_int($settings['borderRadius'] ?? null) ? $settings['borderRadius'] : 8));
        $variables = [
            '--cc-modal-border-radius' => $radius . 'px',
            '--cc-btn-border-radius' => $radius . 'px',
        ];

        $theme = $settings['theme'] ?? 'light';
        if (\is_string($theme) && isset(self::THEMES[$theme])) {
            $definition = self::THEMES[$theme];
            $variables += $definition['variables'] + ($definition['dark'] ? self::DARK_BASE : []);
        } elseif ('custom' === $theme) {
            $variables += $this->customVariables($settings);
        }

        $css = ":root,\n#cc-main {\n";
        foreach ($variables as $name => $value) {
            // Only colors, var() references and pixel values: no CSS injection through settings
            $css .= \sprintf("    %s: %s;\n", $name, 1 === \preg_match(self::SAFE_VALUE, $value) ? $value : 'initial');
        }

        return $css . "}\n";
    }

    /**
     * @param array<string, mixed> $settings
     *
     * @return array<string, string>
     */
    private function customVariables(array $settings): array
    {
        $color = static fn (string $key, string $default): string => \is_string($settings[$key] ?? null) ? $settings[$key] : $default;

        $background = $color('customBackgroundColor', '#ffffff');
        $text = $color('customTextColor', '#333333');
        $primaryBg = $color('customPrimaryButtonBgColor', '#0d6efd');
        $primaryText = $color('customPrimaryButtonTextColor', '#ffffff');
        $secondaryBg = $color('customSecondaryButtonBgColor', '#eeeeee');
        $secondaryText = $color('customSecondaryButtonTextColor', '#333333');

        return [
            '--cc-bg' => $background,
            '--cc-primary-color' => $text,
            '--cc-secondary-color' => $text,
            '--cc-btn-primary-bg' => $primaryBg,
            '--cc-btn-primary-color' => $primaryText,
            '--cc-btn-primary-border-color' => $primaryBg,
            '--cc-btn-primary-hover-bg' => $primaryBg,
            '--cc-btn-primary-hover-color' => $primaryText,
            '--cc-btn-primary-hover-border-color' => $primaryBg,
            '--cc-btn-secondary-bg' => $secondaryBg,
            '--cc-btn-secondary-color' => $secondaryText,
            '--cc-btn-secondary-border-color' => $secondaryBg,
            '--cc-btn-secondary-hover-bg' => $secondaryBg,
            '--cc-btn-secondary-hover-color' => $secondaryText,
            '--cc-btn-secondary-hover-border-color' => $secondaryBg,
            '--cc-toggle-on-bg' => $primaryBg,
            '--cc-toggle-on-knob-bg' => $primaryText,
        ];
    }
}
