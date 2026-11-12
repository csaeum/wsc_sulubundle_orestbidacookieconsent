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

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Service\WebspaceConsentSettingsResolver;

/**
 * Konfigurationsbaum des Bundles.
 *
 * Wird mit den folgenden Issues ausgebaut (Banner-Darstellung, Einstellungen-Button,
 * Rechtstext-Links, Analytics- und Consent-Mode-Mapping).
 */
final class Configuration implements ConfigurationInterface
{
    /**
     * Die fünf Consent-Kategorien als feste Keys in der Sulu-Kategorieverwaltung.
     *
     * Im Code wird ausschließlich über diese Keys zugeordnet, nie über die ID.
     */
    public const CONSENT_CATEGORIES = [
        'necessary',
        'comfort',
        'analytics',
        'marketing',
        'socialmedia',
    ];

    /**
     * Sulu-Analytics-Typ zu Consent-Kategorie. Google Tag Manager und eigene Inhalte können
     * beliebige Dienste laden und laufen deshalb standardmäßig unter "marketing".
     */
    public const DEFAULT_ANALYTICS_MAPPING = [
        'google' => 'analytics',
        'google_tag_manager' => 'marketing',
        'matomo' => 'analytics',
        'custom' => 'marketing',
    ];

    /**
     * Signale des Google Consent Mode v2.
     */
    public const CONSENT_MODE_SIGNALS = [
        'ad_storage',
        'ad_user_data',
        'ad_personalization',
        'analytics_storage',
        'functionality_storage',
        'personalization_storage',
        'security_storage',
    ];

    /**
     * Standard-Mapping Consent-Kategorie zu Consent-Mode-Signalen. Muss mit dem Fallback in
     * wsc-consent-mode.js übereinstimmen.
     */
    public const DEFAULT_CONSENT_MODE_MAPPING = [
        'necessary' => ['security_storage'],
        'comfort' => ['functionality_storage', 'personalization_storage'],
        'analytics' => ['analytics_storage'],
        'marketing' => ['ad_storage', 'ad_user_data', 'ad_personalization'],
        'socialmedia' => ['personalization_storage'],
    ];

    /**
     * Dienst-Key des Tailwind-Themes zu technischem Cookie-Namen, passend zum Standard-Datensatz.
     * Nicht aufgeführte Keys gelten unverändert als technischer Name.
     */
    public const DEFAULT_TAILWIND_THEME_SERVICES = [
        'youtube' => 'youtube-video',
        'vimeo' => 'vimeo-video',
    ];

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(WSCSuluOrestbidaCookieConsentExtension::ALIAS);
        $treeBuilder->getRootNode()
            ->children()
                ->booleanNode('enabled')
                    ->info('Switches the consent banner output on the website on or off.')
                    ->defaultTrue()
                ->end()
                ->arrayNode('banner')
                    ->info('Default appearance of the banner, overridable per webspace in the admin.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->enumNode('position')->values(WebspaceConsentSettingsResolver::POSITIONS)->defaultValue('bottom_center')->end()
                        ->enumNode('layout')->values(WebspaceConsentSettingsResolver::LAYOUTS)->defaultValue('box')->end()
                        ->enumNode('theme')->values(WebspaceConsentSettingsResolver::THEMES)->defaultValue('light')->end()
                        ->integerNode('border_radius')->min(0)->defaultValue(8)->end()
                        ->booleanNode('flip_buttons')->defaultFalse()->end()
                        ->booleanNode('equal_weight_buttons')->defaultTrue()->end()
                        ->booleanNode('disable_page_interaction')->defaultFalse()->end()
                        ->scalarNode('custom_background_color')->defaultValue('#ffffff')->end()
                        ->scalarNode('custom_text_color')->defaultValue('#333333')->end()
                        ->scalarNode('custom_primary_button_bg_color')->defaultValue('#0d6efd')->end()
                        ->scalarNode('custom_primary_button_text_color')->defaultValue('#ffffff')->end()
                        ->scalarNode('custom_secondary_button_bg_color')->defaultValue('#eeeeee')->end()
                        ->scalarNode('custom_secondary_button_text_color')->defaultValue('#333333')->end()
                    ->end()
                ->end()
                ->arrayNode('analytics')
                    ->info('Sulu analytics entries are output only with the consent of the mapped category.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('consent_mapping')
                            ->info('Maps each Sulu analytics type to a consent category key.')
                            ->useAttributeAsKey('type')
                            ->enumPrototype()
                                ->values(self::CONSENT_CATEGORIES)
                            ->end()
                            ->defaultValue(self::DEFAULT_ANALYTICS_MAPPING)
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('consent_mode')
                    ->info('Google Consent Mode v2: wsc_consent_head() in the head of the theme switches it on.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultFalse()->end()
                        ->arrayNode('mapping')
                            ->info('Maps a consent category to the Google consent signals it grants.')
                            ->useAttributeAsKey('category')
                            ->arrayPrototype()
                                ->enumPrototype()
                                    ->values(self::CONSENT_MODE_SIGNALS)
                                ->end()
                            ->end()
                            ->validate()
                                ->ifTrue(static fn (array $mapping): bool => [] !== \array_diff(\array_keys($mapping), self::CONSENT_CATEGORIES))
                                ->thenInvalid('Unknown consent category in consent_mode.mapping, allowed: necessary, comfort, analytics, marketing, socialmedia.')
                            ->end()
                            ->defaultValue(self::DEFAULT_CONSENT_MODE_MAPPING)
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('integrations')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('tailwind_theme')
                            ->info('Adapter for the consent system of itech-world/sulu-tailwind-theme-bundle (window.iwConsent), needs consent.mode "delegated" in the theme.')
                            ->canBeEnabled()
                            ->children()
                                ->arrayNode('services')
                                    ->info('Maps a service key of the theme to the technical name of a cookie. Added to the defaults (youtube: youtube-video, vimeo: vimeo-video), unlisted keys are the technical name itself.')
                                    // The theme matches keys character for character, "my-tool" must not become "my_tool"
                                    ->normalizeKeys(false)
                                    ->useAttributeAsKey('key')
                                    ->scalarPrototype()->cannotBeEmpty()->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('settings_button')
                    ->info('Default of the floating button that reopens the consent settings.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultTrue()->end()
                        ->enumNode('position')->values(WebspaceConsentSettingsResolver::BUTTON_POSITIONS)->defaultValue('bottom_left')->end()
                        ->enumNode('icon')->values(WebspaceConsentSettingsResolver::BUTTON_ICONS)->defaultValue('cookie')->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
