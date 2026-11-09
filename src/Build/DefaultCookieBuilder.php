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

namespace WSC\SuluOrestbidaCookieConsentBundle\Build;

use Massive\Bundle\BuildBundle\Build\BuilderContext;
use Massive\Bundle\BuildBundle\Build\BuilderInterface;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Output\OutputInterface;
use WSC\SuluOrestbidaCookieConsentBundle\DataImport\DefaultCookieImporter;

/**
 * Schritt für „sulu:build": spielt bei leerer Cookie-Tabelle den Standard-Grundstock ein,
 * damit nach einer Neuinstallation sofort Cookies bereitstehen.
 *
 * sulu:build legt das Schema ohne Migrationen an. Fehlen deshalb die Consent-Kategorien,
 * wird der Schritt mit Hinweis übersprungen statt den Build abzubrechen.
 */
final class DefaultCookieBuilder implements BuilderInterface
{
    private OutputInterface $output;

    public function __construct(private readonly DefaultCookieImporter $importer)
    {
        $this->output = new NullOutput();
    }

    public function getName(): string
    {
        return 'wsc_cookie_consent_defaults';
    }

    /**
     * @return list<string>
     */
    public function getDependencies(): array
    {
        return ['database'];
    }

    public function build(): void
    {
        try {
            $result = $this->importer->import();
        } catch (\RuntimeException $exception) {
            // sulu:build creates the schema without migrations, so the consent categories may be
            // missing; the build must not fail because of optional default data
            $this->output->writeln(\sprintf(
                ' <comment>wsc_cookie_consent_defaults</comment>: skipped, %s Afterwards run wsc:cookie-consent:import-defaults.',
                $exception->getMessage(),
            ));

            return;
        }

        $this->output->writeln($result['skipped']
            ? ' <info>wsc_cookie_consent_defaults</info>: cookies exist already, skipped'
            : \sprintf(' <info>wsc_cookie_consent_defaults</info>: imported %d default cookies', $result['cookies']));
    }

    public function setContext(BuilderContext $context): void
    {
        $this->output = $context->getOutput();
    }
}
