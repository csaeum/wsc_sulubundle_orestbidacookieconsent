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
 * Der Import wird abgelehnt, weil bereits Cookies oder Webspace-Einstellungen gepflegt sind
 * (HTTP 409). Gepflegte Daten werden nie überschrieben.
 */
final class ConfigurationNotEmptyException extends \RuntimeException implements TranslationErrorMessageExceptionInterface
{
    public const TRANSLATION_KEY = 'wsc.cookie_consent_import_not_empty';

    public function __construct()
    {
        parent::__construct('The consent configuration is not empty, the import only runs on an empty installation.');
    }

    public function getMessageTranslationKey(): string
    {
        return self::TRANSLATION_KEY;
    }

    /**
     * @return array<string, string>
     */
    public function getMessageTranslationParameters(): array
    {
        return [];
    }
}
