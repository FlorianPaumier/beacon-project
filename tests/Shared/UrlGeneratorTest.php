<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Infrastructure\SymfonyUrlGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Exception\MissingMandatoryParametersException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

final class UrlGeneratorTest extends TestCase
{
    /** @throws \Throwable */
    public function testGeneratesAnApplicationPath(): void
    {
        static::assertSame('/orders/42', self::generator()->generate('order', ['id' => 42]));
    }

    /** @return iterable<string, array{string, class-string<\Throwable>}> */
    public static function invalidRoutes(): iterable
    {
        yield 'unknown route' => ['missing', RouteNotFoundException::class];
        yield 'missing parameter' => ['order', MissingMandatoryParametersException::class];
    }

    /** @throws \Throwable */
    #[DataProvider('invalidRoutes')]
    public function testNormalizesRoutingFailures(string $route, string $previous): void
    {
        try {
            self::generator()->generate($route);
            static::fail('Invalid route generation should fail.');
        } catch (\InvalidArgumentException $exception) {
            static::assertStringContainsString('route "'.$route.'"', $exception->getMessage());
            static::assertSame($previous, get_debug_type($exception->getPrevious()));
        }
    }

    private static function generator(): SymfonyUrlGenerator
    {
        $routes = new RouteCollection();
        $routes->add('order', new Route('/orders/{id}'));

        return new SymfonyUrlGenerator(new UrlGenerator($routes, new RequestContext()));
    }
}
