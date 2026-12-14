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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures;

use Sulu\Bundle\CategoryBundle\Entity\Category;

/**
 * Konkrete Kategorie-Entity für die Standalone-SQLite-Tests: Sulus
 * Category ist eine Mapped Superclass, im Test-ORM wird sie über diese
 * Klasse plus ResolveTargetEntityListener greifbar.
 */
class TestCategory extends Category
{
}
