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

use Sulu\Bundle\CategoryBundle\Entity\CategoryInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItem;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItemTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieTranslation;

/**
 * Übersetzt Cookies zwischen Entity und Austauschformat (Standard-Datensatz, Export, Import).
 *
 * Die Kategorie steht im Format nur als Key; aufgelöst wird sie vom Aufrufer. Eingaben
 * werden vorher geprüft, fehlende Pflichtfelder lösen eine \UnexpectedValueException aus.
 */
final class CookieDataMapper
{
    private const TRANSLATED_FIELDS = [
        'description',
        'provider',
        'legalBasis',
        'processingLocation',
        'privacyPolicyUrl',
        'collectedData',
        'purpose',
    ];

    /**
     * @return array<string, mixed>
     */
    public function toArray(Cookie $cookie): array
    {
        $translations = [];
        foreach ($cookie->getTranslations() as $translation) {
            $translations[$translation->getLocale()] = [
                'title' => $translation->getTitle(),
                'description' => $translation->getDescription(),
                'provider' => $translation->getProvider(),
                'legalBasis' => $translation->getLegalBasis(),
                'processingLocation' => $translation->getProcessingLocation(),
                'privacyPolicyUrl' => $translation->getPrivacyPolicyUrl(),
                'collectedData' => $translation->getCollectedData(),
                'purpose' => $translation->getPurpose(),
            ];
        }
        \ksort($translations);

        $items = [];
        foreach ($cookie->getItems() as $item) {
            $itemTranslations = [];
            foreach ($item->getTranslations() as $translation) {
                $itemTranslations[$translation->getLocale()] = [
                    'duration' => $translation->getDuration(),
                    'description' => $translation->getDescription(),
                ];
            }
            \ksort($itemTranslations);

            $items[] = [
                'name' => $item->getName(),
                'position' => $item->getPosition(),
                'translations' => $itemTranslations,
            ];
        }
        \usort($items, static fn (array $a, array $b): int => [$a['position'], $a['name']] <=> [$b['position'], $b['name']]);

        $webspaces = [];
        foreach ($cookie->getWebspaces() as $webspace) {
            $webspaces[] = $webspace->getWebspaceKey();
        }
        \sort($webspaces);

        return [
            'technicalName' => $cookie->getTechnicalName(),
            'category' => (string) $cookie->getCategory()->getKey(),
            'active' => $cookie->isActive(),
            'position' => $cookie->getPosition(),
            'regexPattern' => $cookie->getRegexPattern(),
            'type' => $cookie->getType(),
            'scriptUrl' => $cookie->getScriptUrl(),
            'cookieDuration' => $cookie->getCookieDuration(),
            'webspaces' => $webspaces,
            'translations' => $translations,
            'items' => $items,
        ];
    }

    /**
     * Baut einen neuen Cookie aus dem Austauschformat.
     *
     * @param array<mixed> $data
     */
    public function fromArray(array $data, CategoryInterface $category): Cookie
    {
        $cookie = new Cookie($category, $this->string($data, 'technicalName'));
        $cookie->setActive(\is_bool($data['active'] ?? null) ? $data['active'] : true);
        $cookie->setPosition($this->int($data, 'position'));
        $cookie->setRegexPattern($this->nullableString($data, 'regexPattern'));
        $cookie->setType($this->nullableString($data, 'type'));
        $cookie->setScriptUrl($this->nullableString($data, 'scriptUrl'));
        $cookie->setCookieDuration($this->nullableString($data, 'cookieDuration'));

        foreach ($this->translations($data) as $locale => $translationData) {
            $translation = new CookieTranslation($cookie, $locale, $this->string($translationData, 'title'));
            foreach (self::TRANSLATED_FIELDS as $field) {
                $translation->{'set' . \ucfirst($field)}($this->nullableString($translationData, $field));
            }
            $cookie->addTranslation($translation);
        }

        foreach ($this->list($data, 'items') as $itemData) {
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

        foreach (\array_unique(\array_filter($this->list($data, 'webspaces'), 'is_string')) as $webspaceKey) {
            if ('' !== $webspaceKey) {
                $cookie->assignToWebspace($webspaceKey);
            }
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
     *
     * @return array<mixed>
     */
    private function list(array $data, string $key): array
    {
        return \is_array($data[$key] ?? null) ? $data[$key] : [];
    }

    /**
     * @param array<mixed> $data
     */
    private function string(array $data, string $key): string
    {
        return $this->nullableString($data, $key)
            ?? throw new \UnexpectedValueException(\sprintf('Field "%s" is missing.', $key));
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
