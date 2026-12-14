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
use Sulu\Component\Rest\ListBuilder\Doctrine\DoctrineListBuilderFactoryInterface;
use Sulu\Component\Rest\ListBuilder\Metadata\FieldDescriptorFactoryInterface;
use Sulu\Component\Rest\RestHelperInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use WSC\SuluOrestbidaCookieConsentBundle\Admin\WSCSuluOrestbidaCookieConsentAdmin;
use WSC\SuluOrestbidaCookieConsentBundle\Controller\Admin\CookieController;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItem;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItemTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\TechnicalNameNotUniqueException;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\OrmTestCase;

/**
 * Funktionstests der Admin-API für Cookies gegen In-Memory-SQLite.
 */
final class CookieControllerTest extends OrmTestCase
{
    public function testPostCreatesCookieWithTranslationItemsAndWebspaces(): void
    {
        $category = $this->createCategory('analytics');
        $this->entityManager->flush();

        $response = $this->createController()->postAction($this->jsonRequest([
            'technicalName' => ' analytics-tool ',
            'categoryId' => $category->getId(),
            'title' => 'Analyse-Tool',
            'provider' => 'Beispiel-Anbieter GmbH',
            'privacyPolicyUrl' => 'https://anbieter.domain.xx/datenschutz',
            'scriptUrl' => 'https://cdn.domain.xx/tag.js',
            'active' => true,
            'webspaces' => ['domain-xx', 'domain-xx', ''],
            'items' => [['_type' => 'default', 'name' => '_at', 'duration' => '2 Jahre']],
        ]));

        self::assertSame(201, $response->getStatusCode());
        $data = $this->decode($response);
        self::assertSame('analytics-tool', $data['technicalName']);
        self::assertSame('analytics', $data['categoryKey']);
        self::assertSame('Analyse-Tool', $data['title']);
        self::assertSame(['domain-xx'], $data['webspaces']);
        self::assertSame(['de'], $data['availableLocales']);

        $this->entityManager->clear();
        $cookie = $this->entityManager->getRepository(Cookie::class)->findOneBy(['technicalName' => 'analytics-tool']);
        self::assertInstanceOf(Cookie::class, $cookie);
        self::assertSame('https://cdn.domain.xx/tag.js', $cookie->getScriptUrl());
        self::assertCount(1, $cookie->getItems());
        self::assertTrue($cookie->isAssignedToWebspace('domain-xx'));
    }

    public function testPostWithoutCategoryIsRejected(): void
    {
        $this->expectException(MissingParameterException::class);

        $this->createController()->postAction($this->jsonRequest(['technicalName' => 'no-category', 'title' => 'X']));
    }

    public function testPostWithoutTechnicalNameIsRejected(): void
    {
        $category = $this->createCategory('comfort');
        $this->entityManager->flush();

        $this->expectException(MissingParameterException::class);

        $this->createController()->postAction($this->jsonRequest(['technicalName' => '  ', 'categoryId' => $category->getId()]));
    }

    public function testPostWithDuplicateTechnicalNameIsRejected(): void
    {
        $cookie = $this->seedCookieWithItem();

        $this->expectException(TechnicalNameNotUniqueException::class);

        $this->createController()->postAction($this->jsonRequest([
            'technicalName' => $cookie->getTechnicalName(),
            'categoryId' => $cookie->getCategory()->getId(),
            'title' => 'Duplikat',
        ]));
    }

    public function testPutCreatesUpdatesSortsAndRemovesItems(): void
    {
        [$cookie, $itemId] = $this->seedCookieWithItemId();

        $response = $this->createController()->putAction($this->idOf($cookie), $this->jsonRequest([
            'title' => 'Analyse-Tool',
            'items' => [
                // rename the existing item and keep its id
                ['_type' => 'default', 'id' => $itemId, 'name' => '_at_2', 'duration' => '2 Jahre'],
                // new item without id
                ['_type' => 'default', 'name' => '_atid', 'duration' => '24 Stunden', 'description' => 'Kurzlebig'],
                // entries without name are ignored
                ['_type' => 'default', 'name' => ''],
            ],
        ]));

        self::assertSame(200, $response->getStatusCode());
        $data = $this->decode($response);
        self::assertSame(['_at_2', '_atid'], \array_column($data['items'], 'name'));
        self::assertSame($itemId, $data['items'][0]['id']);
        self::assertSame('Kurzlebig', $data['items'][1]['description']);

        // Removing an item from the list deletes it
        $response = $this->createController()->putAction($this->idOf($cookie), $this->jsonRequest([
            'items' => [['_type' => 'default', 'id' => $itemId, 'name' => '_at_2']],
        ]));
        self::assertSame(['_at_2'], \array_column($this->decode($response)['items'], 'name'));

        $this->entityManager->clear();
        self::assertCount(1, $this->entityManager->getRepository(CookieItem::class)->findAll());
    }

    public function testPutChangesCategoryButKeepsTechnicalName(): void
    {
        $cookie = $this->seedCookieWithItem();
        $marketing = $this->createCategory('marketing', 10);
        $this->entityManager->flush();

        $data = $this->decode($this->createController()->putAction($this->idOf($cookie), $this->jsonRequest([
            'technicalName' => 'renamed',
            'categoryId' => $marketing->getId(),
        ])));

        self::assertSame('analytics-tool', $data['technicalName']);
        self::assertSame('marketing', $data['categoryKey']);
    }

    public function testPutAddsTranslationForAnotherLocale(): void
    {
        $cookie = $this->seedCookieWithItem();

        $data = $this->decode($this->createController()->putAction(
            $this->idOf($cookie),
            $this->jsonRequest(['title' => 'Analytics tool', 'purpose' => 'Statistics'], 'en'),
        ));

        self::assertSame('Analytics tool', $data['title']);
        self::assertSame(['de', 'en'], $data['availableLocales']);
        self::assertSame('Analyse-Tool', $cookie->findTranslationByLocale('de')?->getTitle());
    }

    public function testPutReplacesWebspaceAssignment(): void
    {
        $cookie = $this->seedCookieWithItem();
        $cookie->assignToWebspace('domain-xx');
        $this->entityManager->flush();

        $data = $this->decode($this->createController()->putAction(
            $this->idOf($cookie),
            $this->jsonRequest(['webspaces' => ['kunde-xx']]),
        ));

        self::assertSame(['kunde-xx'], $data['webspaces']);
    }

    public function testGetSerializesItemsAndAvailableLocales(): void
    {
        $cookie = $this->seedCookieWithItem();
        $cookie->addTranslation(new CookieTranslation($cookie, 'en', 'Analytics tool'));
        $this->entityManager->flush();

        $response = $this->createController()->getAction($this->idOf($cookie), new Request(query: ['locale' => 'de']));
        $data = $this->decode($response);

        self::assertSame(['de', 'en'], $data['availableLocales']);
        self::assertSame('Analyse-Tool', $data['title']);
        self::assertSame([['_type' => 'default', 'id' => $data['items'][0]['id'], 'name' => '_at', 'duration' => '2 Jahre', 'description' => null]], $data['items']);
    }

    public function testGetWithoutLocaleIsRejected(): void
    {
        $cookie = $this->seedCookieWithItem();

        $this->expectException(MissingParameterException::class);

        $this->createController()->getAction($this->idOf($cookie), new Request());
    }

    public function testDeleteRemovesCookie(): void
    {
        $cookie = $this->seedCookieWithItem();
        $id = $this->idOf($cookie);

        $response = $this->createController()->deleteAction($id);

        self::assertSame(204, $response->getStatusCode());
        $this->entityManager->clear();
        self::assertNull($this->entityManager->find(Cookie::class, $id));
        self::assertCount(0, $this->entityManager->getRepository(CookieItem::class)->findAll());
    }

    public function testUnknownCookieIsNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->createController()->deleteAction(999);
    }

    public function testSecurityContext(): void
    {
        self::assertSame(
            WSCSuluOrestbidaCookieConsentAdmin::SECURITY_CONTEXT,
            $this->createController()->getSecurityContext(),
        );
    }

    private function seedCookieWithItem(): Cookie
    {
        return $this->seedCookieWithItemId()[0];
    }

    /**
     * @return array{Cookie, int}
     */
    private function seedCookieWithItemId(): array
    {
        $cookie = new Cookie($this->createCategory('analytics'), 'analytics-tool');
        $cookie->addTranslation(new CookieTranslation($cookie, 'de', 'Analyse-Tool'));

        $item = new CookieItem($cookie, '_at');
        $translation = new CookieItemTranslation($item, 'de');
        $translation->setDuration('2 Jahre');
        $item->addTranslation($translation);
        $cookie->addItem($item);

        $this->entityManager->persist($cookie);
        $this->entityManager->flush();

        $itemId = $item->getId();
        self::assertNotNull($itemId);

        return [$cookie, $itemId];
    }

    private function idOf(Cookie $cookie): int
    {
        $id = $cookie->getId();
        self::assertNotNull($id);

        return $id;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function jsonRequest(array $payload, string $locale = 'de'): Request
    {
        return new Request(
            query: ['locale' => $locale],
            server: ['CONTENT_TYPE' => 'application/json'],
            content: \json_encode($payload, \JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        $data = \json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        /** @var array<string, mixed> $data */
        return $data;
    }

    private function createController(): CookieController
    {
        $viewHandler = $this->createStub(ViewHandlerInterface::class);
        $viewHandler->method('handle')->willReturnCallback(
            static fn (View $view): Response => new JsonResponse($view->getData(), $view->getStatusCode() ?? 200),
        );

        return new CookieController(
            $viewHandler,
            $this->entityManager,
            $this->createStub(RestHelperInterface::class),
            $this->createStub(FieldDescriptorFactoryInterface::class),
            $this->createStub(DoctrineListBuilderFactoryInterface::class),
        );
    }
}
