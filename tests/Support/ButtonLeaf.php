<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\Visibility;
use Devgeek\BeaconAdmin\Shared\Domain\ButtonDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/** A tree node that holds a Shared button, as the Action context will place its buttons. */
final readonly class ButtonLeaf implements ComponentDefinition
{
    public function __construct(
        public ButtonDefinition $button,
        private string $key,
        private Visibility $visibility = new Visibility(),
    ) {
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function key(): ComponentKey
    {
        return new ComponentKey($this->key);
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
        return new ChildSlots();
    }
}
