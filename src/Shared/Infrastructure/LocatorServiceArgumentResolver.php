<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Infrastructure;

use Devgeek\BeaconAdmin\Shared\Application\Port\ServiceArgumentResolver;
use Psr\Container\ContainerInterface;

/** @api */
class LocatorServiceArgumentResolver implements ServiceArgumentResolver
{
    /** @param ContainerInterface $services holds only the services that opted in, by type */
    public function __construct(
        private readonly ContainerInterface $services,
    ) {
    }

    /** @throws \Psr\Container\ContainerExceptionInterface */
    #[\Override]
    public function resolve(string $type): ?object
    {
        if (!$this->services->has($type)) {
            return null;
        }

        // @mago-expect analysis:mixed-assignment
        $service = $this->services->get($type);

        return \is_object($service) ? $service : null;
    }
}
