<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Schema\Domain\SectionDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\SectionStyle;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeDisabled;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasPlacement;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Icon;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * A card with a heading, slots and optional collapsing. The heading is text only:
 * it never feeds the key, so changing the wording or the locale cannot move it.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
// @mago-expect lint:too-many-properties
class Section extends ComponentBuilder implements DefinesComponent
{
    use CanBeDisabled;
    use CanBeHidden;
    use HasChildComponents;
    use HasPlacement;

    private Label|\Closure|null $heading = null;

    private Label|\Closure|null $description = null;

    private bool|\Closure $collapsible = false;

    private bool|\Closure $collapsed = false;

    private ResponsiveValue $columns;

    private ?Icon $icon = null;

    private bool $aside = false;

    private bool $persistCollapsed = false;

    private bool $compact = false;

    private bool $contained = false;

    private bool $divided = false;

    private bool $secondary = false;

    /** @throws \InvalidArgumentException */
    public static function make(Label|string|\Closure|null $heading = null): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->heading($heading)->columns(1);
    }

    /** A plain string is literal: translation is explicit, through Label::trans(). */
    public function heading(Label|string|\Closure|null $heading): static
    {
        $this->heading = \is_string($heading) ? Label::literal($heading) : $heading;

        return $this;
    }

    public function description(Label|string|\Closure|null $description): static
    {
        $this->description = \is_string($description) ? Label::literal($description) : $description;

        return $this;
    }

    /**
     * An icon before the heading: an icon name such as `heroicons:cog-6-tooth`, or an Icon.
     *
     * @throws \InvalidArgumentException on an invalid icon name
     */
    public function icon(Icon|string|null $icon): static
    {
        $this->icon = null === $icon ? null : Icon::from($icon);

        return $this;
    }

    public function collapsible(bool|\Closure $condition = true): static
    {
        $this->collapsible = $condition;

        return $this;
    }

    public function collapsed(bool|\Closure $condition = true): static
    {
        $this->collapsed = $condition;

        return $this;
    }

    /**
     * A number is the column count from `lg` up (one column below); an array sets each breakpoint.
     *
     * @param int|array<array-key, int> $columns
     *
     * @throws \InvalidArgumentException
     */
    public function columns(int|array $columns): static
    {
        $this->columns = ResponsiveValue::columns($columns, containers: true);

        return $this;
    }

    /** The heading sits beside the content. A section like this cannot be collapsed. */
    public function aside(bool $condition = true): static
    {
        $this->aside = $condition;

        return $this;
    }

    /** Remembers the open state in the browser. The section needs an explicit key() to do so. */
    public function persistCollapsed(bool $condition = true): static
    {
        $this->persistCollapsed = $condition;

        return $this;
    }

    public function compact(bool $condition = true): static
    {
        $this->compact = $condition;

        return $this;
    }

    public function contained(bool $condition = true): static
    {
        $this->contained = $condition;

        return $this;
    }

    public function divided(bool $condition = true): static
    {
        $this->divided = $condition;

        return $this;
    }

    public function secondary(bool $condition = true): static
    {
        $this->secondary = $condition;

        return $this;
    }

    /** @param list<DefinesComponent> $components */
    public function schema(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Default, $components);
    }

    /** @param list<DefinesComponent> $components */
    public function afterHeader(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Header, $components);
    }

    /** @param list<DefinesComponent> $components */
    public function footer(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Footer, $components);
    }

    /**
     * Components right before the heading, in its row. Action buttons fit here.
     *
     * @param list<DefinesComponent> $components
     *
     * @throws \InvalidArgumentException
     */
    public function beforeLabel(array $components): static
    {
        return $this->setNamedChildComponents(SectionDefinition::BEFORE_LABEL, $components);
    }

    /**
     * Components right after the heading, in its row.
     *
     * @param list<DefinesComponent> $components
     *
     * @throws \InvalidArgumentException
     */
    public function afterLabel(array $components): static
    {
        return $this->setNamedChildComponents(SectionDefinition::AFTER_LABEL, $components);
    }

    /**
     * Components at the top of the content, above the columns.
     *
     * @param list<DefinesComponent> $components
     *
     * @throws \InvalidArgumentException
     */
    public function aboveContent(array $components): static
    {
        return $this->setNamedChildComponents(SectionDefinition::ABOVE_CONTENT, $components);
    }

    /**
     * Components at the bottom of the content, below the columns and above the footer.
     *
     * @param list<DefinesComponent> $components
     *
     * @throws \InvalidArgumentException
     */
    public function belowContent(array $components): static
    {
        return $this->setNamedChildComponents(SectionDefinition::BELOW_CONTENT, $components);
    }

    public function getIcon(): ?Icon
    {
        return $this->icon;
    }

    public function getHeading(): Label|\Closure|null
    {
        return $this->heading;
    }

    public function getDescription(): Label|\Closure|null
    {
        return $this->description;
    }

    public function isCollapsible(): bool|\Closure
    {
        return $this->collapsible;
    }

    public function isCollapsed(): bool|\Closure
    {
        return $this->collapsed;
    }

    public function isAside(): bool
    {
        return $this->aside;
    }

    public function isPersistCollapsed(): bool
    {
        return $this->persistCollapsed;
    }

    public function getColumns(): ResponsiveValue
    {
        return $this->columns;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'section';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        if ($this->persistCollapsed && null === $this->getKey()) {
            throw new \InvalidArgumentException(
                'A section that remembers its state needs an explicit key(): the heading may change, the key must not.'
            );
        }

        return new SectionDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            heading: $this->heading,
            description: $this->description,
            collapsible: $this->collapsible,
            collapsed: $this->collapsed,
            columns: $this->columns,
            aside: $this->aside,
            persistCollapsed: $this->persistCollapsed,
            style: new SectionStyle($this->compact, $this->contained, $this->divided, $this->secondary),
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility(),
            disablement: $this->toDisablement(),
            placement: $this->getPlacement(),
            icon: $this->icon
        );
    }
}
