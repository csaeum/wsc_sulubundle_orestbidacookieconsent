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
 * Signalisiert, dass eine Kategorie nicht gelöscht werden darf, weil ihr noch Cookies
 * zugeordnet sind. Der Sulu-Admin zeigt die übersetzte Meldung an (HTTP 409).
 */
final class CategoryInUseException extends \RuntimeException implements TranslationErrorMessageExceptionInterface
{
    public const TRANSLATION_KEY = 'wsc.cookie_consent_category_in_use';

    public function __construct(
        private readonly string $categoryKey,
        private readonly int $cookieCount,
    ) {
        parent::__construct(\sprintf(
            'The category "%s" cannot be deleted, it is still used by %d cookie(s).',
            $categoryKey,
            $cookieCount,
        ));
    }

    public function getCategoryKey(): string
    {
        return $this->categoryKey;
    }

    public function getCookieCount(): int
    {
        return $this->cookieCount;
    }

    public function getMessageTranslationKey(): string
    {
        return self::TRANSLATION_KEY;
    }

    /**
     * @return array<string, string|int>
     */
    public function getMessageTranslationParameters(): array
    {
        return ['{key}' => $this->categoryKey, '{count}' => $this->cookieCount];
    }
}
