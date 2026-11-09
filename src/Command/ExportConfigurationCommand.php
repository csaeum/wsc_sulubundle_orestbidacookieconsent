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
use WSC\SuluOrestbidaCookieConsentBundle\DataTransfer\ConfigurationExporter;

/**
 * Exportiert die Consent-Konfiguration als JSON-Datei oder auf die Standardausgabe.
 */
#[AsCommand(
    name: 'wsc:cookie-consent:export',
    description: 'Exports the consent configuration (cookies, webspace assignment and settings) as JSON',
)]
final class ExportConfigurationCommand extends Command
{
    public function __construct(private readonly ConfigurationExporter $exporter)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('file', InputArgument::OPTIONAL, 'Target file, without it the JSON is written to stdout');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $json = $this->exporter->exportToJson();

        $file = $input->getArgument('file');
        if (!\is_string($file)) {
            $output->write($json, false, OutputInterface::OUTPUT_RAW);

            return Command::SUCCESS;
        }

        $io = new SymfonyStyle($input, $output);
        if (false === @\file_put_contents($file, $json)) {
            $io->error(\sprintf('The file "%s" could not be written.', $file));

            return Command::FAILURE;
        }

        $io->success(\sprintf('Consent configuration exported to "%s".', $file));

        return Command::SUCCESS;
    }
}
