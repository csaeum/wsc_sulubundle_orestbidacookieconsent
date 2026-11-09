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
 * Consent-Einstellungen eines Webspace (Darstellung, Button-Texte, Rechtstext-Links).
 *
 * Gespeichert werden nur geprüfte Werte (siehe WebspaceConsentSettingsResolver::normalize);
 * fehlende Werte liefert der Resolver aus der Bundle-Konfiguration.
 */
class WebspaceConsentSettings
{
    /**
     * Wird von Doctrine per Reflection gesetzt, vor dem Persistieren null.
     */
    private ?int $id = null;

    /**
     * @param array<string, bool|int|string> $settings
     */
    public function __construct(
        private string $webspaceKey,
        private array $settings = [],
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWebspaceKey(): string
    {
        return $this->webspaceKey;
    }

    /**
     * @return array<string, bool|int|string>
     */
    public function getSettings(): array
    {
        return $this->settings;
    }

    /**
     * @param array<string, bool|int|string> $settings
     */
    public function setSettings(array $settings): static
    {
        $this->settings = $settings;

        return $this;
    }
}
