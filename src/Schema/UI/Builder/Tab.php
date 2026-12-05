<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Schema\Domain\TabDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeDisabled;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Icon as IconValue;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * One panel of Tabs. Give it a key(): the label never feeds the key, and a stable key keeps the panel findable.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class Tab extends ComponentBuilder implements DefinesComponent
{
    use CanBeDisabled;
    use CanBeHidden;
    use HasChildComponents;

    private Label|\Closure|null $label = null;

    private ?string $icon = null;

    private string|\Closure|null $badge = null;

    private ?ResponsiveValue $columns = null;

    public static function make(Label|string|\Closure|null $label = null): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->label($label);
    }

    public function label(Label|string|\Closure|null $label): static
    {
        $this->label = \is_string($label) ? Label::literal($label) : $label;

        return $this;
    }

    /**
     * An icon name such as `heroicons:check`, drawn by the Shared `Icon` component.
     *
     * @throws \InvalidArgumentException on an invalid icon name
     */
    public function icon(?string $icon): static
    {
        $this->icon = null === $icon ? null : IconValue::named($icon)->name;

        return $this;
    }

    /** A short text next to the label, such as a count. A closure must return a string or null. */
    public function badge(int|string|\Closure|null $badge): static
    {
        $this->badge = \is_int($badge) ? (string) $badge : $badge;

        return $this;
    }

    /**
     * @param int|array<array-key, int>|null $columns null inherits the columns of the parent grid
     *
     * @throws \InvalidArgumentException
     */
    public function columns(int|array|null $columns): static
    {
        $this->columns = null === $columns ? null : ResponsiveValue::columns($columns);

        return $this;
    }

    /** @param list<DefinesComponent> $components */
    public function schema(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Default, $components);
    }

    public function getLabel(): Label|\Closure|null
    {
        return $this->label;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getBadge(): string|\Closure|null
    {
        return $this->badge;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'tab';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new TabDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            label: $this->label,
            icon: $this->icon,
            badge: $this->badge,
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility(),
            disablement: $this->toDisablement(),
            columns: $this->columns,
        );
    }
}
