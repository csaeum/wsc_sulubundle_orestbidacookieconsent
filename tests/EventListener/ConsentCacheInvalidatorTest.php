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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\HttpCacheBundle\Cache\CacheManagerInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\WebspaceConsentSettings;
use WSC\SuluOrestbidaCookieConsentBundle\EventListener\ConsentCacheInvalidator;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures\TestCategory;

/**
 * Prüft, wann der Cache entwertet wird: einmal pro Flush und nur für Daten des Bundles.
 */
final class ConsentCacheInvalidatorTest extends TestCase
{
    public function testSettingsChangeInvalidatesTheTagOncePerFlush(): void
    {
        $manager = $this->createMock(CacheManagerInterface::class);
        $manager->expects(self::once())->method('invalidateTag')->with('wsc-consent');
        $listener = new ConsentCacheInvalidator($manager);
        $em = $this->createStub(EntityManagerInterface::class);

        $listener->postUpdate(new PostUpdateEventArgs(new WebspaceConsentSettings('website'), $em));
        $listener->postPersist(new PostPersistEventArgs(new WebspaceConsentSettings('website'), $em));
        $listener->postFlush(new PostFlushEventArgs($em));
        // The second flush has nothing new to report
        $listener->postFlush(new PostFlushEventArgs($em));
    }

    public function testRemovedCookieInvalidates(): void
    {
        $manager = $this->createMock(CacheManagerInterface::class);
        $manager->expects(self::once())->method('invalidateTag')->with('wsc-consent');
        $listener = new ConsentCacheInvalidator($manager);
        $em = $this->createStub(EntityManagerInterface::class);

        $listener->postRemove(new PostRemoveEventArgs(new Cookie(new TestCategory(), 'cc_test'), $em));
        $listener->postFlush(new PostFlushEventArgs($em));
    }

    public function testForeignEntityDoesNotInvalidate(): void
    {
        $manager = $this->createMock(CacheManagerInterface::class);
        $manager->expects(self::never())->method('invalidateTag');
        $listener = new ConsentCacheInvalidator($manager);
        $em = $this->createStub(EntityManagerInterface::class);

        $listener->postUpdate(new PostUpdateEventArgs(new \stdClass(), $em));
        $listener->postFlush(new PostFlushEventArgs($em));
    }

    public function testWithoutHttpCacheNothingHappens(): void
    {
        $listener = new ConsentCacheInvalidator(null);
        $em = $this->createStub(EntityManagerInterface::class);

        $listener->postUpdate(new PostUpdateEventArgs(new WebspaceConsentSettings('website'), $em));
        $listener->postFlush(new PostFlushEventArgs($em));

        $this->addToAssertionCount(1);
    }

    public function testFailingProxyDoesNotBreakSaving(): void
    {
        $manager = $this->createStub(CacheManagerInterface::class);
        $manager->method('invalidateTag')->willThrowException(new \RuntimeException('proxy down'));
        $listener = new ConsentCacheInvalidator($manager);
        $em = $this->createStub(EntityManagerInterface::class);

        $listener->postUpdate(new PostUpdateEventArgs(new WebspaceConsentSettings('website'), $em));
        $listener->postFlush(new PostFlushEventArgs($em));

        $this->addToAssertionCount(1);
    }
}
