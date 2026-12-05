<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * What a badge shows. Values that are closures are evaluated at render time.
 *
 * @api
 */
final readonly class BadgeDefinition
{
    public function __construct(
        public string $name,
        public ?ComponentKey $key,
        public Label|\Closure|null $label,
        public Color|\Closure $color,
    ) {
    }
}
