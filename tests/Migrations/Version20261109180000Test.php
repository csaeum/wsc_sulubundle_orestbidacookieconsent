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
use Doctrine\Migrations\Exception\IrreversibleMigration;
use Doctrine\Migrations\Query\Query;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;
use WSC\SuluOrestbidaCookieConsentBundle\Migrations\Version20261109180000;

/**
 * Prüft die geplanten SQL-Befehle der Kategorie-Migration, ohne Datenbankzugriff.
 */
final class Version20261109180000Test extends TestCase
{
    public function testUpInsertsEveryCategoryOnceWithGuard(): void
    {
        $categoryInserts = \array_values(\array_filter(
            $this->getPlannedQueries(),
            static fn (Query $query): bool => \str_contains($query->getStatement(), 'INSERT INTO ca_categories'),
        ));

        self::assertCount(\count(Configuration::CONSENT_CATEGORIES), $categoryInserts);

        foreach ($categoryInserts as $index => $query) {
            $key = Configuration::CONSENT_CATEGORIES[$index];
            self::assertStringContainsString('WHERE NOT EXISTS', $query->getStatement());
            self::assertSame(['insertKey' => $key, 'guardKey' => $key], $query->getParameters());
        }
    }

    public function testUpInsertsEveryTranslationWithGuard(): void
    {
        $translationInserts = \array_values(\array_filter(
            $this->getPlannedQueries(),
            static fn (Query $query): bool => \str_contains($query->getStatement(), 'INSERT INTO ca_category_translations'),
        ));

        self::assertCount(\count(Configuration::CONSENT_CATEGORIES) * 3, $translationInserts);

        foreach ($translationInserts as $query) {
            self::assertStringContainsString('NOT EXISTS', $query->getStatement());

            $parameters = $query->getParameters();
            self::assertSame($parameters['insertLocale'], $parameters['guardLocale']);
            self::assertIsString($parameters['categoryKey']);
            self::assertSame(
                Version20261109180000::CATEGORY_TITLES[$parameters['categoryKey']][$parameters['insertLocale']],
                $parameters['title'],
            );
        }
    }

    public function testUpNeverUpdatesOrDeletes(): void
    {
        foreach ($this->getPlannedQueries() as $query) {
            self::assertDoesNotMatchRegularExpression('/\b(UPDATE|DELETE|DROP)\b/i', $query->getStatement());
        }
    }

    public function testDownIsIrreversible(): void
    {
        $this->expectException(IrreversibleMigration::class);

        $this->createMigration()->down(new Schema());
    }

    public function testDescriptionIsSet(): void
    {
        self::assertNotSame('', $this->createMigration()->getDescription());
    }

    /**
     * @return list<Query>
     */
    private function getPlannedQueries(): array
    {
        $migration = $this->createMigration();
        $migration->up(new Schema());

        return \array_values($migration->getSql());
    }

    private function createMigration(): Version20261109180000
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        return new Version20261109180000($connection, new NullLogger());
    }
}
