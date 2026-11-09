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
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use WSC\SuluOrestbidaCookieConsentBundle\Frontend\ThemeCssRenderer;
use WSC\SuluOrestbidaCookieConsentBundle\Service\WebspaceConsentSettingsResolver;

/**
 * Liefert das Theme-CSS des Webspace als eigene Datei. Cache wie beim Konfigurations-Endpunkt:
 * öffentlich, MAX_AGE Sekunden, danach ETag/304.
 */
final class ConsentThemeController
{
    public function __construct(
        private readonly RequestAnalyzerInterface $requestAnalyzer,
        private readonly WebspaceConsentSettingsResolver $settingsResolver,
        private readonly ThemeCssRenderer $renderer,
    ) {
    }

    public function cssAction(Request $request): Response
    {
        $settings = $this->settingsResolver->resolve($this->requestAnalyzer->getWebspace()?->getKey() ?? '');

        $response = new Response($this->renderer->render($settings));
        $response->headers->set('Content-Type', 'text/css; charset=utf-8');
        $response->setPublic();
        $response->setMaxAge(ConsentConfigController::MAX_AGE);
        $response->setSharedMaxAge(ConsentConfigController::MAX_AGE);
        $response->setEtag(\hash('xxh128', (string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
