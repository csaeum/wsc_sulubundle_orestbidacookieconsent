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
use Sulu\Component\Rest\AbstractRestController;
use Sulu\Component\Rest\Exception\MissingParameterException;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use WSC\SuluOrestbidaCookieConsentBundle\Admin\WebspaceConsentAdmin;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\Cookie;
use WSC\SuluOrestbidaCookieConsentBundle\Entity\WebspaceConsentSettings;
use WSC\SuluOrestbidaCookieConsentBundle\Service\WebspaceConsentSettingsResolver;

/**
 * REST-API des Webspace-Tabs „Cookie Consent": Einstellungen und Cookie-Auswahl eines
 * Webspace laden und speichern.
 *
 * Die Rechte werden pro Webspace geprüft (WebspaceConsentAdmin::getWebspaceSecurityContext),
 * deshalb kein SecuredControllerInterface mit einem festen Kontext.
 */
final class WebspaceConsentController extends AbstractRestController
{
    public function __construct(
        ViewHandlerInterface $viewHandler,
        private readonly EntityManagerInterface $entityManager,
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly WebspaceManagerInterface $webspaceManager,
        private readonly WebspaceConsentSettingsResolver $settingsResolver,
    ) {
        parent::__construct($viewHandler);
    }

    public function getAction(Request $request): Response
    {
        $webspaceKey = $this->resolveWebspaceKey($request, PermissionTypes::VIEW);
        $locale = $this->requireLocale($request);

        return $this->handleView($this->view($this->serialize($webspaceKey, $locale), 200));
    }

    public function putAction(Request $request): Response
    {
        $webspaceKey = $this->resolveWebspaceKey($request, PermissionTypes::EDIT);
        $locale = $this->requireLocale($request);
        $payload = $request->getPayload()->all();

        if (\is_array($payload['settings'] ?? null)) {
            $settings = $this->entityManager->getRepository(WebspaceConsentSettings::class)
                ->findOneBy(['webspaceKey' => $webspaceKey]);
            if (!$settings instanceof WebspaceConsentSettings) {
                $settings = new WebspaceConsentSettings($webspaceKey);
                $this->entityManager->persist($settings);
            }
            $settings->setSettings($this->settingsResolver->normalize($payload['settings']));
        }

        if (\is_array($payload['cookieIds'] ?? null)) {
            $this->applyCookieAssignments($webspaceKey, $payload['cookieIds']);
        }

        $this->entityManager->flush();

        return $this->handleView($this->view($this->serialize($webspaceKey, $locale), 200));
    }

    private function resolveWebspaceKey(Request $request, string $permission): string
    {
        $webspaceKey = $request->query->getString('webspace');
        if ('' === $webspaceKey) {
            throw new MissingParameterException(self::class, 'webspace');
        }
        if (null === $this->webspaceManager->findWebspaceByKey($webspaceKey)) {
            throw new NotFoundHttpException(\sprintf('Webspace "%s" not found.', $webspaceKey));
        }

        $this->securityChecker->checkPermission(
            WebspaceConsentAdmin::getWebspaceSecurityContext($webspaceKey),
            $permission,
        );

        return $webspaceKey;
    }

    private function requireLocale(Request $request): string
    {
        return $this->getLocale($request) ?? throw new MissingParameterException(self::class, 'locale');
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(string $webspaceKey, string $locale): array
    {
        return [
            'id' => $webspaceKey,
            'settings' => $this->settingsResolver->resolve($webspaceKey),
            'cookieGroups' => $this->buildCookieGroups($webspaceKey, $locale),
        ];
    }

    /**
     * Alle Cookies gruppiert nach Consent-Kategorie (Reihenfolge der Kategorieverwaltung),
     * jeweils mit dem Kennzeichen, ob der Cookie diesem Webspace zugeordnet ist.
     *
     * @return list<array{categoryKey: string, categoryTitle: string, cookies: list<array{id: int|null, technicalName: string, title: string, active: bool, assigned: bool}>}>
     */
    private function buildCookieGroups(string $webspaceKey, string $locale): array
    {
        /** @var list<Cookie> $cookies */
        $cookies = $this->entityManager->getRepository(Cookie::class)
            ->createQueryBuilder('cookie')
            ->innerJoin('cookie.category', 'category')
            ->addSelect('category')
            ->orderBy('category.lft', 'ASC')
            ->addOrderBy('cookie.position', 'ASC')
            ->addOrderBy('cookie.technicalName', 'ASC')
            ->getQuery()
            ->getResult();

        $groups = [];
        foreach ($cookies as $cookie) {
            $category = $cookie->getCategory();
            $categoryKey = (string) $category->getKey();

            if (!isset($groups[$categoryKey])) {
                $groups[$categoryKey] = [
                    'categoryKey' => $categoryKey,
                    'categoryTitle' => $category->findTranslationByLocale($locale)?->getTranslation() ?? $categoryKey,
                    'cookies' => [],
                ];
            }

            $groups[$categoryKey]['cookies'][] = [
                'id' => $cookie->getId(),
                'technicalName' => $cookie->getTechnicalName(),
                'title' => $cookie->findTranslationByLocale($locale)?->getTitle() ?? $cookie->getTechnicalName(),
                'active' => $cookie->isActive(),
                'assigned' => $cookie->isAssignedToWebspace($webspaceKey),
            ];
        }

        return \array_values($groups);
    }

    /**
     * Ersetzt die Cookie-Zuordnung des Webspace vollständig (Default-Deny: nicht übergebene
     * Cookies erscheinen auf diesem Webspace nicht).
     *
     * @param array<mixed> $cookieIds
     */
    private function applyCookieAssignments(string $webspaceKey, array $cookieIds): void
    {
        $selected = [];
        foreach ($cookieIds as $cookieId) {
            if (\is_numeric($cookieId)) {
                $selected[(int) $cookieId] = true;
            }
        }

        /** @var list<Cookie> $cookies */
        $cookies = $this->entityManager->getRepository(Cookie::class)->findAll();
        foreach ($cookies as $cookie) {
            $isSelected = isset($selected[(int) $cookie->getId()]);
            $isAssigned = $cookie->isAssignedToWebspace($webspaceKey);

            if ($isSelected && !$isAssigned) {
                $cookie->assignToWebspace($webspaceKey);
            }

            if (!$isSelected && $isAssigned) {
                foreach ($cookie->getWebspaces()->toArray() as $webspace) {
                    if ($webspace->getWebspaceKey() === $webspaceKey) {
                        $cookie->removeWebspace($webspace);
                    }
                }
            }
        }
    }
}
