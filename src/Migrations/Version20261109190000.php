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

namespace WSC\SuluOrestbidaCookieConsentBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Legt die Tabellen für Cookies, Sub-Cookies, deren Übersetzungen und die
 * Webspace-Zuordnung an.
 *
 * Die Kategorie eines Cookies verweist direkt auf die Sulu-Kategorie (ca_categories).
 * ON DELETE RESTRICT: Eine Kategorie mit Cookies lässt sich nicht löschen; im Sulu-Admin
 * fängt der CategoryDeleteGuard das vorher mit einer verständlichen Meldung ab.
 */
final class Version20261109190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'WSC Orestbida Cookie Consent: create cookie, cookie item and webspace assignment tables';
    }

    public function up(Schema $schema): void
    {
        // A fresh project builds the schema with sulu:build before the migrations run
        $this->skipIf($schema->hasTable('wsc_consent_cookie'), 'The cookie tables already exist.');

        $this->addSql(<<<'SQL'
            CREATE TABLE wsc_consent_cookie (
              technical_name VARCHAR(191) NOT NULL,
              regex_pattern VARCHAR(500) DEFAULT NULL,
              type VARCHAR(50) DEFAULT NULL,
              script_url VARCHAR(500) DEFAULT NULL,
              cookie_duration VARCHAR(100) DEFAULT NULL,
              is_active TINYINT NOT NULL,
              position INT NOT NULL,
              id INT AUTO_INCREMENT NOT NULL,
              category_id INT NOT NULL,
              UNIQUE INDEX UNIQ_A8BD7CC272263045 (technical_name),
              INDEX IDX_A8BD7CC212469DE2 (category_id),
              PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE wsc_consent_cookie_translation (
              locale VARCHAR(15) NOT NULL,
              title VARCHAR(255) NOT NULL,
              description LONGTEXT DEFAULT NULL,
              provider VARCHAR(255) DEFAULT NULL,
              collected_data LONGTEXT DEFAULT NULL,
              purpose LONGTEXT DEFAULT NULL,
              legal_basis LONGTEXT DEFAULT NULL,
              processing_location VARCHAR(255) DEFAULT NULL,
              privacy_policy_url VARCHAR(500) DEFAULT NULL,
              id INT AUTO_INCREMENT NOT NULL,
              cookie_id INT NOT NULL,
              UNIQUE INDEX wsc_consent_cookie_translation_unique (cookie_id, locale),
              INDEX IDX_86075157943BD662 (cookie_id),
              PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE wsc_consent_cookie_item (
              name VARCHAR(255) NOT NULL,
              position INT NOT NULL,
              id INT AUTO_INCREMENT NOT NULL,
              cookie_id INT NOT NULL,
              UNIQUE INDEX wsc_consent_cookie_item_unique (cookie_id, name),
              INDEX IDX_5B5AAA38943BD662 (cookie_id),
              PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE wsc_consent_cookie_item_translation (
              locale VARCHAR(15) NOT NULL,
              duration VARCHAR(100) DEFAULT NULL,
              description LONGTEXT DEFAULT NULL,
              id INT AUTO_INCREMENT NOT NULL,
              item_id INT NOT NULL,
              UNIQUE INDEX wsc_consent_cookie_item_translation_unique (item_id, locale),
              INDEX IDX_B5129C8D126F525E (item_id),
              PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE wsc_consent_cookie_webspace (
              webspace_key VARCHAR(64) NOT NULL,
              id INT AUTO_INCREMENT NOT NULL,
              cookie_id INT NOT NULL,
              UNIQUE INDEX wsc_consent_cookie_webspace_unique (cookie_id, webspace_key),
              INDEX IDX_47B6EB46943BD662 (cookie_id),
              PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`
            SQL);

        $this->addSql('ALTER TABLE wsc_consent_cookie ADD CONSTRAINT FK_A8BD7CC212469DE2 FOREIGN KEY (category_id) REFERENCES ca_categories (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE wsc_consent_cookie_translation ADD CONSTRAINT FK_86075157943BD662 FOREIGN KEY (cookie_id) REFERENCES wsc_consent_cookie (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE wsc_consent_cookie_item ADD CONSTRAINT FK_5B5AAA38943BD662 FOREIGN KEY (cookie_id) REFERENCES wsc_consent_cookie (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE wsc_consent_cookie_item_translation ADD CONSTRAINT FK_B5129C8D126F525E FOREIGN KEY (item_id) REFERENCES wsc_consent_cookie_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE wsc_consent_cookie_webspace ADD CONSTRAINT FK_47B6EB46943BD662 FOREIGN KEY (cookie_id) REFERENCES wsc_consent_cookie (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // Child tables first, so no foreign key blocks the drop
        $this->addSql('DROP TABLE wsc_consent_cookie_webspace');
        $this->addSql('DROP TABLE wsc_consent_cookie_item_translation');
        $this->addSql('DROP TABLE wsc_consent_cookie_item');
        $this->addSql('DROP TABLE wsc_consent_cookie_translation');
        $this->addSql('DROP TABLE wsc_consent_cookie');
    }
}
