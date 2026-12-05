<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\GridDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeDisabled;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasPlacement;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * A grid of components. A number is the column count from `lg` up (one column below);
 * an array sets each breakpoint: `['default' => 1, 'md' => 2, 'xl' => 4]`. To follow the width of the grid
 * itself instead of the viewport, use container breakpoints: `['default' => 1, '@md' => 2, '@xl' => 4]`.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class Grid extends ComponentBuilder implements DefinesComponent
{
    use CanBeDisabled;
    use CanBeHidden;
    use HasChildComponents;
    use HasPlacement;

    private ResponsiveValue $columns;

    /**
     * @param int|array<array-key, int> $columns
     *
     * @throws \InvalidArgumentException
     */
    public static function make(int|array $columns = 1): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->columns($columns);
    }

    /**
     * @param int|array<array-key, int> $columns
     *
     * @throws \InvalidArgumentException
     */
    public function columns(int|array $columns): static
    {
        $this->columns = ResponsiveValue::columns($columns, containers: true);

        return $this;
    }

    /** @param list<DefinesComponent> $components */
    public function schema(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Default, $components);
    }

    public function getColumns(): ResponsiveValue
    {
        return $this->columns;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'grid';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new GridDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            columns: $this->columns,
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility(),
            disablement: $this->toDisablement(),
            placement: $this->getPlacement(),
        );
    }
}
