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
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactory;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Localization\Manager\LocalizationManagerInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Admin\WSCSuluOrestbidaCookieConsentAdmin;

/**
 * Prüft Navigation, Views, Toolbar-Rechte und Security-Kontext der Admin-Klasse.
 */
final class WSCSuluOrestbidaCookieConsentAdminTest extends TestCase
{
    public function testNavigationHasCookiesAndImportExport(): void
    {
        $collection = new NavigationItemCollection();

        $this->createAdmin([PermissionTypes::VIEW])->configureNavigationItems($collection);

        self::assertTrue($collection->has('wsc.cookie_consent'));
        $children = $collection->get('wsc.cookie_consent')->getChildren();
        self::assertSame(
            [WSCSuluOrestbidaCookieConsentAdmin::COOKIE_LIST_VIEW, WSCSuluOrestbidaCookieConsentAdmin::IMPORT_EXPORT_VIEW],
            \array_map(static fn (NavigationItem $item): ?string => $item->getView(), $children),
        );
    }

    public function testNavigationIsHiddenWithoutViewPermission(): void
    {
        $collection = new NavigationItemCollection();

        $this->createAdmin([])->configureNavigationItems($collection);

        self::assertFalse($collection->has('wsc.cookie_consent'));
    }

    public function testListAndFormViewsAreRegistered(): void
    {
        $collection = $this->configureViews([PermissionTypes::VIEW]);

        $list = $collection->get(WSCSuluOrestbidaCookieConsentAdmin::COOKIE_LIST_VIEW)->getView();
        self::assertSame('/cookie-consent/:locale', $list->getPath());
        self::assertSame(WSCSuluOrestbidaCookieConsentAdmin::COOKIE_RESOURCE_KEY, $list->getOption('resourceKey'));
        self::assertSame(WSCSuluOrestbidaCookieConsentAdmin::COOKIE_LIST_KEY, $list->getOption('listKey'));
        self::assertSame(['de', 'en', 'fr'], $list->getOption('locales'));

        foreach ([WSCSuluOrestbidaCookieConsentAdmin::COOKIE_ADD_FORM_VIEW, WSCSuluOrestbidaCookieConsentAdmin::COOKIE_EDIT_FORM_VIEW] as $view) {
            self::assertTrue($collection->has($view));
            self::assertSame(
                WSCSuluOrestbidaCookieConsentAdmin::COOKIE_FORM_KEY,
                $collection->get($view . '.details')->getView()->getOption('formKey'),
            );
        }
    }

    public function testToolbarFollowsPermissions(): void
    {
        $readOnly = $this->configureViews([PermissionTypes::VIEW]);
        self::assertSame([], $this->toolbarActionTypes($readOnly, WSCSuluOrestbidaCookieConsentAdmin::COOKIE_LIST_VIEW));
        self::assertSame([], $this->toolbarActionTypes($readOnly, WSCSuluOrestbidaCookieConsentAdmin::COOKIE_EDIT_FORM_VIEW . '.details'));

        $full = $this->configureViews([PermissionTypes::VIEW, PermissionTypes::ADD, PermissionTypes::EDIT, PermissionTypes::DELETE]);
        self::assertSame(
            ['sulu_admin.add', 'sulu_admin.delete'],
            $this->toolbarActionTypes($full, WSCSuluOrestbidaCookieConsentAdmin::COOKIE_LIST_VIEW),
        );
        self::assertSame(
            ['sulu_admin.save', 'sulu_admin.delete'],
            $this->toolbarActionTypes($full, WSCSuluOrestbidaCookieConsentAdmin::COOKIE_EDIT_FORM_VIEW . '.details'),
        );
    }

    public function testImportIsOnlyOfferedWithAddPermission(): void
    {
        $view = WSCSuluOrestbidaCookieConsentAdmin::IMPORT_EXPORT_VIEW;

        self::assertFalse($this->configureViews([PermissionTypes::VIEW])->get($view)->getView()->getOption('canImport'));
        self::assertTrue($this->configureViews([PermissionTypes::VIEW, PermissionTypes::ADD])->get($view)->getView()->getOption('canImport'));
    }

    public function testConfigContainsEndpoints(): void
    {
        $admin = $this->createAdmin([]);

        self::assertSame(WSCSuluOrestbidaCookieConsentAdmin::CONFIG_KEY, $admin->getConfigKey());
        self::assertSame(
            [
                'endpoints' => [
                    'webspaceConsent' => '/admin/api/wsc/webspace-consent',
                    'configurationExport' => '/admin/api/wsc/configuration/export',
                    'configurationImport' => '/admin/api/wsc/configuration/import',
                ],
            ],
            $admin->getConfig(),
        );
    }

    public function testConfigWithoutImportedRoutesHasNoEndpoints(): void
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willThrowException(new RouteNotFoundException());

        self::assertSame(
            ['endpoints' => ['webspaceConsent' => null, 'configurationExport' => null, 'configurationImport' => null]],
            $this->createAdmin([], $urlGenerator)->getConfig(),
        );
    }

    public function testNoViewsWithoutViewPermission(): void
    {
        self::assertSame([], \iterator_to_array($this->configureViews([])->all()));
    }

    public function testSecurityContextOffersAllPermissions(): void
    {
        $contexts = $this->createAdmin([])->getSecurityContexts();

        self::assertSame(
            [PermissionTypes::VIEW, PermissionTypes::ADD, PermissionTypes::EDIT, PermissionTypes::DELETE],
            $contexts[Admin::SULU_ADMIN_SECURITY_SYSTEM]['Cookie Consent'][WSCSuluOrestbidaCookieConsentAdmin::SECURITY_CONTEXT],
        );
    }

    /**
     * @param list<string> $permissions
     */
    private function configureViews(array $permissions): ViewCollection
    {
        $collection = new ViewCollection();
        $this->createAdmin($permissions)->configureViews($collection);

        return $collection;
    }

    /**
     * @return list<string>
     */
    private function toolbarActionTypes(ViewCollection $collection, string $view): array
    {
        $actions = $collection->get($view)->getView()->getOption('toolbarActions');
        self::assertIsArray($actions);

        return \array_values(\array_map(static fn (ToolbarAction $action): string => $action->getType(), $actions));
    }

    /**
     * @param list<string> $permissions
     */
    private function createAdmin(array $permissions, ?UrlGeneratorInterface $urlGenerator = null): WSCSuluOrestbidaCookieConsentAdmin
    {
        $securityChecker = $this->createStub(SecurityCheckerInterface::class);
        $securityChecker->method('hasPermission')->willReturnCallback(
            static fn (string $context, string $permission): bool => WSCSuluOrestbidaCookieConsentAdmin::SECURITY_CONTEXT === $context
                && \in_array($permission, $permissions, true),
        );

        $localizationManager = $this->createStub(LocalizationManagerInterface::class);
        $localizationManager->method('getLocales')->willReturn(['de', 'en', 'fr']);

        if (null === $urlGenerator) {
            $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
            $urlGenerator->method('generate')->willReturnMap([
                ['wsc_sulu_orestbida_cookie_consent.get_webspace_consent', [], UrlGeneratorInterface::ABSOLUTE_PATH, '/admin/api/wsc/webspace-consent'],
                ['wsc_sulu_orestbida_cookie_consent.export_configuration', [], UrlGeneratorInterface::ABSOLUTE_PATH, '/admin/api/wsc/configuration/export'],
                ['wsc_sulu_orestbida_cookie_consent.import_configuration', [], UrlGeneratorInterface::ABSOLUTE_PATH, '/admin/api/wsc/configuration/import'],
            ]);
        }

        return new WSCSuluOrestbidaCookieConsentAdmin(new ViewBuilderFactory(), $securityChecker, $localizationManager, $urlGenerator);
    }
}
