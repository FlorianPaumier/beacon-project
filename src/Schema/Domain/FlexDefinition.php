<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/**
 * A row from a breakpoint up, a column below it.
 *
 * @api
 */
final readonly class FlexDefinition implements ComponentDefinition, Disableable, Placeable
{
    // @mago-expect lint:excessive-parameter-list
    // @mago-expect analysis:unhandled-thrown-type
    public function __construct(
        private ComponentKey $key,
        public Breakpoint $from = Breakpoint::Default,
        private ChildSlots $slots = new ChildSlots(),
        private Visibility $visibility = new Visibility(),
        private Disablement $disablement = new Disablement(),
        private GridPlacement $placement = new GridPlacement(),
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
    public function disablement(): Disablement
    {
        return $this->disablement;
    }

    #[\Override]
    public function slots(): ChildSlots
    {
        return $this->slots;
    }

    #[\Override]
    public function placement(): GridPlacement
    {
        return $this->placement;
    }
}
