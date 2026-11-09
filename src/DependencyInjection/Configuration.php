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
