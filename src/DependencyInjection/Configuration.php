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

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(WSCSuluOrestbidaCookieConsentExtension::ALIAS);
        $treeBuilder->getRootNode()
            ->children()
                ->booleanNode('enabled')
                    ->info('Switches the consent banner output on the website on or off.')
                    ->defaultTrue()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
