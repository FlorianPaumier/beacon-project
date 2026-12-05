<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * Submitted state names a path that no component of the rebuilt schema declares.
 *
 * @api
 */
final class UnknownStatePath extends \UnexpectedValueException
{
    public static function at(string $path): self
    {
        return new self(\sprintf('The state has no declared value at "%s".', $path));
    }
}
