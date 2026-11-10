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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Migrations;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\Exception\SkipMigration;
use Doctrine\Migrations\Query\Query;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use WSC\SuluOrestbidaCookieConsentBundle\Migrations\Version20261109200000;

/**
 * Prüft die geplanten SQL-Befehle der Migration für die Webspace-Einstellungen, ohne Datenbankzugriff.
 */
final class Version20261109200000Test extends TestCase
{
    public function testUpCreatesSettingsTableWithUniqueWebspaceKey(): void
    {
        $statements = $this->getPlannedSql('up');

        self::assertCount(1, $statements);
        self::assertTrue($this->containsSql($statements, '/CREATE TABLE wsc_consent_webspace_settings \(/'));
        self::assertTrue($this->containsSql($statements, '/UNIQUE INDEX wsc_consent_webspace_settings_unique \(webspace_key\)/'));
    }

    public function testDownDropsTable(): void
    {
        self::assertSame(['DROP TABLE wsc_consent_webspace_settings'], $this->getPlannedSql('down'));
    }

    public function testUpIsSkippedWhenTableAlreadyExists(): void
    {
        $schema = new Schema();
        $schema->createTable('wsc_consent_webspace_settings')->addColumn('id', 'integer');

        $migration = $this->createMigration();

        $this->expectException(SkipMigration::class);
        $migration->up($schema);
    }

    public function testDescriptionIsSet(): void
    {
        self::assertNotSame('', $this->createMigration()->getDescription());
    }

    /**
     * @return list<string>
     */
    private function getPlannedSql(string $direction): array
    {
        $migration = $this->createMigration();
        $migration->{$direction}(new Schema());

        return \array_values(\array_map(
            static fn (Query $query): string => $query->getStatement(),
            $migration->getSql(),
        ));
    }

    private function createMigration(): Version20261109200000
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        return new Version20261109200000($connection, new NullLogger());
    }

    /**
     * @param list<string> $statements
     */
    private function containsSql(array $statements, string $pattern): bool
    {
        foreach ($statements as $statement) {
            if (\preg_match($pattern, $statement) === 1) {
                return true;
            }
        }

        return false;
    }
}
