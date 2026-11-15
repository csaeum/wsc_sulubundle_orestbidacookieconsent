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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\DataImport;

use WSC\SuluOrestbidaCookieConsentBundle\DataImport\DefaultCookieImporter;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItem;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieWebspace;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\OrmTestCase;

/**
 * Prüft den Import des Standard-Datensatzes und den Datensatz selbst.
 */
final class DefaultCookieImporterTest extends OrmTestCase
{
    public function testImportOnEmptyTableCreatesAllCookies(): void
    {
        $this->createConsentCategories();

        $result = (new DefaultCookieImporter($this->entityManager))->import();

        $expected = \count($this->loadDataFile()['cookies']);
        self::assertSame(['cookies' => $expected, 'skipped' => false], $result);

        $this->entityManager->clear();
        $cookie = $this->entityManager->getRepository(Cookie::class)->findOneBy(['technicalName' => 'youtube-video']);
        self::assertInstanceOf(Cookie::class, $cookie);
        self::assertSame('comfort', $cookie->getCategory()->getKey());
        foreach (['de', 'en', 'fr'] as $locale) {
            self::assertNotNull($cookie->findTranslationByLocale($locale), $locale);
        }
        self::assertGreaterThan(0, $this->entityManager->getRepository(CookieItem::class)->count([]));
    }

    public function testWalkerOsServiceKeepsTheNameFollowUpBundlesAskFor(): void
    {
        $this->createConsentCategories();

        (new DefaultCookieImporter($this->entityManager))->import();

        $this->entityManager->clear();
        $cookie = $this->entityManager->getRepository(Cookie::class)->findOneBy(['technicalName' => 'walkeros']);
        self::assertInstanceOf(Cookie::class, $cookie);
        self::assertSame('analytics', $cookie->getCategory()->getKey());
        // walker.js is loaded by the walkerOS bundle itself (analytics or marketing), not by scriptUrl
        self::assertNull($cookie->getScriptUrl());
        self::assertSame(
            ['elbDeviceId', 'elbSessionId'],
            \array_map(static fn (CookieItem $item): string => $item->getName(), $cookie->getItems()->toArray()),
        );
        // walker.js also loads with marketing consent only (#73), the visitor must read that
        foreach (['de', 'en', 'fr'] as $locale) {
            self::assertStringContainsStringIgnoringCase('marketing', (string) $cookie->findTranslationByLocale($locale)?->getDescription(), $locale);
        }
    }

    public function testWalkerOsDeviceIdIsDescribedAsCookie(): void
    {
        $this->createConsentCategories();

        (new DefaultCookieImporter($this->entityManager))->import();

        $this->entityManager->clear();
        $cookie = $this->entityManager->getRepository(Cookie::class)->findOneBy(['technicalName' => 'walkeros']);
        self::assertInstanceOf(Cookie::class, $cookie);
        $device = $cookie->getItems()->first();
        self::assertInstanceOf(CookieItem::class, $device);
        self::assertSame('elbDeviceId', $device->getName());
        // the stack stores the device id in a cookie so the server can read it (Stack #11), not in local storage
        foreach (['de' => 'Cookie', 'en' => 'cookie', 'fr' => 'cookie'] as $locale => $word) {
            $description = (string) $device->findTranslationByLocale($locale)?->getDescription();
            self::assertStringContainsString($word, $description, $locale);
            self::assertStringNotContainsStringIgnoringCase('local', $description, $locale);
        }
    }

    public function testShopPurchaseTransferIsDisclosedForTheServicesThatReceiveIt(): void
    {
        $this->createConsentCategories();

        (new DefaultCookieImporter($this->entityManager))->import();

        $this->entityManager->clear();
        // the shop server sends purchases with IP address and user agent (wsc_syliusbundle_walkeros #19)
        foreach (['walkeros', 'matomoselfhosted', 'metapixel', 'pinterest'] as $name) {
            $cookie = $this->entityManager->getRepository(Cookie::class)->findOneBy(['technicalName' => $name]);
            self::assertInstanceOf(Cookie::class, $cookie, $name);
            foreach (['de', 'en', 'fr'] as $locale) {
                $translation = $cookie->findTranslationByLocale($locale);
                self::assertStringContainsStringIgnoringCase('user', (string) $translation?->getCollectedData(), $name . ' ' . $locale);
                self::assertStringContainsStringIgnoringCase('IP', (string) $translation?->getCollectedData(), $name . ' ' . $locale);
            }
        }
    }

    public function testImportedCookiesAreAssignedToNoWebspace(): void
    {
        $this->createConsentCategories();

        (new DefaultCookieImporter($this->entityManager))->import();

        self::assertSame(0, $this->entityManager->getRepository(CookieWebspace::class)->count([]));
    }

    public function testSecondImportChangesNothing(): void
    {
        $this->createConsentCategories();
        $importer = new DefaultCookieImporter($this->entityManager);
        $importer->import();

        $cookie = $this->entityManager->getRepository(Cookie::class)->findOneBy(['technicalName' => 'metapixel']);
        self::assertInstanceOf(Cookie::class, $cookie);
        $cookie->setActive(false);
        $this->entityManager->flush();

        self::assertSame(['cookies' => 0, 'skipped' => true], $importer->import());

        $this->entityManager->clear();
        $cookie = $this->entityManager->getRepository(Cookie::class)->findOneBy(['technicalName' => 'metapixel']);
        self::assertInstanceOf(Cookie::class, $cookie);
        self::assertFalse($cookie->isActive());
        self::assertSame(\count($this->loadDataFile()['cookies']), $this->entityManager->getRepository(Cookie::class)->count([]));
    }

    public function testMissingCategoryAbortsWithoutWritingAnything(): void
    {
        $this->createCategory('necessary');
        $this->entityManager->flush();

        try {
            (new DefaultCookieImporter($this->entityManager))->import();
            self::fail('Missing categories must abort the import.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('migrations', $exception->getMessage());
        }

        $this->entityManager->clear();
        self::assertSame(0, $this->entityManager->getRepository(Cookie::class)->count([]));
    }

    public function testUnreadableFileIsReported(): void
    {
        $this->expectException(\RuntimeException::class);

        (new DefaultCookieImporter($this->entityManager, __DIR__ . '/missing.json'))->import();
    }

    public function testDataFileFitsTheBundle(): void
    {
        $names = [];
        foreach ($this->loadDataFile()['cookies'] as $cookie) {
            self::assertContains($cookie['category'], Configuration::CONSENT_CATEGORIES, $cookie['technicalName']);
            foreach (['de', 'en', 'fr'] as $locale) {
                self::assertNotSame('', $cookie['translations'][$locale]['title'] ?? '', $cookie['technicalName'] . ' ' . $locale);
            }
            $names[] = $cookie['technicalName'];
        }

        self::assertSame($names, \array_unique($names));
        // The data set comes from the Shopware plugin, shop specific entries must stay out
        self::assertStringNotContainsStringIgnoringCase('shopware', (string) \file_get_contents(DefaultCookieImporter::DEFAULT_DATA_FILE));
    }

    public function testDurationsOfEnglishAndFrenchHaveNoGermanTimeWords(): void
    {
        foreach ($this->loadFullDataFile()['cookies'] as $cookie) {
            foreach ($cookie['items'] as $item) {
                foreach (['en', 'fr'] as $locale) {
                    $duration = $item['translations'][$locale]['duration'] ?? '';
                    // German nouns are capitalised, so the check is case sensitive
                    self::assertSame(
                        0,
                        \preg_match('/\b(Sekunden?|Minuten?|Stunden?|Tage?|Monate?|Jahre?|Sitzung|Sofort|Unbekannt|Keine)\b/', $duration),
                        \sprintf('%s / %s / %s: "%s"', $cookie['technicalName'], $item['name'], $locale, $duration),
                    );
                }
            }
        }
    }

    public function testEveryCookieHasPurposeAndTranslatedTextsInAllLanguages(): void
    {
        foreach ($this->loadFullDataFile()['cookies'] as $cookie) {
            $translations = $cookie['translations'];
            foreach (['de', 'en', 'fr'] as $locale) {
                self::assertNotSame('', \trim($translations[$locale]['purpose'] ?? ''), $cookie['technicalName'] . ' purpose ' . $locale);
            }

            foreach (['en', 'fr'] as $locale) {
                // Texts that exist in German must not stay empty or be copied unchanged
                foreach (['purpose', 'collectedData', 'provider'] as $field) {
                    $german = $translations['de'][$field] ?? null;
                    if ($german === null || $german === '') {
                        continue;
                    }
                    $value = $translations[$locale][$field] ?? null;
                    self::assertNotEmpty($value, $cookie['technicalName'] . ' ' . $field . ' ' . $locale);
                    if ($field !== 'provider' || $german === 'Webseiten Betreiber') {
                        self::assertNotSame($german, $value, $cookie['technicalName'] . ' ' . $field . ' ' . $locale);
                    }
                }
            }
        }
    }

    private function createConsentCategories(): void
    {
        foreach (Configuration::CONSENT_CATEGORIES as $index => $key) {
            $this->createCategory($key, $index * 2);
        }
        $this->entityManager->flush();
    }

    /**
     * @return array{cookies: list<array{technicalName: string, category: string, translations: array<string, array{title?: string}>}>}
     */
    private function loadDataFile(): array
    {
        /** @var array{cookies: list<array{technicalName: string, category: string, translations: array<string, array{title?: string}>}>} $data */
        $data = \json_decode((string) \file_get_contents(DefaultCookieImporter::DEFAULT_DATA_FILE), true, 512, \JSON_THROW_ON_ERROR);

        return $data;
    }

    /**
     * @return array{cookies: list<array{technicalName: string, translations: array<string, array<string, string|null>>, items: list<array{name: string, translations: array<string, array<string, string|null>>}>}>}
     */
    private function loadFullDataFile(): array
    {
        /** @var array{cookies: list<array{technicalName: string, translations: array<string, array<string, string|null>>, items: list<array{name: string, translations: array<string, array<string, string|null>>}>}>} $data */
        $data = \json_decode((string) \file_get_contents(DefaultCookieImporter::DEFAULT_DATA_FILE), true, 512, \JSON_THROW_ON_ERROR);

        return $data;
    }
}
