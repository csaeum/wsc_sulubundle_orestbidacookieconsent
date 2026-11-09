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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Support;

use Symfony\Component\Config\Definition\Processor;
use WSC\SuluOrestbidaCookieConsentBundle\DataTransfer\ConfigurationExporter;
use WSC\SuluOrestbidaCookieConsentBundle\DataTransfer\ConfigurationImporter;
use WSC\SuluOrestbidaCookieConsentBundle\DataTransfer\CookieDataMapper;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItem;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItemTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\WebspaceConsentSettings;
use WSC\SuluOrestbidaCookieConsentBundle\Service\WebspaceConsentSettingsResolver;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures\TestCategory;

/**
 * Gemeinsame Bausteine für Tests von Export und Import (nur in OrmTestCase verwenden).
 */
trait ConfigurationTransferTrait
{
    private function createExporter(): ConfigurationExporter
    {
        return new ConfigurationExporter($this->entityManager, new CookieDataMapper());
    }

    private function createImporter(): ConfigurationImporter
    {
        /** @var array<string, mixed> $config */
        $config = (new Processor())->processConfiguration(new Configuration(), []);

        return new ConfigurationImporter(
            $this->entityManager,
            new CookieDataMapper(),
            new WebspaceConsentSettingsResolver($this->entityManager, $config),
        );
    }

    /**
     * @return array<string, TestCategory>
     */
    private function createConsentCategories(): array
    {
        $categories = [];
        foreach (Configuration::CONSENT_CATEGORIES as $index => $key) {
            $categories[$key] = $this->createCategory($key, $index * 2);
        }
        $this->entityManager->flush();

        return $categories;
    }

    /**
     * Legt einen gepflegten Datenstand an: zwei Cookies mit Items, Übersetzungen,
     * Webspace-Zuordnung und Einstellungen für einen Webspace.
     */
    private function seedConfiguration(): void
    {
        $categories = $this->createConsentCategories();

        $analytics = new Cookie($categories['analytics'], 'analytics-tool');
        $analytics->setScriptUrl('https://cdn.domain.xx/tag.js');
        $analytics->setPosition(2);
        $translation = new CookieTranslation($analytics, 'de', 'Analyse-Tool');
        $translation->setProvider('Beispiel-Anbieter GmbH');
        $translation->setPrivacyPolicyUrl('https://anbieter.domain.xx/datenschutz');
        $analytics->addTranslation($translation);
        $analytics->addTranslation(new CookieTranslation($analytics, 'en', 'Analytics tool'));
        $item = new CookieItem($analytics, '_at');
        $itemTranslation = new CookieItemTranslation($item, 'de');
        $itemTranslation->setDuration('2 Jahre');
        $item->addTranslation($itemTranslation);
        $analytics->addItem($item);
        $analytics->assignToWebspace('domain-xx');
        $analytics->assignToWebspace('kunde-xx');

        $session = new Cookie($categories['necessary'], 'session');
        $session->setActive(false);
        $session->addTranslation(new CookieTranslation($session, 'de', 'Sitzung'));

        $this->entityManager->persist($analytics);
        $this->entityManager->persist($session);
        $this->entityManager->persist(new WebspaceConsentSettings('domain-xx', ['theme' => 'custom', 'customTextColor' => '#000000']));
        $this->entityManager->flush();
    }

    private function clearConfiguration(): void
    {
        foreach ($this->entityManager->getRepository(Cookie::class)->findAll() as $cookie) {
            $this->entityManager->remove($cookie);
        }
        foreach ($this->entityManager->getRepository(WebspaceConsentSettings::class)->findAll() as $settings) {
            $this->entityManager->remove($settings);
        }
        $this->entityManager->flush();
        $this->entityManager->clear();
    }
}
