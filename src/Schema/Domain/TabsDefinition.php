<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

/**
 * Parallel panels. The default slot holds TabDefinition nodes, so the tree walker finds their children.
 * The active tab is named by key, or by its 1-based position among the visible tabs. The browser may
 * remember the selected tab (`persistTab`, which needs a stable key) and show it in the query string.
 *
 * @api
 */
final readonly class TabsDefinition implements ComponentDefinition, Disableable
{
    /**
     * @throws \InvalidArgumentException when the query parameter name is not a plain name
     */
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
        public bool $persistTab = false,
        public ?string $queryParam = null,
        private Disablement $disablement = new Disablement(),
        public bool $wizard = false
    ) {
        if (null !== $queryParam && 1 !== preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,31}\z/', $queryParam)) {
            throw new \InvalidArgumentException(\sprintf(
                'Invalid query parameter "%s": start with a letter, then use letters, digits, "-" or "_", at most 32 characters.',
                $queryParam
            ));
        }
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
}
