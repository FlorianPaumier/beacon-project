<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\TabsDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * Parallel panels over one state tree. Every panel is rendered; the browser switches between them.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class Tabs extends ComponentBuilder implements DefinesComponent
{
    use CanBeHidden;
    use HasChildComponents;

    private Label|\Closure|null $label = null;

    private int|string|null $activeTab = null;

    private bool $vertical = false;

    private bool $contained = true;

    /** @param Label|string|\Closure|null $label names the tab list for screen readers */
    public static function make(Label|string|\Closure|null $label = null): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->label($label);
    }

    public function label(Label|string|\Closure|null $label): static
    {
        $this->label = \is_string($label) ? Label::literal($label) : $label;

        return $this;
    }

    /** @param list<Tab> $tabs */
    public function tabs(array $tabs): static
    {
        return $this->setChildComponents(ChildSlot::Default, $tabs);
    }

    /**
     * The tab shown first: its key, or its 1-based position among the visible tabs.
     * An unknown key or position falls back to the first visible tab.
     */
    public function activeTab(int|string $tab): static
    {
        $this->activeTab = $tab;

        return $this;
    }

    public function vertical(bool $condition = true): static
    {
        $this->vertical = $condition;

        return $this;
    }

    public function contained(bool $condition = true): static
    {
        $this->contained = $condition;

        return $this;
    }

    public function getLabel(): Label|\Closure|null
    {
        return $this->label;
    }

    public function getActiveTab(): int|string|null
    {
        return $this->activeTab;
    }

    public function isVertical(): bool
    {
        return $this->vertical;
    }

    public function isContained(): bool
    {
        return $this->contained;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'tabs';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new TabsDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            label: $this->label,
            activeKey: \is_string($this->activeTab) ? new ComponentKey($this->activeTab) : null,
            activePosition: \is_int($this->activeTab) ? $this->activeTab : null,
            vertical: $this->vertical,
            contained: $this->contained,
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility(),
        );
    }
}
