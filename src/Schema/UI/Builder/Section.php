<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\SectionDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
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
class Section extends ComponentBuilder implements DefinesComponent
{
    use CanBeHidden;
    use HasChildComponents;

    private Label|\Closure|null $heading = null;

    private Label|\Closure|null $description = null;

    private bool|\Closure $collapsible = false;

    private bool|\Closure $collapsed = false;

    private int $columns = 1;

    public static function make(Label|string|\Closure|null $heading = null): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->heading($heading);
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

    /** @throws \InvalidArgumentException */
    public function columns(int $columns): static
    {
        if ($columns < 1) {
            throw new \InvalidArgumentException('A section needs at least one column.');
        }

        $this->columns = $columns;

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

    public function getColumns(): int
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
        return new SectionDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            heading: $this->heading,
            description: $this->description,
            collapsible: $this->collapsible,
            collapsed: $this->collapsed,
            columns: $this->columns,
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility(),
        );
    }
}
