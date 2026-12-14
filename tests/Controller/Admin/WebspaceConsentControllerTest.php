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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Controller\Admin;

use FOS\RestBundle\View\View;
use FOS\RestBundle\View\ViewHandlerInterface;
use Sulu\Component\Rest\Exception\MissingParameterException;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Sulu\Component\Webspace\Webspace;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use WSC\SuluOrestbidaCookieConsentBundle\Admin\WebspaceConsentAdmin;
use WSC\SuluOrestbidaCookieConsentBundle\Controller\Admin\WebspaceConsentController;
use WSC\SuluOrestbidaCookieConsentBundle\DependencyInjection\Configuration;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\WebspaceConsentSettings;
use WSC\SuluOrestbidaCookieConsentBundle\Service\WebspaceConsentSettingsResolver;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Fixtures\TestCategoryTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\OrmTestCase;

/**
 * Funktionstests der Webspace-Consent-API gegen In-Memory-SQLite.
 */
final class WebspaceConsentControllerTest extends OrmTestCase
{
    public function testGetReturnsDefaultsAndCookieGroupsInCategoryOrder(): void
    {
        $this->seedCookies();

        $data = $this->decode($this->createController()->getAction($this->request('domain-xx')));

        self::assertSame('domain-xx', $data['id']);
        self::assertSame('bottom_center', $data['settings']['position']);
        self::assertSame(['necessary', 'analytics'], \array_column($data['cookieGroups'], 'categoryKey'));
        self::assertSame('Notwendig', $data['cookieGroups'][0]['categoryTitle']);
        self::assertSame('analytics', $data['cookieGroups'][1]['categoryTitle']);

        $analytics = $data['cookieGroups'][1]['cookies'][0];
        self::assertSame('Analyse-Tool', $analytics['title']);
        self::assertFalse($analytics['active']);
        self::assertTrue($analytics['assigned']);
        self::assertFalse($data['cookieGroups'][0]['cookies'][0]['assigned']);
    }

    public function testPutStoresNormalizedSettingsAndReplacesCookieSelection(): void
    {
        [$session, $analytics] = $this->seedCookies();

        $data = $this->decode($this->createController()->putAction($this->request('domain-xx', [
            'settings' => ['theme' => 'custom', 'customTextColor' => 'not-a-color', 'unknown' => 1],
            'cookieIds' => [(string) $session->getId(), 999],
        ])));

        self::assertSame('custom', $data['settings']['theme']);
        self::assertSame('#333333', $data['settings']['customTextColor']);

        $this->entityManager->clear();
        $stored = $this->entityManager->getRepository(WebspaceConsentSettings::class)->findOneBy(['webspaceKey' => 'domain-xx']);
        self::assertInstanceOf(WebspaceConsentSettings::class, $stored);
        self::assertSame(['theme' => 'custom'], $stored->getSettings());

        $session = $this->entityManager->find(Cookie::class, $session->getId());
        $analytics = $this->entityManager->find(Cookie::class, $analytics->getId());
        self::assertInstanceOf(Cookie::class, $session);
        self::assertInstanceOf(Cookie::class, $analytics);
        self::assertTrue($session->isAssignedToWebspace('domain-xx'));
        self::assertFalse($analytics->isAssignedToWebspace('domain-xx'));
        // Assignments of other webspaces stay untouched
        self::assertTrue($analytics->isAssignedToWebspace('kunde-xx'));
    }

    public function testPutWithoutCookieIdsKeepsTheSelection(): void
    {
        [, $analytics] = $this->seedCookies();

        $this->createController()->putAction($this->request('domain-xx', ['settings' => ['layout' => 'cloud']]));

        self::assertTrue($analytics->isAssignedToWebspace('domain-xx'));
    }

    public function testUnknownWebspaceIsNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->createController()->getAction($this->request('unbekannt'));
    }

    public function testMissingWebspaceIsRejected(): void
    {
        $this->expectException(MissingParameterException::class);

        $this->createController()->getAction(new Request(query: ['locale' => 'de']));
    }

    public function testPermissionIsCheckedPerWebspace(): void
    {
        $securityChecker = $this->createMock(SecurityCheckerInterface::class);
        $securityChecker->expects(self::once())
            ->method('checkPermission')
            ->with(WebspaceConsentAdmin::getWebspaceSecurityContext('domain-xx'), PermissionTypes::EDIT)
            ->willThrowException(new AccessDeniedException());

        $this->expectException(AccessDeniedException::class);

        $this->createController($securityChecker)->putAction($this->request('domain-xx', ['settings' => []]));
    }

    /**
     * @return array{Cookie, Cookie}
     */
    private function seedCookies(): array
    {
        $necessary = $this->createCategory('necessary', 0);
        $translation = new TestCategoryTranslation();
        $translation->setTranslation('Notwendig');
        $translation->setLocale('de');
        $translation->setCategory($necessary);
        $necessary->addTranslation($translation);
        $this->entityManager->persist($translation);

        $analyticsCategory = $this->createCategory('analytics', 10);

        $session = new Cookie($necessary, 'session');
        $analytics = new Cookie($analyticsCategory, 'analytics-tool');
        $analytics->addTranslation(new CookieTranslation($analytics, 'de', 'Analyse-Tool'));
        $analytics->setActive(false);
        $analytics->assignToWebspace('domain-xx');
        $analytics->assignToWebspace('kunde-xx');

        $this->entityManager->persist($session);
        $this->entityManager->persist($analytics);
        $this->entityManager->flush();

        return [$session, $analytics];
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    private function request(string $webspaceKey, ?array $payload = null): Request
    {
        return new Request(
            query: ['webspace' => $webspaceKey, 'locale' => 'de'],
            server: ['CONTENT_TYPE' => 'application/json'],
            content: null === $payload ? null : \json_encode($payload, \JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        self::assertSame(200, $response->getStatusCode());
        $data = \json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        /** @var array<string, mixed> $data */
        return $data;
    }

    private function createController(?SecurityCheckerInterface $securityChecker = null): WebspaceConsentController
    {
        $viewHandler = $this->createStub(ViewHandlerInterface::class);
        $viewHandler->method('handle')->willReturnCallback(
            static fn (View $view): Response => new JsonResponse($view->getData(), $view->getStatusCode() ?? 200),
        );

        $webspaceManager = $this->createStub(WebspaceManagerInterface::class);
        $webspaceManager->method('findWebspaceByKey')->willReturnCallback(static function (?string $key): ?Webspace {
            if (!\in_array($key, ['domain-xx', 'kunde-xx'], true)) {
                return null;
            }
            $webspace = new Webspace();
            $webspace->setKey($key);

            return $webspace;
        });

        /** @var array<string, mixed> $config */
        $config = (new Processor())->processConfiguration(new Configuration(), []);

        return new WebspaceConsentController(
            $viewHandler,
            $this->entityManager,
            $securityChecker ?? $this->createStub(SecurityCheckerInterface::class),
            $webspaceManager,
            new WebspaceConsentSettingsResolver($this->entityManager, $config),
        );
    }
}
