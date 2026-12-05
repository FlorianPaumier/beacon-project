<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/** @api */
final class InvalidStateValue extends \UnexpectedValueException
{
    public static function at(string $path, string $expected, mixed $value): self
    {
        return new self(\sprintf('The state at "%s" must be %s, %s found.', $path, $expected, get_debug_type($value)));
    }
}
