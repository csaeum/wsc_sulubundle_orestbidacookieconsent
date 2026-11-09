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
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Localization\Manager\LocalizationManagerInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;

/**
 * Registriert Navigation, Views und Security-Kontext des Cookie-Consent-Moduls im Sulu-Admin.
 *
 * Liste und Formular nutzen die generischen Sulu-Views; die Metadaten liegen unter
 * Resources/config/lists und Resources/config/forms.
 */
final class WSCSuluOrestbidaCookieConsentAdmin extends Admin
{
    public const SECURITY_CONTEXT = 'wsc.cookie_consent.cookies';

    public const COOKIE_RESOURCE_KEY = 'wsc_cookies';

    public const COOKIE_LIST_KEY = 'wsc_cookies';

    public const COOKIE_FORM_KEY = 'wsc_cookie_details';

    public const COOKIE_LIST_VIEW = 'wsc_sulu_orestbida_cookie_consent.cookies_list';

    public const COOKIE_ADD_FORM_VIEW = 'wsc_sulu_orestbida_cookie_consent.cookie_add_form';

    public const COOKIE_EDIT_FORM_VIEW = 'wsc_sulu_orestbida_cookie_consent.cookie_edit_form';

    public function __construct(
        private readonly ViewBuilderFactoryInterface $viewBuilderFactory,
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly LocalizationManagerInterface $localizationManager,
    ) {
    }

    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if (!$this->securityChecker->hasPermission(self::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            return;
        }

        $module = new NavigationItem('wsc.cookie_consent');
        $module->setPosition(40);
        $module->setIcon('su-lock');
        $module->setView(self::COOKIE_LIST_VIEW);

        $navigationItemCollection->add($module);
    }

    public function configureViews(ViewCollection $viewCollection): void
    {
        if (!$this->securityChecker->hasPermission(self::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            return;
        }

        $locales = $this->localizationManager->getLocales();
        $defaultLocale = $locales[0] ?? 'de';

        $listToolbarActions = [];
        $formToolbarActions = [];
        if ($this->securityChecker->hasPermission(self::SECURITY_CONTEXT, PermissionTypes::ADD)) {
            $listToolbarActions[] = new ToolbarAction('sulu_admin.add');
        }
        if ($this->securityChecker->hasPermission(self::SECURITY_CONTEXT, PermissionTypes::EDIT)) {
            $formToolbarActions[] = new ToolbarAction('sulu_admin.save');
        }
        if ($this->securityChecker->hasPermission(self::SECURITY_CONTEXT, PermissionTypes::DELETE)) {
            $listToolbarActions[] = new ToolbarAction('sulu_admin.delete');
            $formToolbarActions[] = new ToolbarAction('sulu_admin.delete');
        }

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createListViewBuilder(self::COOKIE_LIST_VIEW, '/cookie-consent/:locale')
                ->setResourceKey(self::COOKIE_RESOURCE_KEY)
                ->setListKey(self::COOKIE_LIST_KEY)
                ->setTitle('wsc.consent_cookies')
                ->addListAdapters(['table'])
                ->addLocales($locales)
                ->setDefaultLocale($defaultLocale)
                ->setAddView(self::COOKIE_ADD_FORM_VIEW)
                ->setEditView(self::COOKIE_EDIT_FORM_VIEW)
                ->addToolbarActions($listToolbarActions),
        );

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createResourceTabViewBuilder(self::COOKIE_ADD_FORM_VIEW, '/cookie-consent/:locale/add')
                ->setResourceKey(self::COOKIE_RESOURCE_KEY)
                ->addLocales($locales)
                ->setBackView(self::COOKIE_LIST_VIEW),
        );
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(self::COOKIE_ADD_FORM_VIEW . '.details', '/details')
                ->setResourceKey(self::COOKIE_RESOURCE_KEY)
                ->setFormKey(self::COOKIE_FORM_KEY)
                ->setTabTitle('sulu_admin.details')
                ->setEditView(self::COOKIE_EDIT_FORM_VIEW)
                ->addToolbarActions($formToolbarActions)
                ->setParent(self::COOKIE_ADD_FORM_VIEW),
        );

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createResourceTabViewBuilder(self::COOKIE_EDIT_FORM_VIEW, '/cookie-consent/:locale/:id')
                ->setResourceKey(self::COOKIE_RESOURCE_KEY)
                ->addLocales($locales)
                ->setBackView(self::COOKIE_LIST_VIEW)
                ->setTitleProperty('technicalName'),
        );
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(self::COOKIE_EDIT_FORM_VIEW . '.details', '/details')
                ->setResourceKey(self::COOKIE_RESOURCE_KEY)
                ->setFormKey(self::COOKIE_FORM_KEY)
                ->setTabTitle('sulu_admin.details')
                ->addToolbarActions($formToolbarActions)
                ->setParent(self::COOKIE_EDIT_FORM_VIEW),
        );
    }

    /**
     * @return array<string, array<string, array<string, list<string>>>>
     */
    public function getSecurityContexts(): array
    {
        return [
            self::SULU_ADMIN_SECURITY_SYSTEM => [
                'Cookie Consent' => [
                    self::SECURITY_CONTEXT => [
                        PermissionTypes::VIEW,
                        PermissionTypes::ADD,
                        PermissionTypes::EDIT,
                        PermissionTypes::DELETE,
                    ],
                ],
            ],
        ];
    }
}
