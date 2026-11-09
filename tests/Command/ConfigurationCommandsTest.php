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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use WSC\SuluOrestbidaCookieConsentBundle\Command\ExportConfigurationCommand;
use WSC\SuluOrestbidaCookieConsentBundle\Command\ImportConfigurationCommand;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\ConfigurationTransferTrait;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\OrmTestCase;

/**
 * Prüft die Konsolenbefehle für Export und Import.
 */
final class ConfigurationCommandsTest extends OrmTestCase
{
    use ConfigurationTransferTrait;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = \sys_get_temp_dir() . '/wsc-consent-' . \bin2hex(\random_bytes(4)) . '.json';
    }

    protected function tearDown(): void
    {
        if (\is_file($this->file)) {
            \unlink($this->file);
        }
    }

    public function testExportToStdout(): void
    {
        $this->seedConfiguration();
        $tester = new CommandTester(new ExportConfigurationCommand($this->createExporter()));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertSame($this->createExporter()->exportToJson(), $tester->getDisplay());
    }

    public function testExportToFileAndImportIntoEmptyInstallation(): void
    {
        $this->seedConfiguration();
        $export = new CommandTester(new ExportConfigurationCommand($this->createExporter()));
        self::assertSame(Command::SUCCESS, $export->execute(['file' => $this->file]));

        $this->clearConfiguration();
        $import = new CommandTester(new ImportConfigurationCommand($this->createImporter()));

        self::assertSame(Command::SUCCESS, $import->execute(['file' => $this->file]));
        self::assertStringContainsString('2 cookies', $import->getDisplay());
    }

    public function testImportIntoFilledInstallationFails(): void
    {
        $this->seedConfiguration();
        \file_put_contents($this->file, $this->createExporter()->exportToJson());

        $tester = new CommandTester(new ImportConfigurationCommand($this->createImporter()));

        self::assertSame(Command::FAILURE, $tester->execute(['file' => $this->file]));
        self::assertStringContainsString('not empty', $tester->getDisplay());
    }

    public function testMissingFileFails(): void
    {
        $tester = new CommandTester(new ImportConfigurationCommand($this->createImporter()));

        self::assertSame(Command::FAILURE, $tester->execute(['file' => $this->file]));
    }
}
