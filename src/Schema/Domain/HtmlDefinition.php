<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/**
 * Developer HTML. It is never printed as is: the renderer passes it through the HtmlSanitizer port.
 *
 * @api
 */
final readonly class HtmlDefinition implements ComponentDefinition, Placeable
{
    // @mago-expect analysis:unhandled-thrown-type
    public function __construct(
        private ComponentKey $key,
        public string|\Closure $content = '',
        private Visibility $visibility = new Visibility(),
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
    public function slots(): ChildSlots
    {
        return new ChildSlots();
    }

    #[\Override]
    public function placement(): GridPlacement
    {
        return $this->placement;
    }
}
