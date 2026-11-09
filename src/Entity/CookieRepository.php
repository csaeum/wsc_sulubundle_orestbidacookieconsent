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

namespace WSC\SuluOrestbidaCookieConsentBundle\Entity;

use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<Cookie>
 */
final class CookieRepository extends EntityRepository
{
    /**
     * Alle aktiven Cookies, gruppiert nach dem Key der Sulu-Kategorie
     * — Ausgangspunkt für die Banner-Ausgabe im Frontend.
     *
     * Übersetzungen (Cookie, Kategorie und Items) der angegebenen Locale
     * werden vorab geladen; Kategorien sind nach ihrer Baumposition (lft),
     * Cookies und Items nach position sortiert.
     *
     * Default-Deny: Nur Cookies, die dem angegebenen Webspace-Key
     * explizit zugeordnet sind. Ein Cookie ohne Zuordnung erscheint nirgends.
     *
     * @param string $webspaceKey Sulu-Webspace-Key, z. B. "example"
     *
     * @return array<string, list<Cookie>> Schlüssel: Key der Sulu-Kategorie
     */
    public function findActiveGroupedByCategory(string $locale, string $webspaceKey): array
    {
        /** @var list<Cookie> $cookies */
        $cookies = $this->createQueryBuilder('cookie')
            ->innerJoin('cookie.category', 'category')
            ->addSelect('category')
            ->leftJoin('category.translations', 'categoryTranslation', 'WITH', 'categoryTranslation.locale = :locale')
            ->addSelect('categoryTranslation')
            ->leftJoin('cookie.translations', 'translation', 'WITH', 'translation.locale = :locale')
            ->addSelect('translation')
            ->leftJoin('cookie.items', 'item')
            ->addSelect('item')
            ->leftJoin('item.translations', 'itemTranslation', 'WITH', 'itemTranslation.locale = :locale')
            ->addSelect('itemTranslation')
            ->innerJoin('cookie.webspaces', 'webspace', 'WITH', 'webspace.webspaceKey = :webspaceKey')
            ->where('cookie.active = true')
            ->orderBy('category.lft', 'ASC')
            ->addOrderBy('cookie.position', 'ASC')
            ->addOrderBy('item.position', 'ASC')
            ->setParameter('locale', $locale)
            ->setParameter('webspaceKey', $webspaceKey)
            ->getQuery()
            ->getResult();

        $grouped = [];
        foreach ($cookies as $cookie) {
            $grouped[(string) $cookie->getCategory()->getKey()][] = $cookie;
        }

        return $grouped;
    }

    /**
     * Einzelabfrage für Import/Export (Aktualisierung anhand des
     * technischen Namens statt Duplizieren).
     */
    public function findOneByTechnicalName(string $technicalName): ?Cookie
    {
        /** @var Cookie|null */
        return $this->createQueryBuilder('cookie')
            ->where('cookie.technicalName = :technicalName')
            ->setParameter('technicalName', $technicalName)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findOneByTechnicalNameWithLocale(string $technicalName, string $locale): ?Cookie
    {
        /** @var Cookie|null */
        return $this->createQueryBuilder('cookie')
            ->leftJoin('cookie.translations', 'translation', 'WITH', 'translation.locale = :locale')
            ->addSelect('translation')
            ->where('cookie.technicalName = :technicalName')
            ->setParameter('technicalName', $technicalName)
            ->setParameter('locale', $locale)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
