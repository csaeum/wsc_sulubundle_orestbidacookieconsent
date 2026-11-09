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
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use WSC\SuluOrestbidaCookieConsentBundle\Admin\WSCSuluOrestbidaCookieConsentAdmin;
use WSC\SuluOrestbidaCookieConsentBundle\Controller\Admin\ConfigurationController;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\ConfigurationNotEmptyException;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\ConfigurationTransferTrait;
use WSC\SuluOrestbidaCookieConsentBundle\Tests\Support\OrmTestCase;

/**
 * Prüft Download und Upload der Consent-Konfiguration über die Admin-API.
 */
final class ConfigurationControllerTest extends OrmTestCase
{
    use ConfigurationTransferTrait;

    private ?string $uploadFile = null;

    protected function tearDown(): void
    {
        if (null !== $this->uploadFile && \is_file($this->uploadFile)) {
            \unlink($this->uploadFile);
        }
    }

    public function testExportIsADownload(): void
    {
        $this->seedConfiguration();

        $response = $this->createController()->exportAction();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        self::assertStringContainsString(ConfigurationController::EXPORT_FILENAME, (string) $response->headers->get('Content-Disposition'));
        self::assertStringContainsString('"analytics-tool"', (string) $response->getContent());
    }

    public function testUploadImportsIntoEmptyInstallation(): void
    {
        $this->seedConfiguration();
        $json = $this->createExporter()->exportToJson();
        $this->clearConfiguration();

        $response = $this->createController()->importAction($this->uploadRequest($json));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['cookies' => 2, 'webspaces' => 1], \json_decode((string) $response->getContent(), true));
    }

    public function testUploadIntoFilledInstallationIsRejected(): void
    {
        $this->seedConfiguration();

        $this->expectException(ConfigurationNotEmptyException::class);

        $this->createController()->importAction($this->uploadRequest($this->createExporter()->exportToJson()));
    }

    public function testUploadWithoutFileIsRejected(): void
    {
        $this->expectException(MissingParameterException::class);

        $this->createController()->importAction(new Request());
    }

    public function testSecurityContext(): void
    {
        self::assertSame(WSCSuluOrestbidaCookieConsentAdmin::SECURITY_CONTEXT, $this->createController()->getSecurityContext());
    }

    private function uploadRequest(string $json): Request
    {
        $this->uploadFile = (string) \tempnam(\sys_get_temp_dir(), 'wsc-consent');
        \file_put_contents($this->uploadFile, $json);

        return new Request(files: ['file' => new UploadedFile($this->uploadFile, 'export.json', 'application/json', null, true)]);
    }

    private function createController(): ConfigurationController
    {
        $viewHandler = $this->createStub(ViewHandlerInterface::class);
        $viewHandler->method('handle')->willReturnCallback(
            static fn (View $view): Response => new JsonResponse($view->getData(), $view->getStatusCode() ?? 200),
        );

        return new ConfigurationController($viewHandler, $this->createExporter(), $this->createImporter());
    }
}
