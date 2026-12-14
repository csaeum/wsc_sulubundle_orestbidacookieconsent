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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Frontend;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Asset\PathPackage;
use Symfony\Component\Asset\VersionStrategy\EmptyVersionStrategy;
use Symfony\Component\Asset\VersionStrategy\StaticVersionStrategy;
use WSC\SuluOrestbidaCookieConsentBundle\Frontend\AssetUrlGenerator;

/**
 * Prüft die Asset-URLs mit Inhalts-Hash.
 */
final class AssetUrlGeneratorTest extends TestCase
{
    public function testKnownFileGetsTheHashAsVersionParameter(): void
    {
        $generator = $this->createGenerator(['wsc-cookie-consent.js' => 'abc1234567']);

        self::assertSame(
            '/bundles/wscsuluorestbidacookieconsent/cookieconsent/wsc-cookie-consent.js?v=abc1234567',
            $generator->generate('wsc-cookie-consent.js'),
        );
    }

    public function testUnknownFileKeepsThePlainUrl(): void
    {
        self::assertSame(
            '/bundles/wscsuluorestbidacookieconsent/cookieconsent/other.js',
            $this->createGenerator(['wsc-cookie-consent.js' => 'abc1234567'])->generate('other.js'),
        );
    }

    public function testSameHashGivesTheSameUrlAndAChangedHashGivesANewOne(): void
    {
        $before = $this->createGenerator(['a.js' => 'aaaaaaaaaa'])->generate('a.js');
        $unchanged = $this->createGenerator(['a.js' => 'aaaaaaaaaa'])->generate('a.js');
        $changed = $this->createGenerator(['a.js' => 'bbbbbbbbbb'])->generate('a.js');

        self::assertSame($before, $unchanged);
        self::assertNotSame($before, $changed);
    }

    public function testProjectVersionParameterIsKept(): void
    {
        $generator = new AssetUrlGenerator(
            new Packages(new PathPackage('/', new StaticVersionStrategy('proj', '%s?p=%s'))),
            ['a.js' => 'abc1234567'],
        );

        self::assertSame(
            '/bundles/wscsuluorestbidacookieconsent/cookieconsent/a.js?p=proj&v=abc1234567',
            $generator->generate('a.js'),
        );
    }

    /**
     * @param array<string, string> $versions
     */
    private function createGenerator(array $versions): AssetUrlGenerator
    {
        return new AssetUrlGenerator(new Packages(new PathPackage('/', new EmptyVersionStrategy())), $versions);
    }
}
