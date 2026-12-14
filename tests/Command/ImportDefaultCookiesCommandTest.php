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
use WSC\SuluOrestbidaCookieConsentBundle\Command\ImportDefaultCookiesCommand;
use WSC\SuluOrestbidaCookieConsentBundle\DataImport\DefaultCookieImporter;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\OrmTestCase;

/**
 * Prüft Ausgabe und Exit-Code des Import-Befehls.
 */
final class ImportDefaultCookiesCommandTest extends OrmTestCase
{
    public function testImportAndRepeatedRun(): void
    {
        foreach (Configuration::CONSENT_CATEGORIES as $index => $key) {
            $this->createCategory($key, $index * 2);
        }
        $this->entityManager->flush();

        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('default cookies imported', $tester->getDisplay());

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('import skipped', $tester->getDisplay());
    }

    public function testMissingCategoriesFail(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::FAILURE, $tester->execute([]));
        self::assertStringContainsString('migrations', $tester->getDisplay());
    }

    private function createTester(): CommandTester
    {
        return new CommandTester(new ImportDefaultCookiesCommand(new DefaultCookieImporter($this->entityManager)));
    }
}
