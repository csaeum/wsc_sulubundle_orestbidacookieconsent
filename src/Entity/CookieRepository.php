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
     * Alle aktiven Cookies eines Webspace, gruppiert nach dem Key der Sulu-Kategorie
     * — Ausgangspunkt für die Banner-Ausgabe im Frontend.
     *
     * Übersetzungen (Cookie, Kategorie und Items) werden in **allen** Sprachen vorab
     * geladen: Ein auf eine Locale gefilterter Fetch-Join würde die Collections nur
     * teilweise befüllen, der Sprach-Fallback wäre dann unmöglich. Kategorien sind
     * nach Baumposition (lft), Cookies und Items nach position sortiert.
     *
     * Default-Deny: Nur Cookies, die dem Webspace explizit zugeordnet sind.
     *
     * @return array<string, list<Cookie>> Schlüssel: Key der Sulu-Kategorie
     */
    public function findActiveGroupedByCategory(string $webspaceKey): array
    {
        /** @var list<Cookie> $cookies */
        $cookies = $this->createQueryBuilder('cookie')
            ->innerJoin('cookie.category', 'category')
            ->addSelect('category')
            ->leftJoin('category.translations', 'categoryTranslation')
            ->addSelect('categoryTranslation')
            ->leftJoin('cookie.translations', 'translation')
            ->addSelect('translation')
            ->leftJoin('cookie.items', 'item')
            ->addSelect('item')
            ->leftJoin('item.translations', 'itemTranslation')
            ->addSelect('itemTranslation')
            ->innerJoin('cookie.webspaces', 'webspace', 'WITH', 'webspace.webspaceKey = :webspaceKey')
            ->where('cookie.active = true')
            ->orderBy('category.lft', 'ASC')
            ->addOrderBy('cookie.position', 'ASC')
            ->addOrderBy('cookie.technicalName', 'ASC')
            ->addOrderBy('item.position', 'ASC')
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
     * Einzelabfrage über den technischen Namen (Eindeutigkeitsprüfung im Admin).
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
}
