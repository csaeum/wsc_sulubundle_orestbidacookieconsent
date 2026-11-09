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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Entity;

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
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieRepository;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieWebspace;
use WSC\SuluOrestbidaCookieConsentBundle\EventListener\CategoryDeleteGuard;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\CategoryInUseException;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures\TestCategory;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures\TestCategoryTranslation;

/**
 * Funktionstests für Cookie, CookieItem und Webspace-Zuordnung gegen In-Memory-SQLite.
 *
 * Die Kategorie ist eine Sulu-Kategorie — im Test-ORM wird das
 * CategoryInterface per ResolveTargetEntityListener auf die Fixture
 * TestCategory aufgelöst (in Sulu übernimmt das der PersistenceBundle).
 */
final class CookieTest extends TestCase
{
    private EntityManager $entityManager;

    protected function setUp(): void
    {
        $config = ORMSetup::createConfiguration(true);

        $driverChain = new MappingDriverChain();
        $driverChain->addDriver(
            new XmlDriver(
                new SymfonyFileLocator(
                    [__DIR__ . '/../../src/Resources/config/doctrine' => 'WSC\SuluOrestbidaCookieConsentBundle\Entity'],
                    '.orm.xml'
                )
            ),
            'WSC\SuluOrestbidaCookieConsentBundle\Entity'
        );
        $driverChain->addDriver(
            new XmlDriver(
                new SymfonyFileLocator(
                    [__DIR__ . '/../Fixtures' => 'WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures'],
                    '.orm.xml'
                )
            ),
            'WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures'
        );
        $config->setMetadataDriverImpl($driverChain);
        $config->enableNativeLazyObjects(true);

        $connection = DriverManager::getConnection(
            ['driver' => 'pdo_sqlite', 'memory' => true],
            $config
        );

        $this->entityManager = new EntityManager($connection, $config);

        $resolveListener = new ResolveTargetEntityListener();
        $resolveListener->addResolveTargetEntity(CategoryInterface::class, TestCategory::class, []);
        $this->entityManager->getEventManager()->addEventListener(
            Events::loadClassMetadata,
            $resolveListener
        );
        $this->entityManager->getEventManager()->addEventListener(Events::preRemove, new CategoryDeleteGuard());

        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->createSchema([
            $this->entityManager->getClassMetadata(TestCategory::class),
            $this->entityManager->getClassMetadata(TestCategoryTranslation::class),
            $this->entityManager->getClassMetadata(Cookie::class),
            $this->entityManager->getClassMetadata(CookieTranslation::class),
            $this->entityManager->getClassMetadata(CookieItem::class),
            $this->entityManager->getClassMetadata(CookieItemTranslation::class),
            $this->entityManager->getClassMetadata(CookieWebspace::class),
        ]);
    }

    public function testCookieWithAllDetailFieldsAndTranslationsIsPersisted(): void
    {
        $category = $this->createCategory('analytics');

        $cookie = new Cookie($category, 'google-analytics');
        $cookie->setRegexPattern('_ga_.*');
        $cookie->setType('http');
        $cookie->setScriptUrl('https://cdn.domain.xx/tag.js');
        $cookie->setCookieDuration('2 Jahre');
        $cookie->setPosition(5);

        $german = new CookieTranslation($cookie, 'de', 'Google Analytics');
        $german->setDescription('Analyse-Tool von Google');
        $german->setProvider('Beispiel-Anbieter GmbH');
        $german->setCollectedData('Nutzer-ID, Seitenaufrufe, Gerätedaten');
        $german->setPurpose('Statistik zur Webseitennutzung');
        $german->setLegalBasis('Art. 6 Abs. 1 lit. a DSGVO');
        $german->setProcessingLocation('Irland');
        $german->setPrivacyPolicyUrl('https://anbieter.domain.xx/datenschutz');

        $cookie->addTranslation($german);
        $cookie->addTranslation(new CookieTranslation($cookie, 'en', 'Google Analytics'));
        $cookie->addTranslation(new CookieTranslation($cookie, 'fr', 'Google Analytics'));

        $this->entityManager->persist($category);
        $this->entityManager->persist($cookie);
        $this->entityManager->flush();
        $id = $cookie->getId();
        $this->entityManager->clear();

        /** @var Cookie $reloaded */
        $reloaded = $this->entityManager->find(Cookie::class, $id);

        self::assertSame('google-analytics', $reloaded->getTechnicalName());
        self::assertSame('_ga_.*', $reloaded->getRegexPattern());
        self::assertSame('http', $reloaded->getType());
        self::assertSame('https://cdn.domain.xx/tag.js', $reloaded->getScriptUrl());
        self::assertSame('2 Jahre', $reloaded->getCookieDuration());
        self::assertSame(5, $reloaded->getPosition());
        self::assertTrue($reloaded->isActive());
        self::assertSame('analytics', $reloaded->getCategory()->getKey());
        self::assertCount(3, $reloaded->getTranslations());

        $reloadedGerman = $reloaded->findTranslationByLocale('de');
        self::assertNotNull($reloadedGerman);
        self::assertSame('Google Analytics', $reloadedGerman->getTitle());
        self::assertSame('Beispiel-Anbieter GmbH', $reloadedGerman->getProvider());
        self::assertSame('Art. 6 Abs. 1 lit. a DSGVO', $reloadedGerman->getLegalBasis());
        self::assertSame('https://anbieter.domain.xx/datenschutz', $reloadedGerman->getPrivacyPolicyUrl());
    }

    public function testScriptUrlIsOptional(): void
    {
        $cookie = new Cookie($this->createCategory('comfort'), 'font-awesome');

        $this->entityManager->persist($cookie);
        $this->entityManager->flush();

        self::assertNull($cookie->getScriptUrl());
    }

    public function testFindActiveGroupedByCategoryFiltersByWebspace(): void
    {
        $analytics = $this->createCategory('analytics', 10);
        $comfort = $this->createCategory('comfort', 20);

        $ga = new Cookie($analytics, 'google-analytics');
        $ga->setPosition(10);
        $ga->assignToWebspace('domain-xx');
        $ga->addTranslation(new CookieTranslation($ga, 'de', 'Google Analytics'));

        $gtm = new Cookie($analytics, 'google-tag-manager');
        $gtm->setPosition(20);
        $gtm->setActive(false);
        $gtm->assignToWebspace('domain-xx');
        $gtm->addTranslation(new CookieTranslation($gtm, 'de', 'Google Tag Manager'));

        $fonts = new Cookie($comfort, 'google-fonts');
        $fonts->setPosition(10);
        $fonts->assignToWebspace('domain-xx');
        $fonts->assignToWebspace('kunde-xx');
        $fonts->addTranslation(new CookieTranslation($fonts, 'de', 'Google Fonts'));

        // Nur diesem Webspace zugeordnet:
        $comfortOnly = new Cookie($comfort, 'comfort-only-cookie');
        $comfortOnly->setPosition(30);
        $comfortOnly->assignToWebspace('kunde-xx');
        $comfortOnly->addTranslation(new CookieTranslation($comfortOnly, 'de', 'Nur andere Domain'));

        // Keinerlei Zuordnung (Default-Deny):
        $orphan = new Cookie($analytics, 'orphan-cookie');
        $orphan->setPosition(40);
        $orphan->addTranslation(new CookieTranslation($orphan, 'de', 'Verwaist'));

        foreach ([$analytics, $comfort, $ga, $gtm, $fonts, $comfortOnly, $orphan] as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();
        $this->entityManager->clear();

        $grouped = $this->getRepository()->findActiveGroupedByCategory('de', 'domain-xx');

        // Nur aktive und dem Webspace zugeordnete Cookies, gruppiert nach
        // dem Sulu-Kategorie-Key und sortiert nach Baumposition (lft)
        self::assertSame(['analytics', 'comfort'], array_keys($grouped));
        self::assertCount(1, $grouped['analytics']);
        self::assertSame('google-analytics', $grouped['analytics'][0]->getTechnicalName());
        self::assertSame('google-fonts', $grouped['comfort'][0]->getTechnicalName());
        // Übersetzung der Locale ist direkt verfügbar
        self::assertSame(
            'Google Fonts',
            $grouped['comfort'][0]->findTranslationByLocale('de')?->getTitle()
        );

        // Anderer Webspace: andere Cookies, Mehrfach-Zuordnung sichtbar
        $other = $this->getRepository()->findActiveGroupedByCategory('de', 'kunde-xx');
        self::assertSame(
            ['google-fonts', 'comfort-only-cookie'],
            array_map(
                static fn (Cookie $c): string => $c->getTechnicalName(),
                $other['comfort']
            )
        );

        // Default-Deny: Unbekannter Webspace liefert nichts
        self::assertSame([], $this->getRepository()->findActiveGroupedByCategory('de', 'unknown-space'));
    }

    public function testRepositoryFindOneByTechnicalNameWithLocale(): void
    {
        $cookie = new Cookie($this->createCategory('marketing'), 'facebook-pixel');
        $cookie->addTranslation(new CookieTranslation($cookie, 'en', 'Facebook Pixel'));

        $this->entityManager->persist($cookie);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $found = $this->getRepository()->findOneByTechnicalNameWithLocale('facebook-pixel', 'en');
        self::assertNotNull($found);
        self::assertSame('Facebook Pixel', $found->findTranslationByLocale('en')?->getTitle());
        self::assertNull($this->getRepository()->findOneByTechnicalName('does-not-exist'));
    }

    public function testMultipleItemsPerCookieWithStableOrder(): void
    {
        $cookie = new Cookie($this->createCategory('analytics'), 'google-analytics');

        $second = new CookieItem($cookie, '_ga');
        $second->setPosition(20);
        $second->addTranslation(new CookieItemTranslation($second, 'de'));

        $first = new CookieItem($cookie, '_ga_container');
        $first->setPosition(10);
        $first->addTranslation(new CookieItemTranslation($first, 'de'));
        $first->findTranslationByLocale('de')?->setDuration('2 Jahre');
        $first->findTranslationByLocale('de')?->setDescription('Enthält die Container-ID');

        $cookie->addItem($second);
        $cookie->addItem($first);

        $this->entityManager->persist($cookie);
        $this->entityManager->flush();
        $id = $cookie->getId();
        $this->entityManager->clear();

        /** @var Cookie $reloaded */
        $reloaded = $this->entityManager->find(Cookie::class, $id);

        $items = $reloaded->getItems()->getValues();
        self::assertCount(2, $items);
        self::assertSame('_ga_container', $items[0]->getName());
        self::assertSame('_ga', $items[1]->getName());

        $itemTranslation = $items[0]->findTranslationByLocale('de');
        self::assertNotNull($itemTranslation);
        self::assertSame('2 Jahre', $itemTranslation->getDuration());
        self::assertSame('Enthält die Container-ID', $itemTranslation->getDescription());
    }

    public function testDeletingCookieRemovesItemsAndWebspaces(): void
    {
        $cookie = new Cookie($this->createCategory('analytics'), 'google-analytics');
        $cookie->addItem(new CookieItem($cookie, '_ga'));
        $cookie->addItem(new CookieItem($cookie, '_ga_container'));
        $cookie->assignToWebspace('domain-xx');

        $this->entityManager->persist($cookie);
        $this->entityManager->flush();
        self::assertCount(2, $this->entityManager->getRepository(CookieItem::class)->findAll());
        self::assertCount(1, $this->entityManager->getRepository(CookieWebspace::class)->findAll());

        $this->entityManager->remove($cookie);
        $this->entityManager->flush();

        self::assertCount(
            0,
            $this->entityManager->getRepository(CookieItem::class)->findAll(),
            'Items müssen mit dem Cookie cascadiert gelöscht werden'
        );
        self::assertCount(
            0,
            $this->entityManager->getRepository(CookieWebspace::class)->findAll(),
            'Webspace-Zuordnungen müssen mit dem Cookie cascadiert gelöscht werden'
        );
    }

    public function testWebspaceAssignmentMustBeUniquePerCookie(): void
    {
        $cookie = new Cookie($this->createCategory('comfort'), 'comfort-cookie');
        $cookie->assignToWebspace('domain-xx');
        $cookie->assignToWebspace('domain-xx');

        $this->entityManager->persist($cookie);

        $this->expectException(\Doctrine\DBAL\Exception\UniqueConstraintViolationException::class);
        $this->entityManager->flush();
    }

    public function testDuplicateLocaleOnCookieTranslationIsRejected(): void
    {
        $cookie = new Cookie($this->createCategory('comfort'), 'comfort-cookie');
        $cookie->addTranslation(new CookieTranslation($cookie, 'de', 'Komfort-Cookie'));
        $cookie->addTranslation(new CookieTranslation($cookie, 'de', 'Duplikat'));

        $this->entityManager->persist($cookie);

        $this->expectException(\Doctrine\DBAL\Exception\UniqueConstraintViolationException::class);
        $this->entityManager->flush();
    }

    public function testItemNameMustBeUniquePerCookie(): void
    {
        $cookie = new Cookie($this->createCategory('comfort'), 'comfort-cookie');
        $cookie->addItem(new CookieItem($cookie, '_session'));
        $cookie->addItem(new CookieItem($cookie, '_session'));

        $this->entityManager->persist($cookie);

        $this->expectException(\Doctrine\DBAL\Exception\UniqueConstraintViolationException::class);
        $this->entityManager->flush();
    }

    public function testCategoryWithCookiesCannotBeDeleted(): void
    {
        $category = $this->createCategory('analytics');
        $this->entityManager->persist(new Cookie($category, 'analytics-one'));
        $this->entityManager->persist(new Cookie($category, 'analytics-two'));
        $this->entityManager->flush();

        // The guard throws from the Doctrine event, which PHPStan cannot see through remove()
        $exception = null;
        try {
            $this->entityManager->remove($category);
        } catch (\Throwable $caught) {
            $exception = $caught;
        }

        self::assertInstanceOf(CategoryInUseException::class, $exception);
        self::assertSame('analytics', $exception->getCategoryKey());
        self::assertSame(2, $exception->getCookieCount());

        $this->entityManager->clear();
        self::assertCount(1, $this->entityManager->getRepository(TestCategory::class)->findAll());
        self::assertCount(2, $this->getRepository()->findAll());
    }

    public function testCategoryWithoutCookiesCanBeDeleted(): void
    {
        $used = $this->createCategory('analytics');
        $unused = $this->createCategory('comfort', 10);
        $this->entityManager->persist(new Cookie($used, 'analytics-one'));
        $this->entityManager->flush();

        $this->entityManager->remove($unused);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $remaining = $this->entityManager->getRepository(TestCategory::class)->findAll();
        self::assertCount(1, $remaining);
        self::assertSame('analytics', $remaining[0]->getKey());
    }

    private function createCategory(string $key, int $lft = 0): TestCategory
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

    private function getRepository(): CookieRepository
    {
        /** @var CookieRepository */
        return $this->entityManager->getRepository(Cookie::class);
    }
}
