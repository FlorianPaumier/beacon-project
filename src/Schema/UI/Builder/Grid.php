<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\GridDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * A plain grid of components.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class Grid extends ComponentBuilder implements DefinesComponent
{
    use CanBeHidden;
    use HasChildComponents;

    private int $columns = 1;

    /** @throws \InvalidArgumentException */
    public static function make(int $columns = 1): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->columns($columns);
    }

    /** @throws \InvalidArgumentException */
    public function columns(int $columns): static
    {
        if ($columns < 1) {
            throw new \InvalidArgumentException('A grid needs at least one column.');
        }

        $this->columns = $columns;

        return $this;
    }

    /** @param list<DefinesComponent> $components */
    public function schema(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Default, $components);
    }

    public function getColumns(): int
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
        );
    }
}
