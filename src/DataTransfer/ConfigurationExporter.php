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

namespace WSC\SuluOrestbidaCookieConsentBundle\DataTransfer;

use Doctrine\ORM\EntityManagerInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\WebspaceConsentSettings;

/**
 * Exportiert die Consent-Konfiguration: alle Cookies (mit Übersetzungen, Items und
 * Webspace-Zuordnung) und die gespeicherten Einstellungen pro Webspace.
 *
 * Kategorien stehen nur als Key im Export, sie kommen in jeder Installation aus der
 * Migration. Die Reihenfolge ist stabil, damit Exporte vergleichbar sind.
 */
class ConfigurationExporter
{
    public const FORMAT_VERSION = '2.0';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CookieDataMapper $mapper,
    ) {
    }

    /**
     * @return array{version: string, cookies: list<array<string, mixed>>, webspaceSettings: array<string, array<string, bool|int|string>>}
     */
    public function export(): array
    {
        /** @var list<Cookie> $cookies */
        $cookies = $this->entityManager->getRepository(Cookie::class)
            ->createQueryBuilder('cookie')
            ->orderBy('cookie.technicalName', 'ASC')
            ->getQuery()
            ->getResult();

        $webspaceSettings = [];
        foreach ($this->entityManager->getRepository(WebspaceConsentSettings::class)->findBy([], ['webspaceKey' => 'ASC']) as $settings) {
            $webspaceSettings[$settings->getWebspaceKey()] = $settings->getSettings();
        }

        return [
            'version' => self::FORMAT_VERSION,
            'cookies' => \array_map($this->mapper->toArray(...), $cookies),
            'webspaceSettings' => $webspaceSettings,
        ];
    }

    public function exportToJson(): string
    {
        return \json_encode(
            $this->export(),
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR,
        ) . "\n";
    }
}
