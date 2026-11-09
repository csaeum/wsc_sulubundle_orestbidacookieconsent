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

namespace WSC\SuluOrestbidaCookieConsentBundle\Tests\Service;

use PHPUnit\Framework\TestCase;
use Sulu\Route\Application\Routing\Generator\RouteGeneratorInterface;
use Sulu\Route\Domain\Model\Route;
use Sulu\Route\Domain\Repository\RouteRepositoryInterface;
use WSC\SuluOrestbidaCookieConsentBundle\Service\LegalUrlResolver;

/**
 * Prüft die Auflösung der Datenschutz- und Impressum-Seiten ohne Datenbank.
 */
final class LegalUrlResolverTest extends TestCase
{
    public function testEmptyUuidResolvesToNull(): void
    {
        $resolver = $this->createResolver(null);

        self::assertNull($resolver->resolvePageUrl(null, ['de'], 'domain-xx'));
        self::assertNull($resolver->resolvePageUrl('', ['de'], 'domain-xx'));
    }

    public function testRouteOfThePageIsGenerated(): void
    {
        $resolver = $this->createResolver(['de' => new Route('pages', 'uuid-1', 'de', '/datenschutz', 'domain-xx')]);

        self::assertSame('/de/datenschutz', $resolver->resolvePageUrl('uuid-1', ['de'], 'domain-xx'));
    }

    public function testFallbackChainIsUsedInOrder(): void
    {
        $resolver = $this->createResolver(['en' => new Route('pages', 'uuid-1', 'en', '/privacy', 'domain-xx')]);

        self::assertSame('/en/privacy', $resolver->resolvePageUrl('uuid-1', ['de', 'en'], 'domain-xx'));
    }

    public function testHistoryRouteIsNoValidTarget(): void
    {
        // Sulu marks history entries with a dedicated resource key
        $route = new Route(Route::HISTORY_RESOURCE_KEY, 'uuid-1', 'de', '/alt', 'domain-xx');

        self::assertNull($this->createResolver(['de' => $route])->resolvePageUrl('uuid-1', ['de'], 'domain-xx'));
    }

    public function testMissingRouteResolvesToNull(): void
    {
        self::assertNull($this->createResolver([])->resolvePageUrl('uuid-1', ['de', 'en'], 'domain-xx'));
    }

    public function testUnavailableRouteTableResolvesToNull(): void
    {
        $repository = $this->createStub(RouteRepositoryInterface::class);
        $repository->method('findOneBy')->willThrowException(new \RuntimeException('no table'));

        $resolver = new LegalUrlResolver($repository, $this->createStub(RouteGeneratorInterface::class));

        self::assertNull($resolver->resolvePageUrl('uuid-1', ['de'], 'domain-xx'));
    }

    public function testFailingGeneratorResolvesToNull(): void
    {
        $repository = $this->createStub(RouteRepositoryInterface::class);
        $repository->method('findOneBy')->willReturn(new Route('pages', 'uuid-1', 'de', '/datenschutz', 'domain-xx'));
        $generator = $this->createStub(RouteGeneratorInterface::class);
        $generator->method('generate')->willThrowException(new \RuntimeException('no url'));

        self::assertNull((new LegalUrlResolver($repository, $generator))->resolvePageUrl('uuid-1', ['de'], 'domain-xx'));
    }

    /**
     * @param array<string, Route>|null $routesByLocale
     */
    private function createResolver(?array $routesByLocale): LegalUrlResolver
    {
        $repository = $this->createStub(RouteRepositoryInterface::class);
        $repository->method('findOneBy')->willReturnCallback(
            static fn (array $filters): ?Route => $routesByLocale[$filters['locale']] ?? null,
        );

        $generator = $this->createStub(RouteGeneratorInterface::class);
        $generator->method('generate')->willReturnCallback(
            static fn (string $slug, ?string $locale = null): string => '/' . $locale . $slug,
        );

        return new LegalUrlResolver($repository, $generator);
    }
}
