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

namespace WSC\SuluOrestbidaCookieConsentBundle\Exception;

use Sulu\Component\Rest\Exception\TranslationErrorMessageExceptionInterface;

/**
 * Die zu importierende Konfigurationsdatei ist ungültig (HTTP 400). Die Meldung nennt die
 * konkrete Stelle; der Import bricht ab, ohne Daten zu schreiben.
 */
final class InvalidConfigurationFileException extends \InvalidArgumentException implements TranslationErrorMessageExceptionInterface
{
    public const TRANSLATION_KEY = 'wsc.cookie_consent_import_invalid';

    public function getMessageTranslationKey(): string
    {
        return self::TRANSLATION_KEY;
    }

    /**
     * @return array<string, string>
     */
    public function getMessageTranslationParameters(): array
    {
        return ['{detail}' => $this->getMessage()];
    }
}
