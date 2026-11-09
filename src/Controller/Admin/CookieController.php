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

namespace WSC\SuluOrestbidaCookieConsentBundle\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\View\ViewHandlerInterface;
use Sulu\Bundle\CategoryBundle\Entity\CategoryInterface;
use Sulu\Component\Rest\AbstractRestController;
use Sulu\Component\Rest\Exception\MissingParameterException;
use Sulu\Component\Rest\ListBuilder\Doctrine\DoctrineListBuilderFactoryInterface;
use Sulu\Component\Rest\ListBuilder\Metadata\FieldDescriptorFactoryInterface;
use Sulu\Component\Rest\ListBuilder\PaginatedRepresentation;
use Sulu\Component\Rest\RestHelperInterface;
use Sulu\Component\Security\SecuredControllerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use WSC\SuluOrestbidaCookieConsentBundle\Admin\WSCSuluOrestbidaCookieConsentAdmin;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItem;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieItemTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieRepository;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieTranslation;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\CookieWebspace;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\TechnicalNameNotUniqueException;

/**
 * REST-API des Sulu-Admins für Cookies (Liste, Anlegen, Bearbeiten, Löschen).
 *
 * Übersetzte Felder liegen je Locale in CookieTranslation; die API liefert und nimmt sie
 * flach, die Locale kommt aus dem Request (?locale=de). Die Webspace-Zuordnung wird als
 * Liste von Webspace-Keys ausgetauscht, die Cookie-Items als Sulu-Block-Liste.
 */
final class CookieController extends AbstractRestController implements SecuredControllerInterface
{
    private const TRANSLATED_FIELDS = [
        'description',
        'provider',
        'collectedData',
        'purpose',
        'legalBasis',
        'processingLocation',
        'privacyPolicyUrl',
    ];

    public function __construct(
        ViewHandlerInterface $viewHandler,
        private readonly EntityManagerInterface $entityManager,
        private readonly RestHelperInterface $restHelper,
        private readonly FieldDescriptorFactoryInterface $fieldDescriptorFactory,
        private readonly DoctrineListBuilderFactoryInterface $listBuilderFactory,
    ) {
        parent::__construct($viewHandler);
    }

    public function cgetAction(Request $request): Response
    {
        $locale = $this->requireLocale($request);

        $fieldDescriptors = $this->fieldDescriptorFactory->getFieldDescriptors(WSCSuluOrestbidaCookieConsentAdmin::COOKIE_LIST_KEY);
        if (null === $fieldDescriptors) {
            throw new \RuntimeException('List metadata "' . WSCSuluOrestbidaCookieConsentAdmin::COOKIE_LIST_KEY . '" not found.');
        }

        $listBuilder = $this->listBuilderFactory->create(Cookie::class);
        $this->restHelper->initializeListBuilder($listBuilder, $fieldDescriptors);
        $listBuilder->setParameter('locale', $locale);

        $list = new PaginatedRepresentation(
            $listBuilder->execute(),
            WSCSuluOrestbidaCookieConsentAdmin::COOKIE_RESOURCE_KEY,
            (int) $listBuilder->getCurrentPage(),
            (int) $listBuilder->getLimit(),
            (int) $listBuilder->count(),
        );

        return $this->handleView($this->view($list, 200));
    }

    public function getAction(int $id, Request $request): Response
    {
        $locale = $this->requireLocale($request);

        return $this->handleView($this->view($this->serialize($this->findCookie($id), $locale), 200));
    }

    public function postAction(Request $request): Response
    {
        $locale = $this->requireLocale($request);
        $data = $request->getPayload()->all();

        $category = $this->resolveCategory($data) ?? throw new MissingParameterException(self::class, 'categoryId');

        $technicalName = \trim(\is_scalar($data['technicalName'] ?? null) ? (string) $data['technicalName'] : '');
        if ('' === $technicalName) {
            throw new MissingParameterException(self::class, 'technicalName');
        }
        if (null !== $this->getRepository()->findOneByTechnicalName($technicalName)) {
            throw new TechnicalNameNotUniqueException($technicalName);
        }

        $cookie = new Cookie($category, $technicalName);
        $this->applyData($cookie, $data, $locale);

        $this->entityManager->persist($cookie);
        $this->entityManager->flush();

        return $this->handleView($this->view($this->serialize($cookie, $locale), 201));
    }

    public function putAction(int $id, Request $request): Response
    {
        $locale = $this->requireLocale($request);
        $cookie = $this->findCookie($id);
        $data = $request->getPayload()->all();

        // The technical name is fixed after creation (key for import/export), only the category may change
        $category = $this->resolveCategory($data);
        if (null !== $category) {
            $cookie->setCategory($category);
        }

        $this->applyData($cookie, $data, $locale);
        $this->entityManager->flush();

        return $this->handleView($this->view($this->serialize($cookie, $locale), 200));
    }

    public function deleteAction(int $id): Response
    {
        $this->entityManager->remove($this->findCookie($id));
        $this->entityManager->flush();

        return $this->handleView($this->view(null, 204));
    }

    public function getSecurityContext(): string
    {
        return WSCSuluOrestbidaCookieConsentAdmin::SECURITY_CONTEXT;
    }

    private function requireLocale(Request $request): string
    {
        return $this->getLocale($request) ?? throw new MissingParameterException(self::class, 'locale');
    }

    private function findCookie(int $id): Cookie
    {
        $cookie = $this->getRepository()->find($id);
        if (!$cookie instanceof Cookie) {
            throw new NotFoundHttpException(\sprintf('Cookie %d not found.', $id));
        }

        return $cookie;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function resolveCategory(array $data): ?CategoryInterface
    {
        $categoryId = $data['categoryId'] ?? null;
        if (!\is_numeric($categoryId)) {
            return null;
        }

        $category = $this->entityManager->getRepository(CategoryInterface::class)->find((int) $categoryId);

        return $category instanceof CategoryInterface ? $category : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function applyData(Cookie $cookie, array $data, string $locale): void
    {
        if (\array_key_exists('regexPattern', $data)) {
            $cookie->setRegexPattern($this->nullableString($data['regexPattern']));
        }
        if (\array_key_exists('type', $data)) {
            $cookie->setType($this->nullableString($data['type']));
        }
        if (\array_key_exists('scriptUrl', $data)) {
            $cookie->setScriptUrl($this->nullableString($data['scriptUrl']));
        }
        if (\array_key_exists('cookieDuration', $data)) {
            $cookie->setCookieDuration($this->nullableString($data['cookieDuration']));
        }
        if (\array_key_exists('active', $data)) {
            $cookie->setActive((bool) $data['active']);
        }
        if (\array_key_exists('position', $data) && \is_numeric($data['position'])) {
            $cookie->setPosition((int) $data['position']);
        }
        if (\is_array($data['webspaces'] ?? null)) {
            $this->applyWebspaces($cookie, $data['webspaces']);
        }
        if (\is_array($data['items'] ?? null)) {
            $this->applyItems($cookie, $data['items'], $locale);
        }

        $this->applyTranslation($cookie, $data, $locale);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function applyTranslation(Cookie $cookie, array $data, string $locale): void
    {
        $title = $this->nullableString($data['title'] ?? null);
        $translation = $cookie->findTranslationByLocale($locale);

        if (null === $translation) {
            // A translation needs a title, the form marks it as mandatory
            if (null === $title) {
                return;
            }
            $translation = new CookieTranslation($cookie, $locale, $title);
            $cookie->addTranslation($translation);
        } elseif (null !== $title) {
            $translation->setTitle($title);
        }

        foreach (self::TRANSLATED_FIELDS as $field) {
            if (\array_key_exists($field, $data)) {
                $translation->{'set' . \ucfirst($field)}($this->nullableString($data[$field]));
            }
        }
    }

    /**
     * Ersetzt die Webspace-Zuordnung vollständig durch die übergebenen Keys.
     *
     * @param array<mixed> $webspaceKeys
     */
    private function applyWebspaces(Cookie $cookie, array $webspaceKeys): void
    {
        $keys = [];
        foreach ($webspaceKeys as $webspaceKey) {
            if (\is_string($webspaceKey) && '' !== $webspaceKey) {
                $keys[$webspaceKey] = true;
            }
        }

        foreach ($cookie->getWebspaces()->toArray() as $webspace) {
            if (!isset($keys[$webspace->getWebspaceKey()])) {
                $cookie->removeWebspace($webspace);
            }
        }

        foreach (\array_keys($keys) as $webspaceKey) {
            if (!$cookie->isAssignedToWebspace((string) $webspaceKey)) {
                $cookie->addWebspace(new CookieWebspace($cookie, (string) $webspaceKey));
            }
        }
    }

    /**
     * Ersetzt die Cookie-Items vollständig durch die übergebene Liste.
     *
     * Bestehende Items werden per id erkannt und aktualisiert, neue angelegt, fehlende
     * entfernt (orphan-removal). Die Reihenfolge der Liste wird als Position übernommen.
     *
     * @param array<mixed> $itemsData
     */
    private function applyItems(Cookie $cookie, array $itemsData, string $locale): void
    {
        $existingById = [];
        foreach ($cookie->getItems() as $existing) {
            $existingById[$existing->getId()] = $existing;
        }

        $kept = [];
        $position = 0;

        foreach ($itemsData as $itemData) {
            if (!\is_array($itemData)) {
                continue;
            }

            $name = \trim(\is_scalar($itemData['name'] ?? null) ? (string) $itemData['name'] : '');
            if ('' === $name) {
                continue;
            }

            $itemId = $itemData['id'] ?? null;
            $item = \is_numeric($itemId) ? ($existingById[(int) $itemId] ?? null) : null;

            if (null === $item) {
                $item = new CookieItem($cookie, $name);
                $cookie->addItem($item);
            } else {
                $item->setName($name);
            }

            $item->setPosition($position++);
            $kept[] = $item;

            $translation = $item->findTranslationByLocale($locale);
            if (null === $translation) {
                $translation = new CookieItemTranslation($item, $locale);
                $item->addTranslation($translation);
            }
            if (\array_key_exists('duration', $itemData)) {
                $translation->setDuration($this->nullableString($itemData['duration']));
            }
            if (\array_key_exists('description', $itemData)) {
                $translation->setDescription($this->nullableString($itemData['description']));
            }
        }

        foreach ($cookie->getItems() as $existing) {
            if (!\in_array($existing, $kept, true)) {
                $cookie->removeItem($existing);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(Cookie $cookie, string $locale): array
    {
        $translation = $cookie->findTranslationByLocale($locale);

        $webspaceKeys = $cookie->getWebspaces()->map(
            static fn (CookieWebspace $webspace): string => $webspace->getWebspaceKey(),
        )->getValues();
        \sort($webspaceKeys);

        $items = [];
        foreach ($cookie->getItems() as $item) {
            $itemTranslation = $item->findTranslationByLocale($locale);
            $items[] = [
                // Sulu block fields expect a type per entry
                '_type' => 'default',
                'id' => $item->getId(),
                'name' => $item->getName(),
                'duration' => $itemTranslation?->getDuration(),
                'description' => $itemTranslation?->getDescription(),
            ];
        }

        $availableLocales = $cookie->getTranslations()->map(
            static fn (CookieTranslation $cookieTranslation): string => $cookieTranslation->getLocale(),
        )->getValues();
        \sort($availableLocales);

        return [
            'id' => $cookie->getId(),
            'technicalName' => $cookie->getTechnicalName(),
            'categoryId' => $cookie->getCategory()->getId(),
            'categoryKey' => $cookie->getCategory()->getKey(),
            'regexPattern' => $cookie->getRegexPattern(),
            'type' => $cookie->getType(),
            'scriptUrl' => $cookie->getScriptUrl(),
            'cookieDuration' => $cookie->getCookieDuration(),
            'active' => $cookie->isActive(),
            'position' => $cookie->getPosition(),
            'webspaces' => $webspaceKeys,
            'items' => $items,
            'availableLocales' => $availableLocales,
            'title' => $translation?->getTitle(),
            'description' => $translation?->getDescription(),
            'provider' => $translation?->getProvider(),
            'collectedData' => $translation?->getCollectedData(),
            'purpose' => $translation?->getPurpose(),
            'legalBasis' => $translation?->getLegalBasis(),
            'processingLocation' => $translation?->getProcessingLocation(),
            'privacyPolicyUrl' => $translation?->getPrivacyPolicyUrl(),
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        if (!\is_scalar($value)) {
            return null;
        }

        $value = \trim((string) $value);

        return '' === $value ? null : $value;
    }

    private function getRepository(): CookieRepository
    {
        $repository = $this->entityManager->getRepository(Cookie::class);
        \assert($repository instanceof CookieRepository);

        return $repository;
    }
}
