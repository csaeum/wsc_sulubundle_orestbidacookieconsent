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

use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;

/**
 * Twig-Funktion für das frühe Head-Script des Google Consent Mode v2.
 */
final class ConsentModeExtension extends AbstractExtension
{
    private const SCRIPT = 'bundles/wscsuluorestbidacookieconsent/cookieconsent/wsc-consent-mode.js';

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly Packages $packages,
        #[Autowire(param: 'wsc_sulu_orestbida_cookie_consent.config')]
        private readonly array $config,
    ) {
    }

    /**
     * @return list<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('wsc_consent_head', $this->renderHead(...), ['is_safe' => ['html']]),
        ];
    }

    /**
     * Synchrones Script-Tag (bewusst ohne defer/async) als erstes Element im <head>: Das Script setzt
     * "consent default" auf denied und spielt die gespeicherte Auswahl wiederkehrender Besucher als
     * "update" ein, bevor ein Container oder das erste Event läuft. Das Kategorie-Mapping reist als JSON im
     * Attribut data-mapping mit, es gibt keinen Inline-Code. Ist der Consent Mode ausgeschaltet, bleibt
     * die Ausgabe leer.
     */
    public function renderHead(): string
    {
        $consentMode = \is_array($this->config['consent_mode'] ?? null) ? $this->config['consent_mode'] : [];
        if (true !== ($consentMode['enabled'] ?? false)) {
            return '';
        }

        return \sprintf(
            '<script src="%s" data-mapping="%s"></script>',
            \htmlspecialchars($this->packages->getUrl(self::SCRIPT), \ENT_QUOTES),
            \htmlspecialchars(\json_encode($this->getMapping(), \JSON_THROW_ON_ERROR), \ENT_QUOTES),
        );
    }

    /**
     * Mapping Kategorie → Signale; eigene Einträge ersetzen den Default der jeweiligen Kategorie, alle
     * anderen Kategorien behalten ihren.
     *
     * @return array<string, list<string>>
     */
    public function getMapping(): array
    {
        $consentMode = \is_array($this->config['consent_mode'] ?? null) ? $this->config['consent_mode'] : [];
        $custom = \is_array($consentMode['mapping'] ?? null) ? $consentMode['mapping'] : [];

        /** @var array<string, list<string>> $mapping */
        $mapping = \array_replace(Configuration::DEFAULT_CONSENT_MODE_MAPPING, $custom);

        return $mapping;
    }
}
