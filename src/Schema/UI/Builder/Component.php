<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeDisabled;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * Base of a host application's own schema component. A subclass declares make(), its fluent
 * setters and toDefinition(), which returns its own `final readonly` ComponentDefinition.
 * A renderer then turns that definition into HTML: extend TemplateRenderer.
 *
 * @api
 */
abstract class Component extends ComponentBuilder implements DefinesComponent
{
    use CanBeDisabled;
    use CanBeHidden;
    use HasChildComponents;

    /**
     * Fills a slot with child components. They take part in keys, visibility and lookup like any other child.
     * The slot is one of the fixed three, or a name of your own (letters, digits, "-" and "_"): the template
     * prints it with beacon_slot(component, 'name').
     *
     * @param list<DefinesComponent> $components
     *
     * @throws \InvalidArgumentException on an invalid slot name
     */
    public function childComponents(array $components, ChildSlot|string $slot = ChildSlot::Default): static
    {
        return $slot instanceof ChildSlot
            ? $this->setChildComponents($slot, $components)
            : $this->setNamedChildComponents($slot, $components);
    }

    /** The prefix of the fallback key, such as "chart-0". Override it to name the component. */
    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'component';
    }

    /**
     * The key to give the definition: the one set with key(), else the fallback, else the prefix.
     *
     * @throws \InvalidArgumentException
     */
    protected function resolveKey(?ComponentKey $fallbackKey): ComponentKey
    {
        return $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix());
    }
}
