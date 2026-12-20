<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ListDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * A bulleted list of text items, followed by the items given as components.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class UnorderedList extends ComponentBuilder implements DefinesComponent
{
    use CanBeHidden;
    use HasChildComponents;

    /** @var list<Label|\Closure> */
    private array $items = [];

    /** @param list<Label|string|\Closure> $items */
    public static function make(array $items = []): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->items($items);
    }

    /** @param list<Label|string|\Closure> $items */
    public function items(array $items): static
    {
        $this->items = array_map(static fn (Label|string|\Closure $item): Label|\Closure => \is_string($item)
            ? Label::literal($item)
            : $item, $items);

        return $this;
    }

    /**
     * One item per component, after the text items.
     *
     * @param list<DefinesComponent> $components
     */
    public function schema(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Default, $components);
    }

    /** @return list<Label|\Closure> */
    public function getItems(): array
    {
        return $this->items;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'list';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new ListDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            items: $this->items,
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility()
        );
    }
}
