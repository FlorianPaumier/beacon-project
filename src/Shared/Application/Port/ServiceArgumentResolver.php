<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Application\Port;

/** @api */
interface ServiceArgumentResolver
{
    /**
     * The service offered for a declared type, or null.
     *
     * @throws \Throwable
     */
    public function resolve(string $type): ?object;
}
