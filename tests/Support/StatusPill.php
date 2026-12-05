<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetColor;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetLabel;

/**
 * A host application's own builder.
 *
 * @phpstan-consistent-constructor
 */
class StatusPill extends ComponentBuilder
{
    use CanSetColor;
    use CanSetLabel;

    /** @throws \ValueError */
    public static function make(): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder;
    }

    /** @throws \ValueError */
    #[\Override]
    protected function setUp(): void
    {
        $this->color('gray');
    }
}
