<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

/**
 * Parallel panels. The default slot holds TabDefinition nodes, so the tree walker finds their children.
 * The active tab is named by key, or by its 1-based position among the visible tabs.
 *
 * @api
 */
final readonly class TabsDefinition implements ComponentDefinition
{
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        private ComponentKey $key,
        public Label|\Closure|null $label = null,
        public ?ComponentKey $activeKey = null,
        public ?int $activePosition = null,
        public bool $vertical = false,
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
