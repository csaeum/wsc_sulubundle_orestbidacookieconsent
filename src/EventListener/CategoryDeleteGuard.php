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
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Events;
use Sulu\Bundle\CategoryBundle\Entity\CategoryInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\CategoryInUseException;

/**
 * Verhindert das Löschen einer Sulu-Kategorie, solange ihr noch Cookies zugeordnet sind.
 *
 * Sulu prüft beim Löschen nur Unterkategorien, keine fremden Verweise. Ohne diese Sperre
 * würde der Fremdschlüssel (ON DELETE RESTRICT) nur einen unverständlichen
 * Datenbankfehler liefern.
 */
#[AsDoctrineListener(event: Events::preRemove)]
final class CategoryDeleteGuard
{
    public function preRemove(PreRemoveEventArgs $args): void
    {
        $category = $args->getObject();
        if (!$category instanceof CategoryInterface) {
            return;
        }

        $cookieCount = $args->getObjectManager()
            ->getRepository(Cookie::class)
            ->count(['category' => $category]);

        if ($cookieCount > 0) {
            throw new CategoryInUseException((string) ($category->getKey() ?? $category->getId()), $cookieCount);
        }
    }
}
