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

namespace WSC\SuluOrestbidaCookieConsentBundle\DataImport;

use Doctrine\ORM\EntityManagerInterface;
use Sulu\Bundle\CategoryBundle\Entity\CategoryInterface;
use WSC\SuluOrestbidaCookieConsentBundle\DataTransfer\CookieDataMapper;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;

/**
 * Spielt den mitgelieferten Grundstock an Cookies ein (Resources/data/default-cookies.json).
 *
 * Der Import läuft nur bei leerer Cookie-Tabelle, gepflegte Daten werden nie überschrieben.
 * Die Kategorien kommen aus der Migration und werden ausschließlich über ihren Key
 * aufgelöst. Importierte Cookies sind keinem Webspace zugeordnet (Default-Deny), sie werden
 * im Webspace-Tab „Cookie Consent" ausgewählt.
 */
class DefaultCookieImporter
{
    public const DEFAULT_DATA_FILE = __DIR__ . '/../Resources/data/default-cookies.json';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly string $dataFile = self::DEFAULT_DATA_FILE,
        private readonly CookieDataMapper $mapper = new CookieDataMapper(),
    ) {
    }

    /**
     * @return array{cookies: int, skipped: bool} skipped ist true, wenn bereits Cookies existieren
     */
    public function import(): array
    {
        if ($this->entityManager->getRepository(Cookie::class)->count([]) > 0) {
            return ['cookies' => 0, 'skipped' => true];
        }

        $cookies = $this->loadCookies();
        $categories = [];

        foreach ($cookies as $cookieData) {
            $categoryKey = \is_string($cookieData['category'] ?? null) ? $cookieData['category'] : '';
            $categories[$categoryKey] ??= $this->findCategory($categoryKey);

            try {
                $cookie = $this->mapper->fromArray($cookieData, $categories[$categoryKey]);
            } catch (\UnexpectedValueException $exception) {
                throw new \RuntimeException('Default cookie data: ' . $exception->getMessage(), 0, $exception);
            }
            $this->entityManager->persist($cookie);
        }

        $this->entityManager->flush();

        return ['cookies' => \count($cookies), 'skipped' => false];
    }

    /**
     * @return list<array<mixed>>
     */
    private function loadCookies(): array
    {
        $content = @\file_get_contents($this->dataFile);
        if (false === $content) {
            throw new \RuntimeException(\sprintf('Default cookie file "%s" could not be read.', $this->dataFile));
        }

        try {
            $data = \json_decode($content, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \RuntimeException(\sprintf('Default cookie file "%s" is not valid JSON.', $this->dataFile), 0, $exception);
        }

        if (!\is_array($data) || !\is_array($data['cookies'] ?? null)) {
            throw new \RuntimeException(\sprintf('Default cookie file "%s" has no "cookies" list.', $this->dataFile));
        }

        return \array_values(\array_filter($data['cookies'], 'is_array'));
    }

    private function findCategory(string $key): CategoryInterface
    {
        $category = $this->entityManager->getRepository(CategoryInterface::class)->findOneBy(['key' => $key]);
        if (!$category instanceof CategoryInterface) {
            throw new \RuntimeException(\sprintf(
                'Consent category "%s" is missing, run the doctrine migrations of the bundle first.',
                $key,
            ));
        }

        return $category;
    }
}
