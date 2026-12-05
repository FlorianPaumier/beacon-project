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
    /** @var array<string, list<DefinesComponent>> */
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
            $key = $component->getKey() ?? new ComponentKey(\sprintf('%s-%d', $component->getKeyPrefix(), $firstPosition + $offset));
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

    /** @return list<DefinesComponent> */
    protected function getChildComponentsIn(ChildSlot $slot): array
    {
        return \array_key_exists($slot->value, $this->childComponents) ? $this->childComponents[$slot->value] : [];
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

        return new ChildSlots(
            default: self::compileComponents($default),
            header: self::compileComponents($header, \count($default)),
            footer: self::compileComponents($footer, \count($default) + \count($header)),
        );
    }
}
