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

namespace WSC\SuluOrestbidaCookieConsentBundle\Twig;

use Sulu\Component\Webspace\Analyzer\RequestAnalyzerInterface;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Twig-Funktion wsc_cookie_consent(): bindet den Banner ein (Stylesheets, Wurzel-Element mit
 * der Konfigurations-URL, Scripts mit defer). Gehört einmal ans Ende des body im Theme.
 */
final class CookieConsentExtension extends AbstractExtension
{
    public const CONFIG_ROUTE = 'wsc_sulu_orestbida_cookie_consent.website_config';

    public const THEME_ROUTE = 'wsc_sulu_orestbida_cookie_consent.website_theme';

    /**
     * Standardtext des Consent-Links (nur serverseitig genutzt, nicht Teil der Endpunkt-Texte).
     */
    public const LINK_LABEL_KEY = 'wsc.consent.preferencesButton.label';

    private const ASSET_DIR = 'bundles/wscsuluorestbidacookieconsent/cookieconsent/';

    public function __construct(
        private readonly Environment $twig,
        private readonly RouterInterface $router,
        private readonly RequestAnalyzerInterface $requestAnalyzer,
        private readonly Packages $packages,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('wsc_cookie_consent', $this->renderCookieConsent(...), ['is_safe' => ['html']]),
            new TwigFunction('wsc_cookie_consent_link', $this->renderConsentLink(...), ['is_safe' => ['html']]),
        ];
    }

    public function renderCookieConsent(): string
    {
        return $this->twig->render('@WSCSuluOrestbidaCookieConsent/cookie-consent.html.twig', [
            'configUrl' => $this->generatePortalUrl(self::CONFIG_ROUTE),
            'themeCssUrl' => $this->generatePortalUrl(self::THEME_ROUTE),
            'assets' => [
                'libraryCss' => $this->packages->getUrl(self::ASSET_DIR . 'cookieconsent.css'),
                'bundleCss' => $this->packages->getUrl(self::ASSET_DIR . 'wsc-cookie-consent.css'),
                'libraryJs' => $this->packages->getUrl(self::ASSET_DIR . 'cookieconsent.umd.js'),
                'bundleJs' => $this->packages->getUrl(self::ASSET_DIR . 'wsc-cookie-consent.js'),
            ],
        ]);
    }

    /**
     * Link für beliebige Stellen im Theme (typisch: Footer), der den Einstellungsdialog öffnet.
     * Die Library bindet beim Start alle Elemente mit data-cc="show-preferencesModal" (inklusive
     * preventDefault), das Script braucht dafür keinen eigenen Code. Ohne Label erscheint der
     * übersetzte Standardtext.
     */
    public function renderConsentLink(?string $label = null, string $class = 'wsc-consent-preferences-link'): string
    {
        $label ??= $this->translator->trans(
            self::LINK_LABEL_KEY,
            [],
            'messages',
            $this->requestAnalyzer->getCurrentLocalization()?->getLocale(),
        );

        return \sprintf(
            '<a href="#" class="%s" data-cc="show-preferencesModal">%s</a>',
            \htmlspecialchars($class, \ENT_QUOTES),
            \htmlspecialchars($label, \ENT_QUOTES),
        );
    }

    /**
     * Portal-Routen tragen das Sprachpräfix der aktuellen URL (z. B. "de/") als Parameter.
     */
    private function generatePortalUrl(string $route): string
    {
        $parameters = [];
        if (\str_contains($this->router->getRouteCollection()->get($route)?->getPath() ?? '', '{prefix}')) {
            $parameters['prefix'] = $this->requestAnalyzer->getPortalInformation()?->getPrefix() ?? '';
        }

        return $this->router->generate($route, $parameters);
    }
}
