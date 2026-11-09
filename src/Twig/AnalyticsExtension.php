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

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;

/**
 * Hilfsfunktionen der consent-aware Analytics-Templates: Kategorie je Sulu-Analytics-Typ, JSON-Datenblock
 * für die Dienste, die das Frontend-Script nach der Zustimmung lädt, und das Umschreiben von
 * Script-Tags in eigenen Inhalten.
 */
final class AnalyticsExtension extends AbstractExtension
{
    private const FALLBACK_CATEGORY = 'marketing';

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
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
            new TwigFunction('wsc_analytics_category', $this->getCategory(...)),
            new TwigFunction('wsc_analytics_data', $this->renderDataBlock(...), ['is_safe' => ['html']]),
            new TwigFunction('wsc_analytics_custom', $this->renderCustomContent(...), ['is_safe' => ['html']]),
        ];
    }

    /**
     * Consent-Kategorie eines Sulu-Analytics-Typs; unbekannte Typen laufen unter "marketing".
     */
    public function getCategory(string $type): string
    {
        $analytics = \is_array($this->config['analytics'] ?? null) ? $this->config['analytics'] : [];
        $mapping = \is_array($analytics['consent_mapping'] ?? null) ? $analytics['consent_mapping'] : [];
        $category = $mapping[$type] ?? Configuration::DEFAULT_ANALYTICS_MAPPING[$type] ?? null;

        return \is_string($category) && '' !== $category ? $category : self::FALLBACK_CATEGORY;
    }

    /**
     * Rendert die Zugangsdaten eines Dienstes (Container-ID, Matomo-URL) als JSON-Datenblock. Der Block
     * ist kein ausführbares Script, braucht keine CSP-Ausnahme und hängt in Kopf und Körper; das
     * Frontend-Script lädt den Dienst erst, wenn die Kategorie akzeptiert ist.
     *
     * @param array<string, scalar|null> $data
     */
    public function renderDataBlock(string $type, array $data): string
    {
        // The hex flags keep "</script>" and quotes in values from breaking out of the block
        $json = \json_encode(
            $data,
            \JSON_THROW_ON_ERROR | \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_HEX_APOS | \JSON_HEX_QUOT,
        );

        return \sprintf(
            '<script type="application/json" data-wsc-analytics="%s" data-wsc-category="%s">%s</script>',
            \htmlspecialchars($type, \ENT_QUOTES),
            \htmlspecialchars($this->getCategory($type), \ENT_QUOTES),
            $json,
        );
    }

    /**
     * Eigener Inhalt aus der Sulu-Analytics-Verwaltung: Script-Tags werden an die Kategorie gebunden
     * (type="text/plain" mit data-category), damit sie erst nach der Zustimmung laufen. Datenblöcke wie
     * JSON-LD bleiben unverändert. Anderes HTML (etwa ein Zählpixel) wird 1:1 ausgegeben, dafür ist der
     * Typ nicht gedacht. Inline-Code im Inhalt braucht unter einer strengen CSP eine eigene Freigabe.
     */
    public function renderCustomContent(?string $html, string $type): string
    {
        $category = \htmlspecialchars($this->getCategory($type), \ENT_QUOTES);

        return (string) \preg_replace_callback(
            '/<script\b([^>]*)>/i',
            static function (array $match) use ($category): string {
                $attributes = $match[1];
                $existingType = [];
                if (\preg_match('/\stype\s*=\s*(?:"(?<double>[^"]*)"|\'(?<single>[^\']*)\'|(?<bare>\S+))/i', $attributes, $existingType) === 1) {
                    $value = \strtolower($existingType['double'] ?: ($existingType['single'] ?? '') ?: ($existingType['bare'] ?? ''));
                    if (\str_contains($value, 'json') || 'importmap' === $value || 'speculationrules' === $value) {
                        return $match[0];
                    }
                }

                $attributes = (string) \preg_replace(
                    '/\s(?:type|data-category)\s*=\s*(?:"[^"]*"|\'[^\']*\'|\S+)/i',
                    '',
                    $attributes,
                );

                return '<script type="text/plain" data-category="' . $category . '"' . $attributes . '>';
            },
            $html ?? '',
        );
    }
}
