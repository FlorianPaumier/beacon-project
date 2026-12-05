<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * What closures use to change state. Setting a value does not run the update hook of the
 * component that owns the path.
 *
 * @api
 */
interface StateWriter
{
    /** @throws \InvalidArgumentException on a malformed path */
    public function set(string $path, mixed $value): void;
}
