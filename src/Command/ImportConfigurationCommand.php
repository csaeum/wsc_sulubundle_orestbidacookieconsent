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
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use WSC\SuluOrestbidaCookieConsentBundle\DataTransfer\ConfigurationImporter;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\ConfigurationNotEmptyException;
use WSC\SuluOrestbidaCookieConsentBundle\Exception\InvalidConfigurationFileException;

/**
 * Importiert eine exportierte Consent-Konfiguration in eine leere Installation.
 */
#[AsCommand(
    name: 'wsc:cookie-consent:import',
    description: 'Imports an exported consent configuration into an empty installation',
)]
final class ImportConfigurationCommand extends Command
{
    public function __construct(private readonly ConfigurationImporter $importer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('file', InputArgument::REQUIRED, 'JSON file created by wsc:cookie-consent:export');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $file = (string) $input->getArgument('file');
        $json = \is_file($file) ? @\file_get_contents($file) : false;
        if (false === $json) {
            $io->error(\sprintf('The file "%s" could not be read.', $file));

            return Command::FAILURE;
        }

        try {
            $result = $this->importer->importJson($json);
        } catch (InvalidConfigurationFileException|ConfigurationNotEmptyException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $io->success(\sprintf(
            'Import finished: %d cookies, settings of %d webspaces.',
            $result['cookies'],
            $result['webspaces'],
        ));

        return Command::SUCCESS;
    }
}
