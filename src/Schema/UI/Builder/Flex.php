<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\Breakpoint;
use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\FlexDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeDisabled;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasPlacement;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * A row from a breakpoint up and a column below it. Children grow unless grow(false).
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class Flex extends ComponentBuilder implements DefinesComponent
{
    use CanBeDisabled;
    use CanBeHidden;
    use HasChildComponents;
    use HasPlacement;

    private Breakpoint $from = Breakpoint::Default;

    /** @param list<DefinesComponent> $components */
    public static function make(array $components = []): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->schema($components);
    }

    /** The viewport width from which the children sit in a row. */
    public function from(Breakpoint $breakpoint): static
    {
        $this->from = $breakpoint;

        return $this;
    }

    /** @param list<DefinesComponent> $components */
    public function schema(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Default, $components);
    }

    public function getFrom(): Breakpoint
    {
        return $this->from;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'flex';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new FlexDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            from: $this->from,
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility(),
            disablement: $this->toDisablement(),
            placement: $this->getPlacement(),
        );
    }
}
