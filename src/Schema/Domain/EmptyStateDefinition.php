<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

/** @api */
final readonly class EmptyStateDefinition implements ComponentDefinition
{
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        private ComponentKey $key,
        public Label|\Closure $heading,
        public Label|\Closure|null $description = null,
        public ?string $icon = null,
        public bool $compact = false,
        public bool $contained = true,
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
