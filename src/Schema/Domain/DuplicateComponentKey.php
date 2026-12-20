<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/** @api */
final class DuplicateComponentKey extends \LogicException
{
    public static function at(ComponentPath $path): self
    {
        return new self(\sprintf(
            'Two components share the key "%s". Give one of them an explicit key().',
            $path->value
        ));
    }
}
