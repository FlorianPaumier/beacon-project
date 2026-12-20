<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Action\Domain;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\Visibility;
use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

/** @api */
final readonly class ActionDefinition implements ComponentDefinition
{
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public ComponentKey $name,
        public Ability $ability,
        public \Closure $handle,
        public Label|\Closure|null $label,
        public Color $color,
        public Visibility $display,
        public bool|\Closure $disabled,
        public bool $recordRequired,
        public ?ModalDefinition $modal,
        public ?Label $successNotification
    ) {
    }

    #[\Override]
    public function key(): ComponentKey
    {
        return $this->name;
    }

    #[\Override]
    public function statePath(): ?StatePath
    {
        return null;
    }

    #[\Override]
    public function visibility(): Visibility
    {
        return $this->display;
    }

    #[\Override]
    public function slots(): ChildSlots
    {
        // Modal components have their own form and do not share the surrounding schema state.
        return new ChildSlots();
    }
}
