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

namespace WSC\SuluOrestbidaCookieConsentBundle\Controller\Website;

use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use WSC\SuluOrestbidaCookieConsentBundle\Frontend\ConsentConfigBuilder;

/**
 * Website-Endpunkt für die Banner-Konfiguration als JSON.
 *
 * Webspace und Sprache kommen aus der Portal-URL (Route vom Typ "portal"), der Inhalt hängt
 * damit nur an der URL: öffentlich cachebar, ohne Vary auf Cookie oder Sprache. Redaktionelle
 * Änderungen sind nach spätestens MAX_AGE Sekunden sichtbar; per ETag antworten Browser und
 * Proxy danach mit 304, solange sich nichts geändert hat.
 */
final class ConsentConfigController
{
    public const MAX_AGE = 60;

    public function __construct(
        private readonly RequestAnalyzerInterface $requestAnalyzer,
        private readonly ConsentConfigBuilder $builder,
    ) {
    }

    public function configAction(Request $request): Response
    {
        $webspace = $this->requestAnalyzer->getWebspace();
        $locale = $this->requestAnalyzer->getCurrentLocalization()?->getLocale();

        $data = null === $webspace || null === $locale
            ? ['enabled' => false]
            : $this->builder->build(
                $webspace->getKey(),
                $locale,
                $webspace->getDefaultLocalization()->getLocale(),
            );

        $response = new JsonResponse($data);
        $response->setPublic();
        $response->setMaxAge(self::MAX_AGE);
        $response->setSharedMaxAge(self::MAX_AGE);
        $response->setEtag(\hash('xxh128', (string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
