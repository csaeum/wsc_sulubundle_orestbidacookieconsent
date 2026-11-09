// @flow
/*
 * This file is part of WSC Sulu Orestbida Cookie Consent Bundle.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */
import React from 'react';
import {observable, action, computed, toJS} from 'mobx';
import {observer} from 'mobx-react';
import {Checkbox, Form as FormComponent, Input, Number, SingleSelect} from 'sulu-admin-bundle/components';
import Snackbar from 'sulu-admin-bundle/components/Snackbar';
import {withToolbar} from 'sulu-admin-bundle/containers';
import {Requester} from 'sulu-admin-bundle/services';
import {userStore} from 'sulu-admin-bundle/stores';
import {translate} from 'sulu-admin-bundle/utils';
import {adminConfig} from '../../adminConfig';

type CookieGroup = {
    categoryKey: string,
    categoryTitle: string,
    cookies: Array<{id: number, technicalName: string, title: string, active: boolean, assigned: boolean}>,
};

const POSITION_VALUES = ['bottom_center', 'bottom_left', 'bottom_right', 'top', 'middle'];
const LAYOUT_VALUES = ['box', 'cloud', 'bar'];
const THEME_VALUES = ['light', 'dark_turquoise', 'light_funky', 'elegant_black', 'custom'];
const BUTTON_POSITION_VALUES = ['bottom_left', 'bottom_right', 'top_left', 'top_right'];
const BUTTON_ICON_VALUES = ['cookie', 'gear', 'shield'];

/**
 * View of the webspace tab "Cookie Consent".
 *
 * Maintains the banner settings of a webspace and its cookie selection (checkboxes grouped
 * by consent category, default deny). The endpoint comes from the admin config
 * (WebspaceConsentAdmin::getConfig), the cookie titles follow the content locale of the user.
 */
@observer
class WebspaceConsentForm extends React.Component<*> {
    @observable settings: Object = {};
    @observable originalSettings: Object = {};
    @observable cookieGroups: Array<CookieGroup> = [];
    @observable assignedCookieIds: Array<number> = [];
    @observable originalCookieIds: Array<number> = [];
    @observable loading: boolean = true;
    @observable saving: boolean = false;
    @observable error: ?string = null;

    constructor(props: *) {
        super(props);
        this.loadData();
    }

    componentDidUpdate(prevProps: *) {
        if (prevProps.router.attributes.webspace !== this.props.router.attributes.webspace) {
            this.loadData();
        }
    }

    get webspaceKey(): string {
        return this.props.router.attributes.webspace;
    }

    get url(): string {
        return adminConfig.webspaceConsentEndpoint
            + '?webspace=' + encodeURIComponent(this.webspaceKey)
            + '&locale=' + encodeURIComponent(userStore.contentLocale);
    }

    @computed get dirty(): boolean {
        const settingsChanged = JSON.stringify(toJS(this.settings)) !== JSON.stringify(this.originalSettings);
        const cookiesChanged = JSON.stringify([...this.assignedCookieIds].sort())
            !== JSON.stringify([...this.originalCookieIds].sort());

        return settingsChanged || cookiesChanged;
    }

    @action loadData = () => {
        this.loading = true;
        this.error = null;

        if (!adminConfig.webspaceConsentEndpoint) {
            this.error = translate('wsc.consent_routes_missing');
            this.loading = false;

            return;
        }

        Requester.get(this.url)
            .then(action((response) => {
                this.settings = {...response.settings};
                this.originalSettings = {...response.settings};
                this.cookieGroups = response.cookieGroups || [];

                const assigned = [];
                this.cookieGroups.forEach((group) => {
                    group.cookies.forEach((cookie) => {
                        if (cookie.assigned) {
                            assigned.push(cookie.id);
                        }
                    });
                });
                this.assignedCookieIds = assigned;
                this.originalCookieIds = [...assigned];
                this.loading = false;
            }))
            .catch(action(() => {
                this.error = translate('wsc.consent_load_error');
                this.loading = false;
            }));
    };

    @action handleErrorClose = () => {
        this.error = null;
    };

    @action setSetting = (key: string, value: *) => {
        this.settings[key] = value;
    };

    @action toggleCookie = (cookieId: number, checked: boolean) => {
        if (checked) {
            if (!this.assignedCookieIds.includes(cookieId)) {
                this.assignedCookieIds.push(cookieId);
            }
        } else {
            this.assignedCookieIds = this.assignedCookieIds.filter((id) => id !== cookieId);
        }
    };

    @action handleSubmit = () => {
        this.saving = true;

        this.error = null;

        Requester.put(
            this.url,
            {
                settings: toJS(this.settings),
                cookieIds: toJS(this.assignedCookieIds),
            }
        ).then(action(() => {
            this.originalSettings = {...toJS(this.settings)};
            this.originalCookieIds = [...this.assignedCookieIds];
            this.saving = false;
        })).catch(action(() => {
            this.error = translate('wsc.consent_save_error');
            this.saving = false;
        }));
    };

    renderSelect(key: string, label: string, values: Array<string>, translationPrefix: string) {
        return (
            <FormComponent.Field colSpan={6} label={translate(label)}>
                <SingleSelect
                    onChange={(value) => this.setSetting(key, value)}
                    value={this.settings[key]}
                >
                    {values.map((value) => (
                        <SingleSelect.Option key={value} value={value}>
                            {translate(translationPrefix + value)}
                        </SingleSelect.Option>
                    ))}
                </SingleSelect>
            </FormComponent.Field>
        );
    }

    renderCheckbox(key: string, label: string) {
        return (
            <FormComponent.Field colSpan={6} label={translate(label)}>
                <Checkbox
                    checked={!!this.settings[key]}
                    onChange={(checked) => this.setSetting(key, checked)}
                />
            </FormComponent.Field>
        );
    }

    renderText(key: string, label: string) {
        return (
            <FormComponent.Field colSpan={6} label={translate(label)}>
                <Input
                    onChange={(value) => this.setSetting(key, value)}
                    value={this.settings[key] || ''}
                />
            </FormComponent.Field>
        );
    }

    render() {
        if (this.loading) {
            return null;
        }

        const errorSnackbar = this.error && (
            <Snackbar message={this.error} onCloseClick={this.handleErrorClose} type="error" visible={true} />
        );

        if (!adminConfig.webspaceConsentEndpoint) {
            return errorSnackbar;
        }

        return (
            <FormComponent>
                {errorSnackbar}
                <FormComponent.Section label={translate('wsc.consent_banner_settings')}>
                    {this.renderCheckbox('enabled', 'wsc.consent_enabled')}
                    {this.renderSelect('position', 'wsc.consent_banner_position', POSITION_VALUES, 'wsc.consent_position_')}
                    {this.renderSelect('layout', 'wsc.consent_layout', LAYOUT_VALUES, 'wsc.consent_layout_')}
                    {this.renderSelect('theme', 'wsc.consent_theme', THEME_VALUES, 'wsc.consent_theme_')}
                    <FormComponent.Field
                        colSpan={6}
                        description={translate('wsc.consent_revision_info')}
                        label={translate('wsc.consent_revision')}
                    >
                        <Number
                            onChange={(value) => this.setSetting('revision', value)}
                            value={this.settings.revision}
                        />
                    </FormComponent.Field>
                    {this.renderCheckbox('autoClearCookies', 'wsc.consent_auto_clear_cookies')}
                    {this.renderCheckbox('hideFromBots', 'wsc.consent_hide_from_bots')}
                    {this.renderCheckbox('manageScriptTags', 'wsc.consent_manage_script_tags')}
                </FormComponent.Section>

                <FormComponent.Section label={translate('wsc.consent_appearance')}>
                    <FormComponent.Field colSpan={6} label={translate('wsc.consent_border_radius')}>
                        <Number
                            onChange={(value) => this.setSetting('borderRadius', value)}
                            value={this.settings.borderRadius}
                        />
                    </FormComponent.Field>
                    {this.renderCheckbox('flipButtons', 'wsc.consent_flip_buttons')}
                    {this.renderCheckbox('equalWeightButtons', 'wsc.consent_equal_weight_buttons')}
                    {this.renderCheckbox('disablePageInteraction', 'wsc.consent_disable_page_interaction')}
                </FormComponent.Section>

                {this.settings.theme === 'custom' && (
                    <FormComponent.Section label={translate('wsc.consent_custom_theme')}>
                        {this.renderText('customBackgroundColor', 'wsc.consent_custom_background_color')}
                        {this.renderText('customTextColor', 'wsc.consent_custom_text_color')}
                        {this.renderText('customPrimaryButtonBgColor', 'wsc.consent_custom_primary_bg')}
                        {this.renderText('customPrimaryButtonTextColor', 'wsc.consent_custom_primary_text')}
                        {this.renderText('customSecondaryButtonBgColor', 'wsc.consent_custom_secondary_bg')}
                        {this.renderText('customSecondaryButtonTextColor', 'wsc.consent_custom_secondary_text')}
                    </FormComponent.Section>
                )}

                <FormComponent.Section label={translate('wsc.consent_button_texts')}>
                    {this.renderText('acceptAllText', 'wsc.consent_accept_all_text')}
                    {this.renderText('acceptNecessaryText', 'wsc.consent_accept_necessary_text')}
                    {this.renderText('showPreferencesText', 'wsc.consent_show_preferences_text')}
                    {this.renderText('savePreferencesText', 'wsc.consent_save_preferences_text')}
                </FormComponent.Section>

                <FormComponent.Section label={translate('wsc.consent_settings_button')}>
                    {this.renderCheckbox('settingsButtonEnabled', 'wsc.consent_settings_button_enabled')}
                    {this.renderSelect(
                        'settingsButtonPosition',
                        'wsc.consent_settings_button_position',
                        BUTTON_POSITION_VALUES,
                        'wsc.consent_settings_button_position_'
                    )}
                    {this.renderSelect(
                        'settingsButtonIcon',
                        'wsc.consent_settings_button_icon',
                        BUTTON_ICON_VALUES,
                        'wsc.consent_settings_button_icon_'
                    )}
                </FormComponent.Section>

                <FormComponent.Section label={translate('wsc.consent_legal_pages')}>
                    {this.renderText('privacyPageUuid', 'wsc.consent_privacy_page_uuid')}
                    {this.renderText('imprintPageUuid', 'wsc.consent_imprint_page_uuid')}
                    {this.renderText('privacyUrl', 'wsc.consent_privacy_url')}
                    {this.renderText('imprintUrl', 'wsc.consent_imprint_url')}
                </FormComponent.Section>

                <FormComponent.Section label={translate('wsc.consent_cookie_selection')}>
                    {this.cookieGroups.length === 0 && (
                        <FormComponent.Field colSpan={12} label={translate('wsc.consent_no_cookies')}>
                            <span />
                        </FormComponent.Field>
                    )}
                    {this.cookieGroups.map((group, index) => (
                        <FormComponent.Field
                            colSpan={12}
                            description={index === 0 ? translate('wsc.consent_cookie_selection_info') : undefined}
                            key={group.categoryKey}
                            label={group.categoryTitle}
                        >
                            <div>
                                {group.cookies.map((cookie) => (
                                    <div key={cookie.id}>
                                        <Checkbox
                                            checked={this.assignedCookieIds.includes(cookie.id)}
                                            onChange={(checked) => this.toggleCookie(cookie.id, checked)}
                                        >
                                            {cookie.title + ' (' + cookie.technicalName + ')'
                                                + (cookie.active ? '' : ' – ' + translate('wsc.consent_inactive'))}
                                        </Checkbox>
                                    </div>
                                ))}
                            </div>
                        </FormComponent.Field>
                    ))}
                </FormComponent.Section>
            </FormComponent>
        );
    }
}

WebspaceConsentForm.getDerivedRouteAttributes = () => {
    return {};
};

const formWithToolbar = withToolbar(WebspaceConsentForm, function() {
    return {
        items: [
            {
                disabled: !this.dirty || !adminConfig.webspaceConsentEndpoint,
                icon: 'su-save',
                label: translate('sulu_admin.save'),
                loading: this.saving,
                onClick: this.handleSubmit,
                type: 'button',
            },
        ],
    };
});

export default formWithToolbar;
