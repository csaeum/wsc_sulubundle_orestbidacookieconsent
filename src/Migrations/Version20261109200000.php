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
 * Legt die Tabelle für die Consent-Einstellungen pro Webspace an.
 */
final class Version20261109200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'WSC Orestbida Cookie Consent: create webspace consent settings table';
    }

    public function up(Schema $schema): void
    {
        // A fresh project builds the schema with sulu:build before the migrations run
        $this->skipIf($schema->hasTable('wsc_consent_webspace_settings'), 'The webspace settings table already exists.');

        $this->addSql(<<<'SQL'
            CREATE TABLE wsc_consent_webspace_settings (
              id INT AUTO_INCREMENT NOT NULL,
              webspace_key VARCHAR(191) NOT NULL,
              settings JSON NOT NULL,
              UNIQUE INDEX wsc_consent_webspace_settings_unique (webspace_key),
              PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE wsc_consent_webspace_settings');
    }
}
