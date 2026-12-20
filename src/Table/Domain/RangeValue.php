<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\Domain;

final readonly class RangeValue
{
    public function __construct(
        public ?string $min,
        public ?string $max
    ) {
    }

    public function contains(string $value): bool
    {
        return (null === $this->min || $value >= $this->min) && (null === $this->max || $value <= $this->max);
    }
}
