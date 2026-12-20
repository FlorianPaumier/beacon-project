<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Component;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/**
 * A host application's own builder, as the docs show it.
 *
 * @phpstan-consistent-constructor
 */
class Chart extends Component
{
    private string|\Closure|null $heading = null;

    /** @throws \InvalidArgumentException */
    public static function make(string $key): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->key($key);
    }

    public function heading(string|\Closure $heading): static
    {
        $this->heading = $heading;

        return $this;
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new ChartDefinition(
            $this->resolveKey($fallbackKey),
            $this->heading,
            $this->compileChildSlots(),
            $this->toVisibility()
        );
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'chart';
    }
}
