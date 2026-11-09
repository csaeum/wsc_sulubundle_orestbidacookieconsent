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
 * Übersetzter Inhalt eines Cookies je Locale — DSGVO-Auskunftsfelder
 * (title, description, provider, collectedData, purpose, legalBasis,
 * processingLocation, privacyPolicyUrl).
 *
 * Je Cookie und Locale existiert maximal ein Datensatz (Unique-Constraint).
 */
class CookieTranslation
{
    /**
     * Wird von Doctrine per Reflection gesetzt — vor dem Persistieren null.
     */
    private ?int $id = null;

    private Cookie $cookie;

    private string $locale;

    private string $title;

    private ?string $description = null;

    private ?string $provider = null;

    private ?string $collectedData = null;

    private ?string $purpose = null;

    private ?string $legalBasis = null;

    private ?string $processingLocation = null;

    private ?string $privacyPolicyUrl = null;

    public function __construct(Cookie $cookie, string $locale, string $title)
    {
        $this->cookie = $cookie;
        $this->locale = $locale;
        $this->title = $title;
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

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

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

    public function getProvider(): ?string
    {
        return $this->provider;
    }

    public function setProvider(?string $provider): static
    {
        $this->provider = $provider;

        return $this;
    }

    public function getCollectedData(): ?string
    {
        return $this->collectedData;
    }

    public function setCollectedData(?string $collectedData): static
    {
        $this->collectedData = $collectedData;

        return $this;
    }

    public function getPurpose(): ?string
    {
        return $this->purpose;
    }

    public function setPurpose(?string $purpose): static
    {
        $this->purpose = $purpose;

        return $this;
    }

    public function getLegalBasis(): ?string
    {
        return $this->legalBasis;
    }

    public function setLegalBasis(?string $legalBasis): static
    {
        $this->legalBasis = $legalBasis;

        return $this;
    }

    public function getProcessingLocation(): ?string
    {
        return $this->processingLocation;
    }

    public function setProcessingLocation(?string $processingLocation): static
    {
        $this->processingLocation = $processingLocation;

        return $this;
    }

    public function getPrivacyPolicyUrl(): ?string
    {
        return $this->privacyPolicyUrl;
    }

    public function setPrivacyPolicyUrl(?string $privacyPolicyUrl): static
    {
        $this->privacyPolicyUrl = $privacyPolicyUrl;

        return $this;
    }
}
