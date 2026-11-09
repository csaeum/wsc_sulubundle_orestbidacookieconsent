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

use FOS\RestBundle\View\ViewHandlerInterface;
use Sulu\Component\Rest\AbstractRestController;
use Sulu\Component\Rest\Exception\MissingParameterException;
use Sulu\Component\Security\SecuredControllerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use WSC\SuluOrestbidaCookieConsentBundle\Admin\WSCSuluOrestbidaCookieConsentAdmin;
use WSC\SuluOrestbidaCookieConsentBundle\DataTransfer\ConfigurationExporter;
use WSC\SuluOrestbidaCookieConsentBundle\DataTransfer\ConfigurationImporter;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\InvalidConfigurationFileException;

/**
 * Export (Download) und Import (Upload, Feld „file") der Consent-Konfiguration.
 *
 * Rechte über den Cookie-Kontext: Export braucht VIEW (GET), Import ADD (POST).
 */
final class ConfigurationController extends AbstractRestController implements SecuredControllerInterface
{
    public const EXPORT_FILENAME = 'cookie-consent-configuration.json';

    public function __construct(
        ViewHandlerInterface $viewHandler,
        private readonly ConfigurationExporter $exporter,
        private readonly ConfigurationImporter $importer,
    ) {
        parent::__construct($viewHandler);
    }

    public function exportAction(): Response
    {
        $response = new Response($this->exporter->exportToJson());
        $response->headers->set('Content-Type', 'application/json; charset=utf-8');
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            self::EXPORT_FILENAME,
        ));

        return $response;
    }

    public function importAction(Request $request): Response
    {
        $file = $request->files->get('file');
        if (!$file instanceof UploadedFile) {
            throw new MissingParameterException(self::class, 'file');
        }

        $json = $file->isValid() ? @\file_get_contents($file->getPathname()) : false;
        if (false === $json) {
            throw new InvalidConfigurationFileException('The uploaded file could not be read.');
        }

        return $this->handleView($this->view($this->importer->importJson($json), 200));
    }

    public function getSecurityContext(): string
    {
        return WSCSuluOrestbidaCookieConsentAdmin::SECURITY_CONTEXT;
    }
}
