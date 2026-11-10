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

namespace WSC\SuluOrestbidaCookieConsentBundle\Frontend;

use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Erzeugt die URLs der Frontend-Assets mit einem Inhalts-Hash als Versions-Parameter.
 *
 * Ändert sich eine Datei, ändert sich ihre URL und Browser laden sie neu; eine unveränderte Datei
 * behält ihre URL und bleibt im Browser-Cache. Die Hashes berechnet die Bundle-Extension einmal beim
 * Container-Build, nicht pro Request. Das funktioniert unabhängig von der Einstellung
 * framework.assets.version des Projekts.
 */
final class AssetUrlGenerator
{
    public const ASSET_DIR = 'bundles/wscsuluorestbidacookieconsent/cookieconsent/';

    /**
     * @param array<string, string> $versions Dateiname => Hash
     */
    public function __construct(
        private readonly Packages $packages,
        #[Autowire(param: 'wsc_sulu_orestbida_cookie_consent.asset_versions')]
        private readonly array $versions,
    ) {
    }

    /**
     * @param string $file Dateiname im Asset-Verzeichnis des Bundles, z. B. "wsc-cookie-consent.js"
     */
    public function generate(string $file): string
    {
        $url = $this->packages->getUrl(self::ASSET_DIR . $file);
        $version = $this->versions[$file] ?? null;
        if (null === $version || '' === $version) {
            return $url;
        }

        // The project may already add its own version parameter
        return $url . (\str_contains($url, '?') ? '&' : '?') . 'v=' . $version;
    }
}
