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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\DataTransfer;

use PHPUnit\Framework\Attributes\DataProvider;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\WebspaceConsentSettings;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\ConfigurationNotEmptyException;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\InvalidConfigurationFileException;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\ConfigurationTransferTrait;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\OrmTestCase;

/**
 * Prüft Export und Import der Consent-Konfiguration.
 */
final class ConfigurationTransferTest extends OrmTestCase
{
    use ConfigurationTransferTrait;

    public function testExportContainsCookiesWebspacesAndSettings(): void
    {
        $this->seedConfiguration();

        $export = $this->createExporter()->export();

        self::assertSame('2.0', $export['version']);
        self::assertSame(['analytics-tool', 'session'], \array_column($export['cookies'], 'technicalName'));
        self::assertSame('analytics', $export['cookies'][0]['category']);
        self::assertSame(['domain-xx', 'kunde-xx'], $export['cookies'][0]['webspaces']);
        self::assertSame(['de', 'en'], \array_keys($export['cookies'][0]['translations']));
        self::assertFalse($export['cookies'][1]['active']);
        self::assertSame(['domain-xx' => ['theme' => 'custom', 'customTextColor' => '#000000']], $export['webspaceSettings']);
    }

    public function testExportThenImportIntoEmptyInstallationGivesIdenticalState(): void
    {
        $this->seedConfiguration();
        $json = $this->createExporter()->exportToJson();

        $this->clearConfiguration();
        $result = $this->createImporter()->importJson($json);

        self::assertSame(['cookies' => 2, 'webspaces' => 1], $result);
        $this->entityManager->clear();
        self::assertSame($json, $this->createExporter()->exportToJson());
    }

    public function testImportIntoFilledInstallationIsRejected(): void
    {
        $this->seedConfiguration();
        $json = $this->createExporter()->exportToJson();

        $this->expectException(ConfigurationNotEmptyException::class);

        $this->createImporter()->importJson($json);
    }

    public function testExistingWebspaceSettingsAloneBlockTheImport(): void
    {
        $this->createConsentCategories();
        $this->entityManager->persist(new WebspaceConsentSettings('domain-xx', []));
        $this->entityManager->flush();

        $this->expectException(ConfigurationNotEmptyException::class);

        $this->createImporter()->importJson('{"version": "2.0", "cookies": []}');
    }

    public function testImportedSettingsAreNormalized(): void
    {
        $this->createConsentCategories();

        $this->createImporter()->importJson(\json_encode([
            'version' => '2.0',
            'cookies' => [],
            'webspaceSettings' => ['domain-xx' => ['theme' => 'dark_turquoise', 'customTextColor' => 'url(x)', 'unknown' => 1]],
        ], \JSON_THROW_ON_ERROR));

        $settings = $this->entityManager->getRepository(WebspaceConsentSettings::class)->findOneBy(['webspaceKey' => 'domain-xx']);
        self::assertInstanceOf(WebspaceConsentSettings::class, $settings);
        self::assertSame(['theme' => 'dark_turquoise'], $settings->getSettings());
    }

    public function testUnknownCategoryAbortsWithoutWritingAnything(): void
    {
        $this->createConsentCategories();

        try {
            $this->createImporter()->importJson(\json_encode([
                'version' => '2.0',
                'cookies' => [
                    $this->cookie('first', 'analytics'),
                    $this->cookie('second', 'unbekannt'),
                ],
            ], \JSON_THROW_ON_ERROR));
            self::fail('An unknown category must abort the import.');
        } catch (InvalidConfigurationFileException $exception) {
            self::assertStringContainsString('unbekannt', $exception->getMessage());
        }

        self::assertSame(0, $this->entityManager->getRepository(Cookie::class)->count([]));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidFiles(): iterable
    {
        yield 'no json' => ['{', 'not valid JSON'];
        yield 'no export' => ['{"cookies": []}', '"version"'];
        yield 'no technical name' => ['{"version": "2.0", "cookies": [{"category": "analytics"}]}', 'technicalName'];
        yield 'duplicate cookie' => [
            '{"version": "2.0", "cookies": [' . self::cookieJson('dup') . ',' . self::cookieJson('dup') . ']}',
            'twice',
        ];
        yield 'no category' => ['{"version": "2.0", "cookies": [{"technicalName": "x", "translations": {"de": {"title": "X"}}}]}', 'category'];
        yield 'no translations' => ['{"version": "2.0", "cookies": [{"technicalName": "x", "category": "analytics"}]}', 'translations'];
        yield 'empty title' => ['{"version": "2.0", "cookies": [{"technicalName": "x", "category": "analytics", "translations": {"de": {"title": ""}}}]}', 'title'];
        yield 'item without name' => ['{"version": "2.0", "cookies": [{"technicalName": "x", "category": "analytics", "translations": {"de": {"title": "X"}}, "items": [{}]}]}', 'name'];
        yield 'bad settings' => ['{"version": "2.0", "cookies": [], "webspaceSettings": ["x"]}', 'webspaceSettings'];
    }

    #[DataProvider('invalidFiles')]
    public function testInvalidFilesAreRejected(string $json, string $expectedMessage): void
    {
        $this->expectException(InvalidConfigurationFileException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->createImporter()->importJson($json);
    }

    public function testExceptionCarriesTranslatedDetail(): void
    {
        $exception = new InvalidConfigurationFileException('The file is not valid JSON.');

        self::assertSame(InvalidConfigurationFileException::TRANSLATION_KEY, $exception->getMessageTranslationKey());
        self::assertSame(['{detail}' => 'The file is not valid JSON.'], $exception->getMessageTranslationParameters());
    }

    /**
     * @return array<string, mixed>
     */
    private function cookie(string $name, string $category): array
    {
        return ['technicalName' => $name, 'category' => $category, 'translations' => ['de' => ['title' => $name]]];
    }

    private static function cookieJson(string $name): string
    {
        return \sprintf('{"technicalName": "%s", "category": "analytics", "translations": {"de": {"title": "%s"}}}', $name, $name);
    }
}
