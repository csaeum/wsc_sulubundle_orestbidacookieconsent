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

namespace WSC\SuluOrestbidaCookieConsentBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\WebspaceConsentSettings;

/**
 * Löst die Consent-Einstellungen eines Webspace auf: gespeicherte Werte über den Defaults
 * aus der Bundle-Konfiguration. Nicht gespeicherte Werte fallen auf die Defaults zurück.
 *
 * normalize() ist die einzige Stelle, die Eingaben aus dem Admin prüft: nur bekannte
 * Schlüssel, passende Typen, erlaubte Auswahlwerte und Farben als Hex-Wert.
 */
class WebspaceConsentSettingsResolver
{
    public const POSITIONS = ['bottom_center', 'bottom_left', 'bottom_right', 'top', 'middle'];

    public const LAYOUTS = ['box', 'cloud', 'bar'];

    public const THEMES = ['light', 'dark_turquoise', 'light_funky', 'elegant_black', 'custom'];

    public const BUTTON_POSITIONS = ['bottom_left', 'bottom_right', 'top_left', 'top_right'];

    public const BUTTON_ICONS = ['cookie', 'gear', 'shield'];

    /**
     * Auswahlfelder und ihre erlaubten Werte.
     */
    private const CHOICES = [
        'position' => self::POSITIONS,
        'layout' => self::LAYOUTS,
        'theme' => self::THEMES,
        'settingsButtonPosition' => self::BUTTON_POSITIONS,
        'settingsButtonIcon' => self::BUTTON_ICONS,
    ];

    private const COLOR_FIELDS = [
        'customBackgroundColor',
        'customTextColor',
        'customPrimaryButtonBgColor',
        'customPrimaryButtonTextColor',
        'customSecondaryButtonBgColor',
        'customSecondaryButtonTextColor',
    ];

    private const MAX_TEXT_LENGTH = 500;

    /**
     * @param array<string, mixed> $bundleConfig verarbeitete Bundle-Konfiguration
     */
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        #[Autowire(param: 'wsc_sulu_orestbida_cookie_consent.config')]
        private readonly array $bundleConfig,
    ) {
    }

    /**
     * @return array<string, bool|int|string>
     */
    public function resolve(string $webspaceKey): array
    {
        $settings = $this->entityManager->getRepository(WebspaceConsentSettings::class)
            ->findOneBy(['webspaceKey' => $webspaceKey]);

        // Stored values are normalized again, so changed rules never leak old values
        return \array_replace($this->getDefaults(), $this->normalize($settings?->getSettings() ?? []));
    }

    /**
     * @return array<string, bool|int|string>
     */
    public function getDefaults(): array
    {
        $banner = $this->section('banner');
        $settingsButton = $this->section('settings_button');

        return [
            'enabled' => (bool) ($this->bundleConfig['enabled'] ?? true),
            'position' => (string) ($banner['position'] ?? 'bottom_center'),
            'layout' => (string) ($banner['layout'] ?? 'box'),
            'theme' => (string) ($banner['theme'] ?? 'light'),
            'revision' => 0,
            'autoClearCookies' => true,
            'hideFromBots' => true,
            'manageScriptTags' => true,
            'settingsButtonEnabled' => (bool) ($settingsButton['enabled'] ?? true),
            'settingsButtonPosition' => (string) ($settingsButton['position'] ?? 'bottom_left'),
            'settingsButtonIcon' => (string) ($settingsButton['icon'] ?? 'cookie'),
            'acceptAllText' => '',
            'acceptNecessaryText' => '',
            'showPreferencesText' => '',
            'savePreferencesText' => '',
            'borderRadius' => (int) ($banner['border_radius'] ?? 8),
            'flipButtons' => (bool) ($banner['flip_buttons'] ?? false),
            'equalWeightButtons' => (bool) ($banner['equal_weight_buttons'] ?? true),
            'disablePageInteraction' => (bool) ($banner['disable_page_interaction'] ?? false),
            'customBackgroundColor' => (string) ($banner['custom_background_color'] ?? '#ffffff'),
            'customTextColor' => (string) ($banner['custom_text_color'] ?? '#333333'),
            'customPrimaryButtonBgColor' => (string) ($banner['custom_primary_button_bg_color'] ?? '#0d6efd'),
            'customPrimaryButtonTextColor' => (string) ($banner['custom_primary_button_text_color'] ?? '#ffffff'),
            'customSecondaryButtonBgColor' => (string) ($banner['custom_secondary_button_bg_color'] ?? '#eeeeee'),
            'customSecondaryButtonTextColor' => (string) ($banner['custom_secondary_button_text_color'] ?? '#333333'),
            // Legal links: empty means automatic resolution from the Sulu navigation
            'privacyPageUuid' => '',
            'imprintPageUuid' => '',
            'privacyUrl' => '',
            'imprintUrl' => '',
        ];
    }

    /**
     * Prüft Eingaben gegen die bekannten Einstellungen. Unbekannte Schlüssel und ungültige
     * Werte werden verworfen, damit an ihrer Stelle der Default greift.
     *
     * @param array<mixed> $input
     *
     * @return array<string, bool|int|string>
     */
    public function normalize(array $input): array
    {
        $normalized = [];

        foreach ($this->getDefaults() as $key => $default) {
            if (!\array_key_exists($key, $input)) {
                continue;
            }

            $value = $this->normalizeValue($key, $default, $input[$key]);
            if (null !== $value) {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    private function normalizeValue(string $key, bool|int|string $default, mixed $value): bool|int|string|null
    {
        if (\is_bool($default)) {
            return \is_bool($value) ? $value : null;
        }

        if (\is_int($default)) {
            if (!\is_int($value) && !(\is_string($value) && \ctype_digit($value))) {
                return null;
            }

            return \max(0, (int) $value);
        }

        if (!\is_string($value)) {
            return null;
        }
        $value = \trim($value);

        if (isset(self::CHOICES[$key])) {
            return \in_array($value, self::CHOICES[$key], true) ? $value : null;
        }

        if (\in_array($key, self::COLOR_FIELDS, true)) {
            return 1 === \preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value) ? $value : null;
        }

        return \mb_substr($value, 0, self::MAX_TEXT_LENGTH);
    }

    /**
     * @return array<mixed>
     */
    private function section(string $name): array
    {
        $section = $this->bundleConfig[$name] ?? null;

        return \is_array($section) ? $section : [];
    }
}
