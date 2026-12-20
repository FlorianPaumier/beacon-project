<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Infrastructure;

use Devgeek\BeaconAdmin\Shared\Application\Port\UrlGenerator;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** @api */
class SymfonyUrlGenerator implements UrlGenerator
{
    public function __construct(
        private readonly UrlGeneratorInterface $router
    ) {
    }

    #[\Override]
    public function generate(string $route, array $parameters = []): string
    {
        try {
            return $this->router->generate($route, $parameters, UrlGeneratorInterface::ABSOLUTE_PATH);
        } catch (ExceptionInterface $exception) {
            throw new \InvalidArgumentException(
                \sprintf('Cannot generate a URL for route "%s": %s', $route, $exception->getMessage()),
                previous: $exception
            );
        }
    }
}
