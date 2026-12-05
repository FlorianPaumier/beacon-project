<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

/** @api */
final readonly class TextDefinition implements ComponentDefinition
{
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        private ComponentKey $key,
        public Label|\Closure|null $content = null,
        public Color|\Closure|null $color = null,
        public TextWeight|\Closure|null $weight = null,
        public TextSize|\Closure|null $size = null,
        public bool $badge = false,
        public bool|\Closure $copyable = false,
        public Label|\Closure|null $tooltip = null,
        public string|int|float|\Closure|null $copyableState = null,
        public Label|\Closure|null $copyMessage = null,
        public int|\Closure $copyMessageDuration = 2000,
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
        return new ChildSlots();
    }
}
