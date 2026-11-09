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

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * Einzelnes Sub-Cookie je Dienst, wie es im Banner in der Detailtabelle
 * angezeigt wird. Wird mit dem Cookie cascadiert gelöscht.
 */
class CookieItem
{
    /**
     * Wird von Doctrine per Reflection gesetzt — vor dem Persistieren null.
     */
    private ?int $id = null;

    private Cookie $cookie;

    private string $name;

    private int $position = 0;

    /**
     * @var Collection<int, CookieItemTranslation>
     */
    private Collection $translations;

    public function __construct(Cookie $cookie, string $name)
    {
        $this->cookie = $cookie;
        $this->name = $name;
        $this->translations = new ArrayCollection();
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

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    /**
     * @return Collection<int, CookieItemTranslation>
     */
    public function getTranslations(): Collection
    {
        return $this->translations;
    }

    public function addTranslation(CookieItemTranslation $translation): static
    {
        if (!$this->translations->contains($translation)) {
            $this->translations->add($translation);
            $translation->setItem($this);
        }

        return $this;
    }

    public function removeTranslation(CookieItemTranslation $translation): static
    {
        $this->translations->removeElement($translation);

        return $this;
    }

    public function findTranslationByLocale(string $locale): ?CookieItemTranslation
    {
        /** @var CookieItemTranslation|null $translation */
        $translation = $this->translations->filter(
            static fn (CookieItemTranslation $t): bool => $t->getLocale() === $locale
        )->first() ?: null;

        return $translation;
    }
}
