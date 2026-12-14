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
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;
use WSC\SuluOrestbidaCookieConsentBundle\Frontend\AssetUrlGenerator;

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

    public const IFRAME_TITLE_KEY = 'wsc.consent.iframePlaceholder.title';

    public const IFRAME_BUTTON_KEY = 'wsc.consent.iframePlaceholder.button';

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly Environment $twig,
        private readonly RouterInterface $router,
        private readonly RequestAnalyzerInterface $requestAnalyzer,
        private readonly AssetUrlGenerator $assetUrls,
        private readonly TranslatorInterface $translator,
        #[Autowire(param: 'wsc_sulu_orestbida_cookie_consent.config')]
        private readonly array $config = [],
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
            new TwigFunction('wsc_consent_script', $this->renderConsentScript(...), ['is_safe' => ['html']]),
            new TwigFunction('wsc_consent_iframe', $this->renderConsentIframe(...), ['is_safe' => ['html']]),
        ];
    }

    public function renderCookieConsent(): string
    {
        $tailwindServices = $this->getTailwindThemeServices();

        return $this->twig->render('@WSCSuluOrestbidaCookieConsent/cookie-consent.html.twig', [
            'configUrl' => $this->generatePortalUrl(self::CONFIG_ROUTE),
            'themeCssUrl' => $this->generatePortalUrl(self::THEME_ROUTE),
            'tailwindThemeServices' => null === $tailwindServices ? null : \json_encode($tailwindServices, \JSON_THROW_ON_ERROR | \JSON_FORCE_OBJECT),
            'assets' => [
                'libraryCss' => $this->assetUrls->generate('cookieconsent.css'),
                'bundleCss' => $this->assetUrls->generate('wsc-cookie-consent.css'),
                'libraryJs' => $this->assetUrls->generate('cookieconsent.umd.js'),
                'apiJs' => $this->assetUrls->generate('wsc-consent-api.js'),
                'analyticsJs' => $this->assetUrls->generate('wsc-consent-analytics.js'),
                'iwAdapterJs' => $this->assetUrls->generate('wsc-consent-iw-adapter.js'),
                'bundleJs' => $this->assetUrls->generate('wsc-cookie-consent.js'),
            ],
        ]);
    }

    /**
     * Zuordnung Theme-Dienst → technischer Cookie-Name für den Adapter des Tailwind-Themes; eigene
     * Einträge ergänzen bzw. ersetzen die Standardwerte. null, wenn die Integration aus ist.
     *
     * @return array<string, string>|null
     */
    public function getTailwindThemeServices(): ?array
    {
        $integrations = \is_array($this->config['integrations'] ?? null) ? $this->config['integrations'] : [];
        $theme = \is_array($integrations['tailwind_theme'] ?? null) ? $integrations['tailwind_theme'] : [];
        if (true !== ($theme['enabled'] ?? false)) {
            return null;
        }

        $services = Configuration::DEFAULT_TAILWIND_THEME_SERVICES;
        foreach (\is_array($theme['services'] ?? null) ? $theme['services'] : [] as $key => $name) {
            if (\is_scalar($name)) {
                $services[(string) $key] = (string) $name;
            }
        }

        return $services;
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
            $this->escape($class),
            $this->escape($label),
        );
    }

    /**
     * Bindet ein eigenes Script des Themes an eine Consent-Kategorie (optional an einen Dienst).
     * Die Library führt Scripts mit type="text/plain" und data-category erst nach Zustimmung aus,
     * vorher bleibt das Script inaktiv — auch unter strenger CSP. Entweder $src (externes Script)
     * oder $content (Inline-Code) angeben.
     *
     * $content wird bewusst nicht escaped: Es ist JavaScript aus dem Theme (vertrauenswürdig) und
     * soll nach der Zustimmung ausgeführt werden. Eine strenge CSP ohne unsafe-inline erlaubt
     * Inline-Code nicht, dort immer $src nutzen.
     */
    public function renderConsentScript(
        string $category,
        ?string $src = null,
        ?string $content = null,
        ?string $service = null,
    ): string {
        $attributes = \sprintf('type="text/plain" data-category="%s"', $this->escape($category));
        if (null !== $service && '' !== $service) {
            $attributes .= \sprintf(' data-service="%s"', $this->escape($service));
        }
        if (null !== $src && '' !== $src) {
            $attributes .= \sprintf(' src="%s"', $this->escape($src));
        }

        return \sprintf('<script %s>%s</script>', $attributes, $content ?? '');
    }

    /**
     * Rendert statt eines Iframes einen Platzhalter mit Zustimmungs-Button. Das Script ersetzt
     * ihn durch den echten Iframe, sobald die Kategorie akzeptiert ist; der Button erteilt die
     * Zustimmung zu dieser Kategorie. Ohne JavaScript oder ohne Zustimmung wird nie etwas von
     * der Fremdseite geladen.
     */
    public function renderConsentIframe(string $src, string $category, ?string $title = null, int $height = 315): string
    {
        $locale = $this->requestAnalyzer->getCurrentLocalization()?->getLocale();

        return \sprintf(
            '<div class="wsc-consent-iframe" data-wsc-iframe-src="%s" data-wsc-iframe-category="%s"'
            . ' data-wsc-iframe-height="%d" data-wsc-iframe-title="%s">'
            . '<div class="wsc-consent-iframe__placeholder">'
            . '<p class="wsc-consent-iframe__text">%s</p>'
            . '<button type="button" class="wsc-consent-iframe__button">%s</button>'
            . '</div></div>',
            $this->escape($src),
            $this->escape($category),
            \max(0, $height),
            $this->escape($title ?? $src),
            $this->escape($this->translator->trans(self::IFRAME_TITLE_KEY, [], 'messages', $locale)),
            $this->escape($this->translator->trans(self::IFRAME_BUTTON_KEY, [], 'messages', $locale)),
        );
    }

    private function escape(string $value): string
    {
        return \htmlspecialchars($value, \ENT_QUOTES);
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
