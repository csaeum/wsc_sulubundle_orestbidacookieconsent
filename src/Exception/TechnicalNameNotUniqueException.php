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
 * Signalisiert, dass der technische Name bereits von einem anderen Cookie verwendet wird.
 * Der Sulu-Admin zeigt die übersetzte Meldung an (HTTP 409).
 */
final class TechnicalNameNotUniqueException extends \RuntimeException implements TranslationErrorMessageExceptionInterface
{
    public const TRANSLATION_KEY = 'wsc.cookie_consent_technical_name_not_unique';

    public function __construct(private readonly string $technicalName)
    {
        parent::__construct(\sprintf('The technical name "%s" is already used by another cookie.', $technicalName));
    }

    public function getTechnicalName(): string
    {
        return $this->technicalName;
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
        return ['{name}' => $this->technicalName];
    }
}
