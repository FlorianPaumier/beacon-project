<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\GroupDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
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
    use CanBeHidden;
    use HasChildComponents;
    use HasPlacement;

    private ?string $statePath = null;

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
            placement: $this->getPlacement(),
            columns: $this->columns,
        );
    }
}
