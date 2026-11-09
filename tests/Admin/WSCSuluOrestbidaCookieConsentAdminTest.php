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
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Admin\WSCSuluOrestbidaCookieConsentAdmin;

/**
 * Prüft Navigation, Views und Security-Kontext der Admin-Klasse.
 */
final class WSCSuluOrestbidaCookieConsentAdminTest extends TestCase
{
    public function testNavigationIsAddedWithViewPermission(): void
    {
        $admin = $this->createAdmin(true);
        $collection = new NavigationItemCollection();

        $admin->configureNavigationItems($collection);

        self::assertTrue($collection->has('wsc.cookie_consent'));
        self::assertSame(
            WSCSuluOrestbidaCookieConsentAdmin::OVERVIEW_VIEW,
            $collection->get('wsc.cookie_consent')->getView(),
        );
    }

    public function testNavigationIsHiddenWithoutViewPermission(): void
    {
        $admin = $this->createAdmin(false);
        $collection = new NavigationItemCollection();

        $admin->configureNavigationItems($collection);

        self::assertFalse($collection->has('wsc.cookie_consent'));
    }

    public function testOverviewViewIsRegisteredWithViewPermission(): void
    {
        $viewBuilder = $this->createStub(ViewBuilderInterface::class);
        $viewBuilder->method('getName')->willReturn(WSCSuluOrestbidaCookieConsentAdmin::OVERVIEW_VIEW);

        $viewBuilderFactory = $this->createMock(ViewBuilderFactoryInterface::class);
        $viewBuilderFactory->expects(self::once())
            ->method('createViewBuilder')
            ->with(
                WSCSuluOrestbidaCookieConsentAdmin::OVERVIEW_VIEW,
                '/cookie-consent',
                WSCSuluOrestbidaCookieConsentAdmin::OVERVIEW_VIEW,
            )
            ->willReturn($viewBuilder);

        $admin = new WSCSuluOrestbidaCookieConsentAdmin($viewBuilderFactory, $this->createSecurityChecker(true));
        $collection = new ViewCollection();

        $admin->configureViews($collection);

        self::assertTrue($collection->has(WSCSuluOrestbidaCookieConsentAdmin::OVERVIEW_VIEW));
    }

    public function testNoViewsWithoutViewPermission(): void
    {
        $viewBuilderFactory = $this->createMock(ViewBuilderFactoryInterface::class);
        $viewBuilderFactory->expects(self::never())->method('createViewBuilder');

        $admin = new WSCSuluOrestbidaCookieConsentAdmin($viewBuilderFactory, $this->createSecurityChecker(false));

        $admin->configureViews(new ViewCollection());
    }

    public function testSecurityContextOffersAllPermissions(): void
    {
        $contexts = $this->createAdmin(true)->getSecurityContexts();

        self::assertSame(
            [PermissionTypes::VIEW, PermissionTypes::ADD, PermissionTypes::EDIT, PermissionTypes::DELETE],
            $contexts[Admin::SULU_ADMIN_SECURITY_SYSTEM]['Cookie Consent'][WSCSuluOrestbidaCookieConsentAdmin::SECURITY_CONTEXT],
        );
    }

    private function createAdmin(bool $hasPermission): WSCSuluOrestbidaCookieConsentAdmin
    {
        return new WSCSuluOrestbidaCookieConsentAdmin(
            $this->createStub(ViewBuilderFactoryInterface::class),
            $this->createSecurityChecker($hasPermission),
        );
    }

    private function createSecurityChecker(bool $hasPermission): SecurityCheckerInterface
    {
        $securityChecker = $this->createStub(SecurityCheckerInterface::class);
        $securityChecker->method('hasPermission')->willReturn($hasPermission);

        return $securityChecker;
    }
}
