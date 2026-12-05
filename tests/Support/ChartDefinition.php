<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\Visibility;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/** A host application's definition of a custom component. */
final readonly class ChartDefinition implements ComponentDefinition
{
    public function __construct(
        private ComponentKey $key,
        public string|\Closure|null $heading = null,
        private ChildSlots $slots = new ChildSlots(),
        private Visibility $visibility = new Visibility(),
    ) {
    }

    #[\Override]
    public function key(): ComponentKey
    {
        return $this->key;
    }

    #[\Override]
    public function statePath(): ?StatePath
    {
        return null;
    }

    #[\Override]
    public function visibility(): Visibility
    {
        return $this->visibility;
    }

    #[\Override]
    public function slots(): ChildSlots
    {
        return $this->slots;
    }
}
