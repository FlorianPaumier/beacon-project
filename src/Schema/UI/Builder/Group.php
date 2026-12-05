<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\GroupDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeDisabled;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasPlacement;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * An invisible wrapper that shares a state path or a condition. Its children are laid out in the
 * columns of the grid the group sits in, unless columns() sets its own.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class Group extends ComponentBuilder implements DefinesComponent
{
    use CanBeDisabled;
    use CanBeHidden;
    use HasChildComponents;
    use HasPlacement;

    private ?string $statePath = null;

    private bool $inheritsKey = true;
    private ?ResponsiveValue $columns = null;

    public static function make(): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder;
    }

    /** Namespaces the children: absolute ("/data") or relative to the container. */
    public function statePath(?string $path): static
    {
        $this->statePath = $path;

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

    /** The keys of the children start at this group's parent: this group's key is left out of them. */
    public function nonInheritableKey(): static
    {
        $this->inheritsKey = false;

        return $this;
    }

    public function inheritsKey(): bool
    {
        return $this->inheritsKey;
    }

    public function getColumns(): ?ResponsiveValue
    {
        return $this->columns;
    }

    public function getStatePath(): ?string
    {
        return $this->statePath;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'group';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new GroupDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            statePath: null === $this->statePath ? null : StatePath::parse($this->statePath),
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility(),
            disablement: $this->toDisablement(),
            placement: $this->getPlacement(),
            inheritsKey: $this->inheritsKey,
            columns: $this->columns,
        );
    }
}
