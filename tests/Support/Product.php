<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

final readonly class Product
{
    public function __construct(
        public int $id,
        public string $name
    ) {
    }
}
