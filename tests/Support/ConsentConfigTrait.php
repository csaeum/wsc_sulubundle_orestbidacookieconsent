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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Support;

use Sulu\Route\Application\Routing\Generator\RouteGeneratorInterface;
use Sulu\Route\Domain\Repository\RouteRepositoryInterface;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Contracts\Translation\TranslatorInterface;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItem;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItemTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Frontend\ConsentConfigBuilder;
use WSC\SuluOrestbidaCookieConsentBundle\Service\LegalUrlResolver;
use WSC\SuluOrestbidaCookieConsentBundle\Service\WebspaceConsentSettingsResolver;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures\TestCategory;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures\TestCategoryTranslation;

/**
 * Gemeinsame Bausteine für Tests der Banner-Konfiguration (nur in OrmTestCase verwenden).
 */
trait ConsentConfigTrait
{
    /**
     * @param array<string, mixed> $bundleConfig
     */
    private function createBuilder(array $bundleConfig = [], ?LegalUrlResolver $legalUrlResolver = null): ConsentConfigBuilder
    {
        /** @var array<string, mixed> $config */
        $config = (new Processor())->processConfiguration(new Configuration(), [$bundleConfig]);

        // The stub makes locale and key visible in every text
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(
            static fn (string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string => $locale . ':' . $id,
        );

        return new ConsentConfigBuilder(
            $this->entityManager,
            new WebspaceConsentSettingsResolver($this->entityManager, $config),
            $translator,
            $legalUrlResolver ?? new LegalUrlResolver(
                $this->createStub(RouteRepositoryInterface::class),
                $this->createStub(RouteGeneratorInterface::class),
            ),
        );
    }

    /**
     * Webspace domain-xx: Analyse-Cookie (de/en, mit Item) und notwendiger Cookie (nur de),
     * dazu ein inaktiver und ein nicht zugeordneter Cookie.
     */
    private function seedBannerCookies(): void
    {
        $necessary = $this->createCategory('necessary', 0);
        $this->translateCategory($necessary, 'de', 'Notwendig');
        $this->translateCategory($necessary, 'en', 'Necessary');
        $analytics = $this->createCategory('analytics', 4);
        $this->translateCategory($analytics, 'de', 'Statistik');

        $tool = new Cookie($analytics, 'analytics-tool');
        $tool->setScriptUrl('https://cdn.domain.xx/tag.js');
        $tool->assignToWebspace('domain-xx');
        $de = new CookieTranslation($tool, 'de', 'Analyse-Tool');
        $de->setProvider('Beispiel-Anbieter GmbH');
        $tool->addTranslation($de);
        $tool->addTranslation(new CookieTranslation($tool, 'en', 'Analytics tool'));
        $item = new CookieItem($tool, '_at');
        $itemDe = new CookieItemTranslation($item, 'de');
        $itemDe->setDuration('2 Jahre');
        $item->addTranslation($itemDe);
        $itemEn = new CookieItemTranslation($item, 'en');
        $itemEn->setDuration('2 years');
        $item->addTranslation($itemEn);
        $tool->addItem($item);

        $session = new Cookie($necessary, 'session');
        $session->assignToWebspace('domain-xx');
        $session->addTranslation(new CookieTranslation($session, 'de', 'Sitzung'));

        $inactive = new Cookie($analytics, 'inactive');
        $inactive->setActive(false);
        $inactive->assignToWebspace('domain-xx');
        $inactive->addTranslation(new CookieTranslation($inactive, 'de', 'Inaktiv'));

        $unassigned = new Cookie($analytics, 'unassigned');
        $unassigned->addTranslation(new CookieTranslation($unassigned, 'de', 'Nicht zugeordnet'));

        foreach ([$tool, $session, $inactive, $unassigned] as $cookie) {
            $this->entityManager->persist($cookie);
        }
        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    private function translateCategory(TestCategory $category, string $locale, string $title): void
    {
        $translation = new TestCategoryTranslation();
        $translation->setTranslation($title);
        $translation->setLocale($locale);
        $translation->setCategory($category);
        $category->addTranslation($translation);
        $this->entityManager->persist($translation);
    }
}
