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

use Sulu\Page\Domain\Model\PageInterface;
use Sulu\Route\Application\Routing\Generator\RouteGeneratorInterface;
use Sulu\Route\Domain\Repository\RouteRepositoryInterface;

/**
 * Löst die Sulu-Seite für Datenschutz oder Impressum (UUID) webspace- und sprachabhängig über die
 * Routentabelle von Sulu 3 zu einer URL auf. Fehlt die Seite oder ihre Route, ist das Ergebnis null
 * und der Aufrufer fällt auf die manuell hinterlegte URL zurück — es bricht nichts.
 */
class LegalUrlResolver
{
    public function __construct(
        private readonly RouteRepositoryInterface $routeRepository,
        private readonly RouteGeneratorInterface $routeGenerator,
    ) {
    }

    /**
     * @param list<string> $locales Fallback-Kette der Sprachen, höchste Priorität zuerst
     */
    public function resolvePageUrl(?string $uuid, array $locales, string $webspaceKey): ?string
    {
        if (null === $uuid || '' === $uuid) {
            return null;
        }

        foreach ($locales as $locale) {
            $url = $this->resolveInLocale($uuid, $locale, $webspaceKey);
            if (null !== $url) {
                return $url;
            }
        }

        return null;
    }

    private function resolveInLocale(string $uuid, string $locale, string $webspaceKey): ?string
    {
        try {
            $route = $this->routeRepository->findOneBy([
                'resourceKey' => PageInterface::RESOURCE_KEY,
                'resourceId' => $uuid,
                'locale' => $locale,
            ]);
        } catch (\Throwable) {
            // Route table not available (yet), e.g. during the setup
            return null;
        }

        // History entries point to old slugs and are no valid link targets
        if (null === $route || $route->isHistory()) {
            return null;
        }

        try {
            return $this->routeGenerator->generate($route->getSlug(), $locale, $webspaceKey);
        } catch (\Throwable) {
            return null;
        }
    }
}
