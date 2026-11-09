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
 * Übersetzter Inhalt eines Cookie-Items je Locale (duration, description).
 *
 * Je Item und Locale existiert maximal ein Datensatz (Unique-Constraint).
 */
class CookieItemTranslation
{
    /**
     * Wird von Doctrine per Reflection gesetzt — vor dem Persistieren null.
     */
    private ?int $id = null;

    private CookieItem $item;

    private string $locale;

    private ?string $duration = null;

    private ?string $description = null;

    public function __construct(CookieItem $item, string $locale)
    {
        $this->item = $item;
        $this->locale = $locale;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getItem(): CookieItem
    {
        return $this->item;
    }

    public function setItem(CookieItem $item): static
    {
        $this->item = $item;

        return $this;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getDuration(): ?string
    {
        return $this->duration;
    }

    public function setDuration(?string $duration): static
    {
        $this->duration = $duration;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }
}
