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
use WSC\SuluOrestbidaCookieConsentBundle\Migrations\Version20261109190000;

/**
 * Prüft die geplanten SQL-Befehle der Cookie-Tabellen-Migration, ohne Datenbankzugriff.
 */
final class Version20261109190000Test extends TestCase
{
    private const TABLES = [
        'wsc_consent_cookie',
        'wsc_consent_cookie_translation',
        'wsc_consent_cookie_item',
        'wsc_consent_cookie_item_translation',
        'wsc_consent_cookie_webspace',
    ];

    public function testUpCreatesAllTablesWithPrefix(): void
    {
        $statements = $this->getPlannedSql('up');

        foreach (self::TABLES as $table) {
            self::assertTrue($this->containsSql($statements, '/CREATE TABLE ' . $table . ' \(/'), $table . ' fehlt');
        }

        foreach ($statements as $statement) {
            if (\preg_match('/CREATE TABLE (\w+)/', $statement, $match) === 1) {
                self::assertStringStartsWith('wsc_consent_', $match[1]);
            }
        }
    }

    public function testCookieReferencesSuluCategoryWithRestrict(): void
    {
        self::assertTrue($this->containsSql(
            $this->getPlannedSql('up'),
            '/ALTER TABLE wsc_consent_cookie ADD CONSTRAINT \w+ FOREIGN KEY \(category_id\) REFERENCES ca_categories \(id\) ON DELETE RESTRICT/',
        ));
    }

    public function testUniqueConstraintsAreCreated(): void
    {
        $statements = $this->getPlannedSql('up');

        self::assertTrue($this->containsSql($statements, '/UNIQUE INDEX \w+ \(technical_name\)/'));
        self::assertTrue($this->containsSql($statements, '/wsc_consent_cookie_translation_unique \(cookie_id, locale\)/'));
        self::assertTrue($this->containsSql($statements, '/wsc_consent_cookie_item_unique \(cookie_id, name\)/'));
        self::assertTrue($this->containsSql($statements, '/wsc_consent_cookie_item_translation_unique \(item_id, locale\)/'));
        self::assertTrue($this->containsSql($statements, '/wsc_consent_cookie_webspace_unique \(cookie_id, webspace_key\)/'));
    }

    public function testDownDropsChildTablesBeforeParents(): void
    {
        $statements = $this->getPlannedSql('down');

        self::assertSame(
            [
                'DROP TABLE wsc_consent_cookie_webspace',
                'DROP TABLE wsc_consent_cookie_item_translation',
                'DROP TABLE wsc_consent_cookie_item',
                'DROP TABLE wsc_consent_cookie_translation',
                'DROP TABLE wsc_consent_cookie',
            ],
            $statements,
        );
    }

    public function testUpIsSkippedWhenTableAlreadyExists(): void
    {
        $schema = new Schema();
        $schema->createTable('wsc_consent_cookie')->addColumn('id', 'integer');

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

    private function createMigration(): Version20261109190000
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        return new Version20261109190000($connection, new NullLogger());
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
