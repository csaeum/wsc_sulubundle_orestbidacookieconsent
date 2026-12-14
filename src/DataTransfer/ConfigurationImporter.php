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
use Sulu\Bundle\CategoryBundle\Entity\CategoryInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\WebspaceConsentSettings;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\ConfigurationNotEmptyException;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\InvalidConfigurationFileException;
use WSC\SuluOrestbidaCookieConsentBundle\Service\WebspaceConsentSettingsResolver;

/**
 * Importiert eine exportierte Consent-Konfiguration in eine leere Installation.
 *
 * Sind bereits Cookies oder Webspace-Einstellungen vorhanden, wird der Import abgelehnt —
 * gepflegte Daten werden nie überschrieben. Die Datei wird vollständig geprüft, bevor
 * geschrieben wird; geschrieben wird in einer Transaktion.
 */
class ConfigurationImporter
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CookieDataMapper $mapper,
        private readonly WebspaceConsentSettingsResolver $settingsResolver,
    ) {
    }

    /**
     * @return array{cookies: int, webspaces: int}
     *
     * @throws InvalidConfigurationFileException
     * @throws ConfigurationNotEmptyException
     */
    public function importJson(string $json): array
    {
        $data = $this->parseAndValidate($json);

        if ($this->entityManager->getRepository(Cookie::class)->count([]) > 0
            || $this->entityManager->getRepository(WebspaceConsentSettings::class)->count([]) > 0
        ) {
            throw new ConfigurationNotEmptyException();
        }

        $categories = [];
        foreach ($data['cookies'] as $cookieData) {
            $key = $cookieData['category'];
            $categories[$key] ??= $this->findCategory($key);
        }

        $this->entityManager->wrapInTransaction(function () use ($data, $categories): void {
            foreach ($data['cookies'] as $cookieData) {
                $this->entityManager->persist($this->mapper->fromArray($cookieData, $categories[$cookieData['category']]));
            }

            foreach ($data['webspaceSettings'] as $webspaceKey => $settings) {
                $this->entityManager->persist(new WebspaceConsentSettings(
                    $webspaceKey,
                    $this->settingsResolver->normalize($settings),
                ));
            }
        });

        return ['cookies' => \count($data['cookies']), 'webspaces' => \count($data['webspaceSettings'])];
    }

    private function findCategory(string $key): CategoryInterface
    {
        $category = $this->entityManager->getRepository(CategoryInterface::class)->findOneBy(['key' => $key]);
        if (!$category instanceof CategoryInterface) {
            throw new InvalidConfigurationFileException(\sprintf(
                'Consent category "%s" does not exist in this installation.',
                $key,
            ));
        }

        return $category;
    }

    /**
     * @return array{cookies: list<array{technicalName: string, category: string}&array<string, mixed>>, webspaceSettings: array<string, array<mixed>>}
     */
    private function parseAndValidate(string $json): array
    {
        try {
            $data = \json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new InvalidConfigurationFileException('The file is not valid JSON.', 0, $exception);
        }

        if (!\is_array($data) || !\is_string($data['version'] ?? null) || !\is_array($data['cookies'] ?? null)) {
            throw new InvalidConfigurationFileException('The file is no consent configuration export ("version" or "cookies" missing).');
        }

        $cookies = [];
        $names = [];
        foreach (\array_values($data['cookies']) as $index => $cookie) {
            $label = \sprintf('Cookie %d', $index + 1);
            if (!\is_array($cookie) || !\is_string($cookie['technicalName'] ?? null) || '' === $cookie['technicalName']) {
                throw new InvalidConfigurationFileException($label . ' has no "technicalName".');
            }

            $name = $cookie['technicalName'];
            $label = \sprintf('Cookie "%s"', $name);
            if (isset($names[$name])) {
                throw new InvalidConfigurationFileException($label . ' exists twice.');
            }
            $names[$name] = true;

            if (!\is_string($cookie['category'] ?? null) || '' === $cookie['category']) {
                throw new InvalidConfigurationFileException($label . ' has no "category".');
            }

            $translations = $cookie['translations'] ?? null;
            if (!\is_array($translations) || [] === $translations) {
                throw new InvalidConfigurationFileException($label . ' has no translations.');
            }
            foreach ($translations as $locale => $translation) {
                if (!\is_array($translation) || !\is_string($translation['title'] ?? null) || '' === $translation['title']) {
                    throw new InvalidConfigurationFileException(\sprintf('%s: translation "%s" has no "title".', $label, $locale));
                }
            }

            $itemNames = [];
            foreach (\is_array($cookie['items'] ?? null) ? $cookie['items'] : [] as $item) {
                if (!\is_array($item) || !\is_string($item['name'] ?? null) || '' === $item['name']) {
                    throw new InvalidConfigurationFileException($label . ' has an item without "name".');
                }
                if (isset($itemNames[$item['name']])) {
                    throw new InvalidConfigurationFileException(\sprintf('%s: item "%s" exists twice.', $label, $item['name']));
                }
                $itemNames[$item['name']] = true;
            }

            /** @var array{technicalName: string, category: string}&array<string, mixed> $cookie */
            $cookies[] = $cookie;
        }

        $webspaceSettings = [];
        foreach (\is_array($data['webspaceSettings'] ?? null) ? $data['webspaceSettings'] : [] as $webspaceKey => $settings) {
            if (!\is_string($webspaceKey) || !\is_array($settings)) {
                throw new InvalidConfigurationFileException('"webspaceSettings" must map webspace keys to settings.');
            }
            $webspaceSettings[$webspaceKey] = $settings;
        }

        return ['cookies' => $cookies, 'webspaceSettings' => $webspaceSettings];
    }
}
