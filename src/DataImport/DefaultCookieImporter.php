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
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItem;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItemTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieTranslation;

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
            $categoryKey = $this->string($cookieData, 'category');
            $categories[$categoryKey] ??= $this->findCategory($categoryKey);

            $this->entityManager->persist($this->buildCookie($cookieData, $categories[$categoryKey]));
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

    /**
     * @param array<mixed> $data
     */
    private function buildCookie(array $data, CategoryInterface $category): Cookie
    {
        $cookie = new Cookie($category, $this->string($data, 'technicalName'));
        $cookie->setActive((bool) ($data['active'] ?? true));
        $cookie->setPosition($this->int($data, 'position'));
        $cookie->setRegexPattern($this->nullableString($data, 'regexPattern'));
        $cookie->setType($this->nullableString($data, 'type'));
        $cookie->setScriptUrl($this->nullableString($data, 'scriptUrl'));
        $cookie->setCookieDuration($this->nullableString($data, 'cookieDuration'));

        foreach ($this->translations($data) as $locale => $translationData) {
            $translation = new CookieTranslation($cookie, $locale, $this->string($translationData, 'title'));
            $translation->setDescription($this->nullableString($translationData, 'description'));
            $translation->setProvider($this->nullableString($translationData, 'provider'));
            $translation->setLegalBasis($this->nullableString($translationData, 'legalBasis'));
            $translation->setProcessingLocation($this->nullableString($translationData, 'processingLocation'));
            $translation->setPrivacyPolicyUrl($this->nullableString($translationData, 'privacyPolicyUrl'));
            $translation->setCollectedData($this->nullableString($translationData, 'collectedData'));
            $translation->setPurpose($this->nullableString($translationData, 'purpose'));
            $cookie->addTranslation($translation);
        }

        $items = \is_array($data['items'] ?? null) ? $data['items'] : [];
        foreach ($items as $itemData) {
            if (!\is_array($itemData)) {
                continue;
            }

            $item = new CookieItem($cookie, $this->string($itemData, 'name'));
            $item->setPosition($this->int($itemData, 'position'));

            foreach ($this->translations($itemData) as $locale => $translationData) {
                $translation = new CookieItemTranslation($item, $locale);
                $translation->setDuration($this->nullableString($translationData, 'duration'));
                $translation->setDescription($this->nullableString($translationData, 'description'));
                $item->addTranslation($translation);
            }

            $cookie->addItem($item);
        }

        return $cookie;
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<string, array<mixed>>
     */
    private function translations(array $data): array
    {
        $translations = [];
        foreach (\is_array($data['translations'] ?? null) ? $data['translations'] : [] as $locale => $translation) {
            if (\is_string($locale) && \is_array($translation)) {
                $translations[$locale] = $translation;
            }
        }

        return $translations;
    }

    /**
     * @param array<mixed> $data
     */
    private function string(array $data, string $key): string
    {
        $value = $this->nullableString($data, $key);
        if (null === $value) {
            throw new \RuntimeException(\sprintf('Default cookie data: field "%s" is missing.', $key));
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     */
    private function nullableString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return \is_string($value) && '' !== $value ? $value : null;
    }

    /**
     * @param array<mixed> $data
     */
    private function int(array $data, string $key): int
    {
        $value = $data[$key] ?? 0;

        return \is_int($value) ? $value : 0;
    }
}
