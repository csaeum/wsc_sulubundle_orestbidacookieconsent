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

namespace WSC\SuluOrestbidaCookieConsentBundle\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use WSC\SuluOrestbidaCookieConsentBundle\DataImport\DefaultCookieImporter;

/**
 * Spielt den Standard-Cookie-Grundstock ein, wenn noch keine Cookies existieren.
 */
#[AsCommand(
    name: 'wsc:cookie-consent:import-defaults',
    description: 'Imports the default cookies (de/en/fr) if no cookies exist yet',
)]
final class ImportDefaultCookiesCommand extends Command
{
    public function __construct(private readonly DefaultCookieImporter $importer)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $result = $this->importer->import();
        } catch (\RuntimeException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        if ($result['skipped']) {
            $io->info('Cookies exist already, import skipped. Existing data stays unchanged.');

            return Command::SUCCESS;
        }

        $io->success(\sprintf(
            '%d default cookies imported. Select them per webspace in the admin (Webspaces > Cookie Consent).',
            $result['cookies'],
        ));

        return Command::SUCCESS;
    }
}
