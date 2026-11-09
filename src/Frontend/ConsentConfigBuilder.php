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

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItemTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieRepository;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Service\LegalUrlResolver;
use WSC\SuluOrestbidaCookieConsentBundle\Service\WebspaceConsentSettingsResolver;

/**
 * Baut die Banner-Konfiguration für einen Webspace in einer Sprache: Darstellung aus den
 * Webspace-Einstellungen, Kategorien und Cookies (Default-Deny) samt Übersetzungen und die
 * UI-Texte. Reine Daten, kein JavaScript — das Frontend-Script setzt daraus die
 * CookieConsent-Konfiguration zusammen (CSP-konform).
 *
 * Sprach-Fallback: angefragte Locale → Sprachteil → Webspace-Standard → Sprachteil des
 * Standards → erste vorhandene Übersetzung.
 */
class ConsentConfigBuilder
{
    public const NECESSARY_CATEGORY = 'necessary';

    /**
     * Banner-Texte, die das Frontend braucht (Übersetzungsschlüssel ohne Präfix wsc.consent.).
     */
    public const TRANSLATION_KEYS = [
        'consentModal.title',
        'consentModal.description',
        'consentModal.acceptAll',
        'consentModal.acceptNecessary',
        'consentModal.showPreferences',
        'preferencesModal.title',
        'preferencesModal.acceptAll',
        'preferencesModal.acceptNecessary',
        'preferencesModal.savePreferences',
        'preferencesModal.close',
        'preferencesModal.sectionWelcome.title',
        'preferencesModal.sectionWelcome.description',
        'preferencesModal.sectionMore.title',
        'preferencesModal.sectionMore.description',
        'footer.privacy',
        'footer.imprint',
        'preferencesButton.ariaLabel',
        'service.provider',
        'service.dataCollected',
        'service.dataPurpose',
        'service.legalBasis',
        'service.processingLocation',
        'service.privacyPolicy',
        'service.moreInfo',
        'service.cookieTable',
        'service.tableName',
        'service.tableLifetime',
        'service.tableDescription',
        'legalBasis.consent',
        'legalBasis.legitimate_interest',
        'legalBasis.contract',
        'legalBasis.legal_obligation',
        'location.eu',
        'location.germany',
        'location.usa',
        'location.worldwide',
    ];

    /**
     * Einstellungen, die unverändert an das Frontend gehen.
     */
    private const FRONTEND_SETTINGS = [
        'position',
        'layout',
        'theme',
        'revision',
        'autoClearCookies',
        'hideFromBots',
        'manageScriptTags',
        'flipButtons',
        'equalWeightButtons',
        'disablePageInteraction',
        'settingsButtonEnabled',
        'settingsButtonPosition',
        'settingsButtonIcon',
    ];

    /**
     * Eigene Button-Texte aus dem Webspace-Tab, die den Standardtext ersetzen.
     */
    private const TEXT_OVERRIDES = [
        'acceptAllText' => ['consentModal.acceptAll', 'preferencesModal.acceptAll'],
        'acceptNecessaryText' => ['consentModal.acceptNecessary', 'preferencesModal.acceptNecessary'],
        'showPreferencesText' => ['consentModal.showPreferences'],
        'savePreferencesText' => ['preferencesModal.savePreferences'],
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly WebspaceConsentSettingsResolver $settingsResolver,
        private readonly TranslatorInterface $translator,
        private readonly LegalUrlResolver $legalUrlResolver,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function build(string $webspaceKey, string $locale, string $defaultLocale): array
    {
        $settings = $this->settingsResolver->resolve($webspaceKey);
        if (true !== $settings['enabled']) {
            return ['enabled' => false];
        }

        $locales = self::localeCandidates($locale, $defaultLocale);
        /** @var CookieRepository $repository */
        $repository = $this->entityManager->getRepository(Cookie::class);
        $groupedCookies = $repository->findActiveGroupedByCategory($webspaceKey);

        return [
            'enabled' => true,
            'locale' => self::language($locale),
            'config' => \array_intersect_key($settings, \array_flip(self::FRONTEND_SETTINGS)),
            'categories' => $this->buildCategories($groupedCookies, $locales),
            'cookies' => $this->buildCookies($groupedCookies, $locales),
            'translations' => $this->buildTranslations($locale, $settings),
            'legalUrls' => [
                'privacy' => $this->legalUrl($settings['privacyPageUuid'], $settings['privacyUrl'], $locales, $webspaceKey),
                'imprint' => $this->legalUrl($settings['imprintPageUuid'], $settings['imprintUrl'], $locales, $webspaceKey),
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function localeCandidates(string $locale, string $defaultLocale): array
    {
        return \array_values(\array_unique(\array_filter([
            $locale,
            self::language($locale),
            $defaultLocale,
            self::language($defaultLocale),
        ], static fn (string $value): bool => '' !== $value)));
    }

    /**
     * @param array<string, list<Cookie>> $groupedCookies
     * @param list<string>                $locales
     *
     * @return list<array{key: string, title: string, description: ?string, readOnly: bool}>
     */
    private function buildCategories(array $groupedCookies, array $locales): array
    {
        $categories = [];
        foreach ($groupedCookies as $key => $cookies) {
            $category = $cookies[0]->getCategory();

            $translation = null;
            foreach ([...$locales, $category->getDefaultLocale()] as $candidate) {
                $translation = $category->findTranslationByLocale($candidate);
                if (null !== $translation) {
                    break;
                }
            }

            $categories[] = [
                'key' => $key,
                'title' => $translation?->getTranslation() ?? $key,
                'description' => $translation?->getDescription(),
                'readOnly' => self::NECESSARY_CATEGORY === $key,
            ];
        }

        return $categories;
    }

    /**
     * @param array<string, list<Cookie>> $groupedCookies
     * @param list<string>                $locales
     *
     * @return list<array<string, mixed>>
     */
    private function buildCookies(array $groupedCookies, array $locales): array
    {
        $result = [];
        foreach ($groupedCookies as $key => $cookies) {
            foreach ($cookies as $cookie) {
                /** @var CookieTranslation|null $translation */
                $translation = self::findTranslation(\array_values($cookie->getTranslations()->toArray()), $locales);

                $items = [];
                foreach ($cookie->getItems() as $item) {
                    /** @var CookieItemTranslation|null $itemTranslation */
                    $itemTranslation = self::findTranslation(\array_values($item->getTranslations()->toArray()), $locales);
                    $items[] = [
                        'name' => $item->getName(),
                        'duration' => $itemTranslation?->getDuration(),
                        'description' => $itemTranslation?->getDescription(),
                    ];
                }

                $result[] = [
                    'technicalName' => $cookie->getTechnicalName(),
                    'category' => $key,
                    'title' => $translation?->getTitle() ?? $cookie->getTechnicalName(),
                    'description' => $translation?->getDescription(),
                    'provider' => $translation?->getProvider(),
                    'collectedData' => $translation?->getCollectedData(),
                    'purpose' => $translation?->getPurpose(),
                    'legalBasis' => $translation?->getLegalBasis(),
                    'processingLocation' => $translation?->getProcessingLocation(),
                    'privacyPolicyUrl' => $translation?->getPrivacyPolicyUrl(),
                    'scriptUrl' => $cookie->getScriptUrl(),
                    'items' => $items,
                ];
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $settings
     *
     * @return array<string, string>
     */
    private function buildTranslations(string $locale, array $settings): array
    {
        $texts = [];
        foreach (self::TRANSLATION_KEYS as $key) {
            $texts[$key] = $this->translator->trans('wsc.consent.' . $key, [], 'messages', $locale);
        }

        foreach (self::TEXT_OVERRIDES as $setting => $keys) {
            $override = $settings[$setting] ?? '';
            if (\is_string($override) && '' !== $override) {
                foreach ($keys as $key) {
                    $texts[$key] = $override;
                }
            }
        }

        return $texts;
    }

    /**
     * @template T of CookieTranslation|CookieItemTranslation
     *
     * @param list<T>      $translations
     * @param list<string> $locales
     *
     * @return T|null
     */
    private static function findTranslation(array $translations, array $locales): ?object
    {
        foreach ($locales as $locale) {
            foreach ($translations as $translation) {
                if ($translation->getLocale() === $locale) {
                    return $translation;
                }
            }
        }

        return $translations[0] ?? null;
    }

    private static function language(string $locale): string
    {
        return \explode('_', \str_replace('-', '_', $locale))[0];
    }

    /**
     * The selected Sulu page wins, the manually entered URL is the fallback (page missing, deleted
     * or without route in every language of the chain).
     *
     * @param list<string> $locales
     */
    private function legalUrl(mixed $pageUuid, mixed $manualUrl, array $locales, string $webspaceKey): ?string
    {
        return $this->legalUrlResolver->resolvePageUrl(self::nonEmpty($pageUuid), $locales, $webspaceKey)
            ?? self::nonEmpty($manualUrl);
    }

    private static function nonEmpty(mixed $value): ?string
    {
        return \is_string($value) && '' !== $value ? $value : null;
    }
}
