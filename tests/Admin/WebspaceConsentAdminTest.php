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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Admin;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactory;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Component\Webspace\Manager\WebspaceCollection;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Sulu\Component\Webspace\Webspace;
use Sulu\Page\Infrastructure\Sulu\Admin\PageAdmin;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Admin\WebspaceConsentAdmin;

/**
 * Prüft Tab-Registrierung, Rechte pro Webspace und die Admin-Konfiguration.
 */
final class WebspaceConsentAdminTest extends TestCase
{
    public function testTabIsAddedBelowWebspaceTabs(): void
    {
        $collection = new ViewCollection();
        $this->createAdmin(['kunde-xx'])->configureViews($collection);

        $view = $collection->get(WebspaceConsentAdmin::FORM_VIEW)->getView();
        self::assertSame(PageAdmin::WEBSPACE_TABS_VIEW, $view->getParent());
        self::assertSame('wsc.cookie_consent', $view->getOption('tabTitle'));
    }

    public function testNoTabWithoutPermissionOnAnyWebspace(): void
    {
        $collection = new ViewCollection();
        $this->createAdmin([])->configureViews($collection);

        self::assertFalse($collection->has(WebspaceConsentAdmin::FORM_VIEW));
    }

    public function testSecurityContextsPerWebspace(): void
    {
        $admin = $this->createAdmin([]);
        $permissions = [PermissionTypes::VIEW, PermissionTypes::EDIT];

        self::assertSame(
            [
                'wsc.cookie_consent.webspaces.domain-xx' => $permissions,
                'wsc.cookie_consent.webspaces.kunde-xx' => $permissions,
            ],
            $admin->getSecurityContexts()[Admin::SULU_ADMIN_SECURITY_SYSTEM]['Webspaces'],
        );
        self::assertSame(
            ['wsc.cookie_consent.webspaces.#webspace#' => $permissions],
            $admin->getSecurityContextsWithPlaceholder()[Admin::SULU_ADMIN_SECURITY_SYSTEM]['Webspaces'],
        );
    }

    public function testConfigContainsEndpoint(): void
    {
        $admin = $this->createAdmin([]);

        self::assertSame(WebspaceConsentAdmin::CONFIG_KEY, $admin->getConfigKey());
        self::assertSame(['endpoints' => ['webspaceConsent' => '/admin/api/wsc/webspace-consent']], $admin->getConfig());
    }

    public function testConfigWithoutImportedRoutesHasNoEndpoint(): void
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willThrowException(new RouteNotFoundException());

        self::assertSame(['endpoints' => ['webspaceConsent' => null]], $this->createAdmin([], $urlGenerator)->getConfig());
    }

    /**
     * @param list<string> $permittedWebspaces
     */
    private function createAdmin(array $permittedWebspaces, ?UrlGeneratorInterface $urlGenerator = null): WebspaceConsentAdmin
    {
        $webspaces = [];
        foreach (['domain-xx', 'kunde-xx'] as $key) {
            $webspace = new Webspace();
            $webspace->setKey($key);
            $webspaces[$key] = $webspace;
        }

        $webspaceManager = $this->createStub(WebspaceManagerInterface::class);
        $webspaceManager->method('getWebspaceCollection')->willReturn(new WebspaceCollection($webspaces));

        $securityChecker = $this->createStub(SecurityCheckerInterface::class);
        $securityChecker->method('hasPermission')->willReturnCallback(
            static function (string $context, string $permission) use ($permittedWebspaces): bool {
                foreach ($permittedWebspaces as $key) {
                    if (WebspaceConsentAdmin::getWebspaceSecurityContext($key) === $context && PermissionTypes::VIEW === $permission) {
                        return true;
                    }
                }

                return false;
            },
        );

        if (null === $urlGenerator) {
            $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
            $urlGenerator->method('generate')->willReturn('/admin/api/wsc/webspace-consent');
        }

        return new WebspaceConsentAdmin(new ViewBuilderFactory(), $securityChecker, $webspaceManager, $urlGenerator);
    }
}
