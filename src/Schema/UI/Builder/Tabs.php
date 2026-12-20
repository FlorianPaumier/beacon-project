<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\TabsDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeDisabled;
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
    use CanBeDisabled;
    use CanBeHidden;
    use HasChildComponents;

    private Label|\Closure|null $label = null;

    private int|string|null $activeTab = null;

    private bool $wizard = false;
    private bool $vertical = false;

    private bool $contained = true;

    private bool $persistTab = false;

    private ?string $queryParam = null;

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

    public function wizard(): static
    {
        $this->wizard = true;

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

    /**
     * Remembers the selected tab in the browser, per page and per tabs. Needs an explicit key() on the tabs:
     * the label may change, the key must not. A remembered tab that no longer exists is ignored.
     */
    public function persistTab(bool $condition = true): static
    {
        $this->persistTab = $condition;

        return $this;
    }

    /**
     * Keeps the selected tab key in a query parameter, so a link opens that tab. The name starts with a
     * letter, then letters, digits, "-" or "_" (32 at most). A key that names no tab is ignored.
     *
     * @throws \InvalidArgumentException on an invalid parameter name
     */
    public function persistTabInQueryString(string $param = 'tab'): static
    {
        // The same check as the definition, so the mistake shows where the builder is configured.
        new TabsDefinition(new ComponentKey('check'), queryParam: $param);
        $this->queryParam = $param;

        return $this;
    }

    public function isPersistTab(): bool
    {
        return $this->persistTab;
    }

    public function getQueryParam(): ?string
    {
        return $this->queryParam;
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
        if ($this->persistTab && null === $this->getKey()) {
            throw new \InvalidArgumentException(
                'Tabs that remember the selected tab need an explicit key(): the label may change, the key must not.'
            );
        }

        return new TabsDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            label: $this->label,
            activeKey: \is_string($this->activeTab) ? new ComponentKey($this->activeTab) : null,
            activePosition: \is_int($this->activeTab) ? $this->activeTab : null,
            vertical: $this->vertical,
            wizard: $this->wizard,
            contained: $this->contained,
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility(),
            disablement: $this->toDisablement(),
            persistTab: $this->persistTab,
            queryParam: $this->queryParam
        );
    }
}
