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
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;

/**
 * Legt die fünf Consent-Kategorien in der Sulu-Kategorieverwaltung an.
 *
 * Jede Kategorie bekommt einen festen Key und Übersetzungen (de, en, fr). Die Migration ist
 * wiederholbar: vorhandene Kategorien und Übersetzungen werden nicht verändert. Neue
 * Kategorien werden flach an das Ende des Nested Sets gehängt.
 */
final class Version20261109180000 extends AbstractMigration
{
    /**
     * Titel je Consent-Kategorie und Sprache.
     *
     * @var array<string, array<string, string>>
     */
    public const CATEGORY_TITLES = [
        'necessary' => ['de' => 'Notwendig', 'en' => 'Necessary', 'fr' => 'Nécessaire'],
        'comfort' => ['de' => 'Komfort', 'en' => 'Comfort', 'fr' => 'Confort'],
        'analytics' => ['de' => 'Analyse', 'en' => 'Analytics', 'fr' => 'Analyse'],
        'marketing' => ['de' => 'Marketing', 'en' => 'Marketing', 'fr' => 'Marketing'],
        'socialmedia' => ['de' => 'Social Media', 'en' => 'Social media', 'fr' => 'Réseaux sociaux'],
    ];

    public function getDescription(): string
    {
        return 'WSC Orestbida Cookie Consent: create the five consent categories in the Sulu category management';
    }

    public function up(Schema $schema): void
    {
        foreach (Configuration::CONSENT_CATEGORIES as $key) {
            // category_key is unique; the NOT EXISTS guard keeps existing categories untouched
            $this->addSql(<<<'SQL'
                INSERT INTO ca_categories (category_key, default_locale, lft, rgt, depth, created, changed)
                SELECT :insertKey, 'en', bounds.next_lft, bounds.next_lft + 1, 0, NOW(), NOW()
                FROM (SELECT COALESCE(MAX(rgt), 0) + 1 AS next_lft FROM ca_categories) AS bounds
                WHERE NOT EXISTS (SELECT 1 FROM ca_categories WHERE category_key = :guardKey)
                SQL, ['insertKey' => $key, 'guardKey' => $key]);

            foreach (self::CATEGORY_TITLES[$key] as $locale => $title) {
                $this->addSql(<<<'SQL'
                    INSERT INTO ca_category_translations (translation, locale, created, changed, idCategories)
                    SELECT :title, :insertLocale, NOW(), NOW(), category.id
                    FROM ca_categories category
                    WHERE category.category_key = :categoryKey
                      AND NOT EXISTS (
                        SELECT 1 FROM ca_category_translations existing
                        WHERE existing.idCategories = category.id AND existing.locale = :guardLocale
                      )
                    SQL, [
                    'title' => $title,
                    'insertLocale' => $locale,
                    'guardLocale' => $locale,
                    'categoryKey' => $key,
                ]);
            }
        }
    }

    public function down(Schema $schema): void
    {
        // The categories may have existed before or may be used by other content
        $this->throwIrreversibleMigrationException(
            'Consent categories are not removed automatically, delete them in the Sulu category management if needed.',
        );
    }
}
