<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Application\Port;

/** @api */
interface UrlGenerator
{
    /**
     * The path of a named route. Route names come from definitions, never from user input.
     *
     * @param array<string, mixed> $parameters
     *
     * @throws \InvalidArgumentException when the route does not exist or a parameter is missing
     */
    public function generate(string $route, array $parameters = []): string;
}
