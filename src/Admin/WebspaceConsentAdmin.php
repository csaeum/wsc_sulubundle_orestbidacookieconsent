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

namespace WSC\SuluOrestbidaCookieConsentBundle\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Sulu\Page\Infrastructure\Sulu\Admin\PageAdmin;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Registriert den Tab „Cookie Consent" in den Webspace-Einstellungen des Sulu-Admins.
 *
 * Der Tab rendert die eigene View WebspaceConsentForm (Resources/js). Die Rechte werden pro
 * Webspace vergeben, wie bei Sulus Analytics-Tab.
 */
final class WebspaceConsentAdmin extends Admin
{
    public const FORM_VIEW = 'wsc_sulu_orestbida_cookie_consent.webspace_consent';

    public const CONFIG_KEY = 'wsc_sulu_orestbida_cookie_consent';

    public const ROUTE_GET = 'wsc_sulu_orestbida_cookie_consent.get_webspace_consent';

    public function __construct(
        private readonly ViewBuilderFactoryInterface $viewBuilderFactory,
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly WebspaceManagerInterface $webspaceManager,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public static function getWebspaceSecurityContext(string $webspaceKey): string
    {
        return \sprintf('wsc.cookie_consent.webspaces.%s', $webspaceKey);
    }

    public function configureViews(ViewCollection $viewCollection): void
    {
        if (!$this->hasSomeWebspacePermission()) {
            return;
        }

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(self::FORM_VIEW, '/cookie-consent', self::FORM_VIEW)
                ->setOption('tabTitle', 'wsc.cookie_consent')
                ->setOption('tabOrder', 4096)
                ->setParent(PageAdmin::WEBSPACE_TABS_VIEW)
                ->addRerenderAttribute('webspace'),
        );
    }

    /**
     * @return array<string, array<string, array<string, list<string>>>>
     */
    public function getSecurityContexts(): array
    {
        $contexts = [];
        foreach ($this->webspaceManager->getWebspaceCollection()->getWebspaces() as $webspace) {
            $contexts[self::getWebspaceSecurityContext($webspace->getKey())] = self::getPermissions();
        }

        return [self::SULU_ADMIN_SECURITY_SYSTEM => ['Webspaces' => $contexts]];
    }

    /**
     * @return array<string, array<string, array<string, list<string>>>>
     */
    public function getSecurityContextsWithPlaceholder(): array
    {
        return [
            self::SULU_ADMIN_SECURITY_SYSTEM => [
                'Webspaces' => [self::getWebspaceSecurityContext('#webspace#') => self::getPermissions()],
            ],
        ];
    }

    public function getConfigKey(): string
    {
        return self::CONFIG_KEY;
    }

    /**
     * @return array<string, array<string, string|null>>
     */
    public function getConfig(): array
    {
        try {
            $endpoint = $this->urlGenerator->generate(self::ROUTE_GET);
        } catch (RoutingException) {
            // Routes not imported in the project yet, the tab shows an error instead of breaking the admin
            $endpoint = null;
        }

        return ['endpoints' => ['webspaceConsent' => $endpoint]];
    }

    /**
     * @return list<string>
     */
    private static function getPermissions(): array
    {
        return [PermissionTypes::VIEW, PermissionTypes::EDIT];
    }

    private function hasSomeWebspacePermission(): bool
    {
        foreach ($this->webspaceManager->getWebspaceCollection()->getWebspaces() as $webspace) {
            if ($this->securityChecker->hasPermission(self::getWebspaceSecurityContext($webspace->getKey()), PermissionTypes::VIEW)) {
                return true;
            }
        }

        return false;
    }
}
