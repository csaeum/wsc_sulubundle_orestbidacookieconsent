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

/**
 * Zuordnung eines Cookies zu einem Sulu-Webspace.
 *
 * Sulu-Webspaces sind XML-Konfiguration (config/webspaces/*.xml), keine
 * Datenbank-Entities — Sulu referenziert sie projektweit per Key-String
 * (z. B. "example"). Diese Entity bildet die n:m-Zuordnung Cookie zu
 * Webspace-Key ab.
 *
 * Fachliche Regel (Default-Deny): Ein Cookie ohne Webspace-Zuordnung ist
 * nirgends sichtbar — explizite Zuordnung ist Pflicht.
 */
class CookieWebspace
{
    /**
     * Wird von Doctrine per Reflection gesetzt — vor dem Persistieren null.
     */
    private ?int $id = null;

    private Cookie $cookie;

    private string $webspaceKey;

    public function __construct(Cookie $cookie, string $webspaceKey)
    {
        $this->cookie = $cookie;
        $this->webspaceKey = $webspaceKey;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCookie(): Cookie
    {
        return $this->cookie;
    }

    public function setCookie(Cookie $cookie): static
    {
        $this->cookie = $cookie;

        return $this;
    }

    public function getWebspaceKey(): string
    {
        return $this->webspaceKey;
    }

    public function setWebspaceKey(string $webspaceKey): static
    {
        $this->webspaceKey = $webspaceKey;

        return $this;
    }
}
