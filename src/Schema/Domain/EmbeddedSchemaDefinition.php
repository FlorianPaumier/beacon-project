<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/**
 * Another schema of the same host, placed inside this one. Its components are this node's children, so
 * keys, state, visibility and lookup see them like any other. The schema's own state path applies.
 *
 * @api
 */
final readonly class EmbeddedSchemaDefinition implements ComponentDefinition, Placeable
{
    // @mago-expect analysis:unhandled-thrown-type
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        private ComponentKey $key,
        private ?StatePath $statePath = null,
        private ChildSlots $slots = new ChildSlots(),
        private Visibility $visibility = new Visibility(),
        private GridPlacement $placement = new GridPlacement(),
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
