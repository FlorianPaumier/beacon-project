<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

/**
 * A status block. Its controls live in the header slot, its footer in the footer slot.
 * The status gives the color; an explicit color replaces it.
 *
 * @api
 */
final readonly class CalloutDefinition implements ComponentDefinition
{
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        private ComponentKey $key,
        public Label|\Closure|null $heading = null,
        public Label|\Closure|null $description = null,
        public CalloutStatus|\Closure $status = CalloutStatus::Info,
        public Color|\Closure|null $color = null,
        public ?string $icon = null,
        public ?CalloutRole $role = null,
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
