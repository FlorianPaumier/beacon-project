<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

/**
 * Joined controls that share one label and one help text. One column per child unless set.
 *
 * @api
 */
final readonly class FusedGroupDefinition implements ComponentDefinition, Disableable, Placeable
{
    // @mago-expect lint:excessive-parameter-list
    // @mago-expect analysis:unhandled-thrown-type
    public function __construct(
        private ComponentKey $key,
        public Label|\Closure|null $label = null,
        public Label|\Closure|null $helperText = null,
        public ?ResponsiveValue $columns = null,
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
