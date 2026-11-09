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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Exception;

use PHPUnit\Framework\TestCase;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\CategoryInUseException;

/**
 * Prüft Übersetzungsschlüssel und Parameter der Meldung im Sulu-Admin.
 */
final class CategoryInUseExceptionTest extends TestCase
{
    public function testTranslationKeyExistsInAllAdminTranslations(): void
    {
        foreach (['de', 'en', 'fr'] as $locale) {
            $file = __DIR__ . '/../../src/Resources/translations/admin.' . $locale . '.json';
            $translations = \json_decode((string) \file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);

            self::assertIsArray($translations);
            self::assertArrayHasKey(CategoryInUseException::TRANSLATION_KEY, $translations, $locale);
            self::assertIsString($translations[CategoryInUseException::TRANSLATION_KEY]);
            self::assertStringContainsString('{key}', $translations[CategoryInUseException::TRANSLATION_KEY]);
            self::assertStringContainsString('{count}', $translations[CategoryInUseException::TRANSLATION_KEY]);
        }
    }

    public function testParametersContainKeyAndCount(): void
    {
        $exception = new CategoryInUseException('marketing', 3);

        self::assertSame(CategoryInUseException::TRANSLATION_KEY, $exception->getMessageTranslationKey());
        self::assertSame(['{key}' => 'marketing', '{count}' => 3], $exception->getMessageTranslationParameters());
        self::assertStringContainsString('marketing', $exception->getMessage());
    }
}
