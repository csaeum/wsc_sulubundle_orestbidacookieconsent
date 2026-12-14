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
import {action, observable} from 'mobx';
import {observer} from 'mobx-react';
import {Button, FileUploadButton, Form, Loader} from 'sulu-admin-bundle/components';
import Snackbar from 'sulu-admin-bundle/components/Snackbar';
import {translate} from 'sulu-admin-bundle/utils';
import {adminConfig} from '../../adminConfig';

/**
 * Import/export page of the consent configuration.
 *
 * The export downloads the JSON file, the import uploads it. The server only imports into an
 * empty installation and answers with a translated message (detail) otherwise.
 */
@observer
class ImportExportView extends React.Component<*> {
    @observable importing: boolean = false;
    @observable successMessage: ?string = null;
    @observable errorMessage: ?string = null;

    get canImport(): boolean {
        return !!this.props.route.options.canImport;
    }

    handleExport = () => {
        window.location.assign(adminConfig.configurationExportEndpoint);
    };

    @action handleUpload = (file: File) => {
        this.importing = true;
        this.successMessage = null;
        this.errorMessage = null;

        const formData = new FormData();
        formData.append('file', file);

        fetch(adminConfig.configurationImportEndpoint, {body: formData, credentials: 'same-origin', method: 'POST'})
            .then((response) => response.json().then(action((data) => {
                this.importing = false;

                if (!response.ok) {
                    this.errorMessage = data.detail || data.message || translate('wsc.consent_import_failed');

                    return;
                }

                this.successMessage = translate('wsc.consent_import_result', {
                    cookies: data.cookies,
                    webspaces: data.webspaces,
                });
            })))
            .catch(action(() => {
                this.importing = false;
                this.errorMessage = translate('wsc.consent_import_failed');
            }));
    };

    @action handleCloseError = () => {
        this.errorMessage = null;
    };

    @action handleCloseSuccess = () => {
        this.successMessage = null;
    };

    render() {
        if (!adminConfig.configurationExportEndpoint || !adminConfig.configurationImportEndpoint) {
            return <Snackbar message={translate('wsc.consent_routes_missing')} type="error" visible={true} />;
        }

        return (
            <Form>
                {this.errorMessage && (
                    <Snackbar message={this.errorMessage} onCloseClick={this.handleCloseError} type="error" visible={true} />
                )}
                {this.successMessage && (
                    <Snackbar
                        message={this.successMessage}
                        onCloseClick={this.handleCloseSuccess}
                        type="success"
                        visible={true}
                    />
                )}

                <Form.Section label={translate('wsc.consent_export_title')}>
                    <Form.Field colSpan={12} description={translate('wsc.consent_export_description')}>
                        <Button icon="su-download" onClick={this.handleExport} skin="primary">
                            {translate('wsc.consent_export_button')}
                        </Button>
                    </Form.Field>
                </Form.Section>

                <Form.Section label={translate('wsc.consent_import_title')}>
                    <Form.Field colSpan={12} description={translate('wsc.consent_import_description')}>
                        <FileUploadButton
                            accept="application/json"
                            disabled={this.importing || !this.canImport}
                            icon="su-upload"
                            onUpload={this.handleUpload}
                            skin="primary"
                        >
                            {translate('wsc.consent_import_button')}
                        </FileUploadButton>
                    </Form.Field>
                    {this.importing && (
                        <Form.Field colSpan={12}>
                            <Loader />
                        </Form.Field>
                    )}
                </Form.Section>
            </Form>
        );
    }
}

export default ImportExportView;
