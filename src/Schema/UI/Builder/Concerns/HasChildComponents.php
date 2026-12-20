<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\DefinesComponent;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/** @api */
trait HasChildComponents
{
    /** @var array<array-key, list<DefinesComponent>> numeric slot names become int keys */
    private array $childComponents = [];

    /**
     * @param list<DefinesComponent> $components
     *
     * @return list<ComponentDefinition>
     *
     * @throws \InvalidArgumentException
     */
    protected static function compileComponents(array $components, int $firstPosition = 0): array
    {
        $definitions = [];

        foreach ($components as $offset => $component) {
            $key = $component->getKey() ?? new ComponentKey(\sprintf(
                '%s-%d',
                $component->getKeyPrefix(),
                $firstPosition + $offset
            ));
            $definitions[] = $component->toDefinition($key);
        }

        return $definitions;
    }

    /** @param list<DefinesComponent> $components */
    protected function setChildComponents(ChildSlot $slot, array $components): static
    {
        $this->childComponents[$slot->value] = $components;

        return $this;
    }

    /**
     * A free slot name must follow the rule of component keys and must not take a fixed name.
     *
     * @param list<DefinesComponent> $components
     *
     * @throws \InvalidArgumentException on an invalid slot name
     */
    protected function setNamedChildComponents(string $slot, array $components): static
    {
        ChildSlots::assertName($slot);
        $this->childComponents[$slot] = $components;

        return $this;
    }

    /** @return list<DefinesComponent> */
    protected function getChildComponentsIn(ChildSlot|string $slot): array
    {
        $name = $slot instanceof ChildSlot ? $slot->value : $slot;

        return \array_key_exists($name, $this->childComponents) ? $this->childComponents[$name] : [];
    }

    /**
     * Positions run across the slots, so derived keys never repeat inside one parent.
     *
     * @throws \InvalidArgumentException
     */
    protected function compileChildSlots(): ChildSlots
    {
        $default = $this->getChildComponentsIn(ChildSlot::Default);
        $header = $this->getChildComponentsIn(ChildSlot::Header);
        $footer = $this->getChildComponentsIn(ChildSlot::Footer);

        $slots = new ChildSlots(
            default: self::compileComponents($default),
            header: self::compileComponents($header, \count($default)),
            footer: self::compileComponents($footer, \count($default) + \count($header))
        );
        $position = \count($default) + \count($header) + \count($footer);

        foreach ($this->childComponents as $name => $components) {
            if (null !== ChildSlot::tryFrom((string) $name)) {
                continue;
            }

            $slots = $slots->with((string) $name, self::compileComponents($components, $position));
            $position += \count($components);
        }

        return $slots;
    }
}
