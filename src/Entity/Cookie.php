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
use Sulu\Bundle\CategoryBundle\Entity\CategoryInterface;

/**
 * Ein Cookie beziehungsweise ein Dienst mit allen für die DSGVO-Auskunft
 * nötigen Angaben — Abbildung der Felder aus dem Shopware-Plugin
 * (CookieDefinition/CookieEntity), übersetzbar wo nötig.
 *
 * Die Kategorie ist eine Sulu-eigene Kategorie mit festem Key
 * (necessary, comfort, analytics, marketing, socialmedia). Solange ihr Cookies zugeordnet
 * sind, lässt sie sich nicht löschen (CategoryDeleteGuard, ON DELETE RESTRICT).
 */
class Cookie
{
    /**
     * Wird von Doctrine per Reflection gesetzt — vor dem Persistieren null.
     */
    private ?int $id = null;

    private CategoryInterface $category;

    private string $technicalName;

    private ?string $regexPattern = null;

    private ?string $type = null;

    private ?string $scriptUrl = null;

    private ?string $cookieDuration = null;

    private bool $active = true;

    private int $position = 0;

    /**
     * @var Collection<int, CookieTranslation>
     */
    private Collection $translations;

    /**
     * @var Collection<int, CookieItem>
     */
    private Collection $items;

    /**
     * Webspace-Zuordnungen — Default-Deny: ohne Eintrag ist der
     * Cookie nirgends sichtbar.
     *
     * @var Collection<int, CookieWebspace>
     */
    private Collection $webspaces;

    public function __construct(CategoryInterface $category, string $technicalName)
    {
        $this->category = $category;
        $this->technicalName = $technicalName;
        $this->translations = new ArrayCollection();
        $this->items = new ArrayCollection();
        $this->webspaces = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCategory(): CategoryInterface
    {
        return $this->category;
    }

    public function setCategory(CategoryInterface $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getTechnicalName(): string
    {
        return $this->technicalName;
    }

    public function getRegexPattern(): ?string
    {
        return $this->regexPattern;
    }

    public function setRegexPattern(?string $regexPattern): static
    {
        $this->regexPattern = $regexPattern;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getScriptUrl(): ?string
    {
        return $this->scriptUrl;
    }

    public function setScriptUrl(?string $scriptUrl): static
    {
        $this->scriptUrl = $scriptUrl;

        return $this;
    }

    public function getCookieDuration(): ?string
    {
        return $this->cookieDuration;
    }

    public function setCookieDuration(?string $cookieDuration): static
    {
        $this->cookieDuration = $cookieDuration;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): static
    {
        $this->active = $active;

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
     * @return Collection<int, CookieTranslation>
     */
    public function getTranslations(): Collection
    {
        return $this->translations;
    }

    public function addTranslation(CookieTranslation $translation): static
    {
        if (!$this->translations->contains($translation)) {
            $this->translations->add($translation);
            $translation->setCookie($this);
        }

        return $this;
    }

    public function removeTranslation(CookieTranslation $translation): static
    {
        $this->translations->removeElement($translation);

        return $this;
    }

    public function findTranslationByLocale(string $locale): ?CookieTranslation
    {
        /** @var CookieTranslation|null $translation */
        $translation = $this->translations->filter(
            static fn (CookieTranslation $t): bool => $t->getLocale() === $locale
        )->first() ?: null;

        return $translation;
    }

    /**
     * Items sortiert nach position — stabile Reihenfolge für die
     * Banner-Detailtabelle, unabhängig vom Ladezeitpunkt.
     *
     * @return Collection<int, CookieItem>
     */
    public function getItems(): Collection
    {
        $items = $this->items->toArray();
        \usort($items, static fn (CookieItem $a, CookieItem $b): int => $a->getPosition() <=> $b->getPosition());

        return new ArrayCollection($items);
    }

    public function addItem(CookieItem $item): static
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setCookie($this);
        }

        return $this;
    }

    public function removeItem(CookieItem $item): static
    {
        $this->items->removeElement($item);

        return $this;
    }

    /**
     * @return Collection<int, CookieWebspace>
     */
    public function getWebspaces(): Collection
    {
        return $this->webspaces;
    }

    public function addWebspace(CookieWebspace $webspace): static
    {
        if (!$this->webspaces->contains($webspace)) {
            $this->webspaces->add($webspace);
            $webspace->setCookie($this);
        }

        return $this;
    }

    public function removeWebspace(CookieWebspace $webspace): static
    {
        $this->webspaces->removeElement($webspace);

        return $this;
    }

    /**
     * Kurzform: Zuordnung per Webspace-Key anlegen.
     */
    public function assignToWebspace(string $webspaceKey): static
    {
        return $this->addWebspace(new CookieWebspace($this, $webspaceKey));
    }

    public function isAssignedToWebspace(string $webspaceKey): bool
    {
        return $this->webspaces->exists(
            static fn (int $key, CookieWebspace $w): bool => $w->getWebspaceKey() === $webspaceKey
        );
    }
}
