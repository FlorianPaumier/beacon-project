<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/**
 * An invisible wrapper that shares a state path or a condition. Without its own columns it
 * inherits those of the grid it sits in.
 *
 * @api
 */
final readonly class GroupDefinition implements ComponentDefinition, Disableable, KeyInheritance, Placeable
{
    // @mago-expect lint:excessive-parameter-list
    // @mago-expect analysis:unhandled-thrown-type
    public function __construct(
        private ComponentKey $key,
        private ?StatePath $statePath = null,
        private ChildSlots $slots = new ChildSlots(),
        private Visibility $visibility = new Visibility(),
        private Disablement $disablement = new Disablement(),
        private GridPlacement $placement = new GridPlacement(),
        private bool $inheritsKey = true,
        public ?ResponsiveValue $columns = null,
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
        return $this->statePath;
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

    #[\Override]
    public function inheritsKey(): bool
    {
        return $this->inheritsKey;
    }
}
