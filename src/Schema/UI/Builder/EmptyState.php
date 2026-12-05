<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\EmptyStateDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Icon as IconValue;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * "Nothing here yet", with a required heading.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class EmptyState extends ComponentBuilder implements DefinesComponent
{
    use CanBeHidden;
    use HasChildComponents;

    private Label|\Closure $heading;

    private Label|\Closure|null $description = null;

    private ?string $icon = null;

    private bool $compact = false;

    private bool $contained = true;

    public static function make(Label|string|\Closure $heading): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->heading($heading);
    }

    public function heading(Label|string|\Closure $heading): static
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
     * An icon name such as `heroicons:check`, drawn by the Shared `Icon` component.
     *
     * @throws \InvalidArgumentException on an invalid icon name
     */
    public function icon(?string $icon): static
    {
        $this->icon = null === $icon ? null : IconValue::named($icon)->name;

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

    /** @param list<DefinesComponent> $components */
    public function footer(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Footer, $components);
    }

    public function getHeading(): Label|\Closure
    {
        return $this->heading;
    }

    public function getDescription(): Label|\Closure|null
    {
        return $this->description;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function isCompact(): bool
    {
        return $this->compact;
    }

    public function isContained(): bool
    {
        return $this->contained;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'empty-state';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new EmptyStateDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            heading: $this->heading,
            description: $this->description,
            icon: $this->icon,
            compact: $this->compact,
            contained: $this->contained,
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility(),
        );
    }
}
