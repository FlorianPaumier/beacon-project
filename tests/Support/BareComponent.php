<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Component;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/**
 * A custom component that sets neither a key nor a key prefix.
 *
 * @phpstan-consistent-constructor
 */
class BareComponent extends Component
{
    public static function make(): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder;
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new ChartDefinition($this->resolveKey($fallbackKey));
    }
}
