<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Icon;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

/** @api */
final readonly class SectionDefinition implements ComponentDefinition, Disableable, Placeable
{
    /** Free slots around the heading and the content, read with `slots()->in()`. */
    public const string BEFORE_LABEL = 'before-label';
    public const string AFTER_LABEL = 'after-label';
    public const string ABOVE_CONTENT = 'above-content';
    public const string BELOW_CONTENT = 'below-content';

    // @mago-expect lint:excessive-parameter-list
    // @mago-expect analysis:unhandled-thrown-type
    public function __construct(
        private ComponentKey $key,
        public Label|\Closure|null $heading = null,
        public Label|\Closure|null $description = null,
        public bool|\Closure $collapsible = false,
        public bool|\Closure $collapsed = false,
        public ResponsiveValue $columns = new ResponsiveValue([Breakpoint::Default->value => 1]),
        public bool $aside = false,
        public bool $persistCollapsed = false,
        public SectionStyle $style = new SectionStyle(),
        private ChildSlots $slots = new ChildSlots(),
        private Visibility $visibility = new Visibility(),
        private Disablement $disablement = new Disablement(),
        private GridPlacement $placement = new GridPlacement(),
        public ?Icon $icon = null,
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
