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

namespace WSC\SuluOrestbidaCookieConsentBundle\EventListener;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Sulu\Bundle\CategoryBundle\Entity\CategoryInterface;
use Sulu\Bundle\CategoryBundle\Entity\CategoryTranslationInterface;
use Sulu\Bundle\HttpCacheBundle\Cache\CacheManagerInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Cache\ConsentCache;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItem;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItemTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieWebspace;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\WebspaceConsentSettings;

/**
 * Entwertet die gecachten Endpunkte, sobald sich Cookies, Webspace-Einstellungen oder Sulu-Kategorien
 * ändern. Gesammelt wird pro Änderung, entwertet wird einmal nach dem Flush, damit ein Speichern mit
 * vielen Datensätzen nur eine Anfrage an den Proxy auslöst.
 */
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::postRemove)]
#[AsDoctrineListener(event: Events::postFlush)]
final class ConsentCacheInvalidator
{
    private bool $dirty = false;

    /**
     * @param CacheManagerInterface|null $cacheManager null ohne aktiven Sulu-HttpCache (z. B. Dev-Umgebung)
     */
    public function __construct(
        private readonly ?CacheManagerInterface $cacheManager,
    ) {
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $this->collect($args->getObject());
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $this->collect($args->getObject());
    }

    public function postRemove(PostRemoveEventArgs $args): void
    {
        $this->collect($args->getObject());
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if (!$this->dirty || null === $this->cacheManager) {
            return;
        }

        $this->dirty = false;

        try {
            $this->cacheManager->invalidateTag(ConsentCache::TAG);
        } catch (\Throwable) {
            // The data is saved already; a failing proxy must not break saving. The entries
            // expire on their own after ConsentCache::PROXY_TTL.
        }
    }

    private function collect(object $entity): void
    {
        if (
            $entity instanceof Cookie
            || $entity instanceof CookieTranslation
            || $entity instanceof CookieItem
            || $entity instanceof CookieItemTranslation
            || $entity instanceof CookieWebspace
            || $entity instanceof WebspaceConsentSettings
            || $entity instanceof CategoryInterface
            || $entity instanceof CategoryTranslationInterface
        ) {
            $this->dirty = true;
        }
    }
}
