<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Render;

/** @api */
final class InvalidDefinitionValue extends \UnexpectedValueException
{
    public static function returned(string $subject, string $property, string $expected, mixed $actual): self
    {
        return new self(\sprintf(
            '%s: "%s" must be %s, got %s.',
            $subject,
            $property,
            $expected,
            get_debug_type($actual)
        ));
    }
}
