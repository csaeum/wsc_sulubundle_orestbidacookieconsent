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

namespace WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use WSC\SuluOrestbidaCookieConsentBundle\WSCSuluOrestbidaCookieConsentBundle;

/**
 * Registriert die consent-aware Analytics-Templates im Twig-Namespace "SuluWebsite" — hinter einem
 * Projekt-Override (templates/bundles/SuluWebsiteBundle, gewinnt immer) und vor den Original-Templates
 * des SuluWebsiteBundle. Der Twig-Loader nimmt den ersten Treffer je Template, die addPath-Reihenfolge
 * entscheidet also über die Priorität.
 */
final class AnalyticsTemplatePass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('twig.loader.native_filesystem')) {
            return;
        }

        $loader = $container->getDefinition('twig.loader.native_filesystem');
        $ourPath = \dirname((string) (new \ReflectionClass(WSCSuluOrestbidaCookieConsentBundle::class))->getFileName())
            . '/Resources/views/SuluWebsiteBundle';

        $newCalls = [];
        $inserted = false;

        foreach ($loader->getMethodCalls() as $call) {
            [$method, $arguments] = $call;

            // Insert before the views of the SuluWebsiteBundle, but behind a project override
            if (!$inserted
                && 'addPath' === $method
                && 'SuluWebsite' === ($arguments[1] ?? null)
                && \is_string($arguments[0] ?? null)
                && \str_contains($arguments[0], 'WebsiteBundle')
                && !\str_contains($arguments[0], 'templates/bundles/')
            ) {
                $newCalls[] = ['addPath', [$ourPath, 'SuluWebsite']];
                $inserted = true;
            }

            $newCalls[] = $call;
        }

        if ($inserted) {
            $loader->setMethodCalls($newCalls);
        }
    }
}
