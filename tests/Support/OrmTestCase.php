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

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\Driver\XmlDriver;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\ResolveTargetEntityListener;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\Mapping\Driver\MappingDriverChain;
use Doctrine\Persistence\Mapping\Driver\SymfonyFileLocator;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\CategoryBundle\Entity\CategoryInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItem;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItemTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieWebspace;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\WebspaceConsentSettings;
use WSC\SuluOrestbidaCookieConsentBundle\EventListener\CategoryDeleteGuard;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures\TestCategory;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures\TestCategoryTranslation;

/**
 * Basis für Tests gegen ein echtes ORM auf In-Memory-SQLite.
 *
 * Sulus Kategorie ist eine Mapped Superclass; das CategoryInterface wird per
 * ResolveTargetEntityListener auf die Fixture TestCategory aufgelöst (in Sulu
 * übernimmt das der PersistenceBundle). Die Löschsperre für Kategorien ist wie im
 * Projekt aktiv.
 */
abstract class OrmTestCase extends TestCase
{
    protected EntityManager $entityManager;

    protected function setUp(): void
    {
        $config = ORMSetup::createConfiguration(true);

        $driverChain = new MappingDriverChain();
        $driverChain->addDriver(
            new XmlDriver(new SymfonyFileLocator(
                [__DIR__ . '/../../src/Resources/config/doctrine' => 'WSC\SuluOrestbidaCookieConsentBundle\Entity'],
                '.orm.xml',
            )),
            'WSC\SuluOrestbidaCookieConsentBundle\Entity',
        );
        $driverChain->addDriver(
            new XmlDriver(new SymfonyFileLocator(
                [__DIR__ . '/../Fixtures' => 'WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures'],
                '.orm.xml',
            )),
            'WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures',
        );
        $config->setMetadataDriverImpl($driverChain);
        $config->enableNativeLazyObjects(true);

        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);
        $this->entityManager = new EntityManager($connection, $config);

        $resolveListener = new ResolveTargetEntityListener();
        $resolveListener->addResolveTargetEntity(CategoryInterface::class, TestCategory::class, []);
        $eventManager = $this->entityManager->getEventManager();
        // Same events as DoctrineBundle, so repositories can be fetched by interface
        $eventManager->addEventListener([Events::loadClassMetadata, Events::onClassMetadataNotFound], $resolveListener);
        $eventManager->addEventListener(Events::preRemove, new CategoryDeleteGuard());

        (new SchemaTool($this->entityManager))->createSchema(\array_map(
            fn (string $class) => $this->entityManager->getClassMetadata($class),
            [
                TestCategory::class,
                TestCategoryTranslation::class,
                Cookie::class,
                CookieTranslation::class,
                CookieItem::class,
                CookieItemTranslation::class,
                CookieWebspace::class,
                WebspaceConsentSettings::class,
            ],
        ));
    }

    /**
     * Legt eine Kategorie mit Key und Baumposition an (persistiert, nicht geflusht).
     */
    protected function createCategory(string $key, int $lft = 0): TestCategory
    {
        $category = new TestCategory();
        $category->setKey($key);
        $category->setDefaultLocale('de');
        $category->setLft($lft);
        $category->setRgt($lft + 1);
        $category->setDepth(0);
        $this->entityManager->persist($category);

        return $category;
    }
}
