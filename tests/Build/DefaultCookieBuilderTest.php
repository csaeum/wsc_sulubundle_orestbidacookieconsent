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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Build;

use Massive\Bundle\BuildBundle\Build\BuilderContext;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use WSC\SuluOrestbidaCookieConsentBundle\Build\DefaultCookieBuilder;
use WSC\SuluOrestbidaCookieConsentBundle\DataImport\DefaultCookieImporter;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\OrmTestCase;

/**
 * Prüft den sulu:build-Schritt, auch ohne Consent-Kategorien.
 */
final class DefaultCookieBuilderTest extends OrmTestCase
{
    public function testBuildImportsDefaults(): void
    {
        foreach (Configuration::CONSENT_CATEGORIES as $index => $key) {
            $this->createCategory($key, $index * 2);
        }
        $this->entityManager->flush();

        $output = $this->build();

        self::assertStringContainsString('imported', $output);
        self::assertGreaterThan(0, $this->entityManager->getRepository(Cookie::class)->count([]));
    }

    public function testBuildWithoutCategoriesIsSkippedNotFailed(): void
    {
        $output = $this->build();

        self::assertStringContainsString('wsc:cookie-consent:import-defaults', $output);
        self::assertSame(0, $this->entityManager->getRepository(Cookie::class)->count([]));
    }

    public function testRunsAfterDatabaseStep(): void
    {
        $builder = new DefaultCookieBuilder(new DefaultCookieImporter($this->entityManager));

        self::assertSame('wsc_cookie_consent_defaults', $builder->getName());
        self::assertSame(['database'], $builder->getDependencies());
    }

    private function build(): string
    {
        $output = new BufferedOutput();
        $builder = new DefaultCookieBuilder(new DefaultCookieImporter($this->entityManager));
        $builder->setContext(new BuilderContext(new ArrayInput([]), $output));
        $builder->build();

        return $output->fetch();
    }
}
