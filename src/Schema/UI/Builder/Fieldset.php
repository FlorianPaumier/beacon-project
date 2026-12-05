<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\FieldsetDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeDisabled;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasPlacement;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * A `fieldset` with a legend: two columns from `lg` up unless columns() says otherwise.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class Fieldset extends ComponentBuilder implements DefinesComponent
{
    use CanBeDisabled;
    use CanBeHidden;
    use HasChildComponents;
    use HasPlacement;

    private Label|\Closure|null $label = null;

    private ?ResponsiveValue $columns = null;

    private bool $bordered = true;

    private bool|\Closure $required = false;

    public static function make(Label|string|\Closure|null $label = null): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->label($label);
    }

    /** A plain string is literal: translation is explicit, through Label::trans(). */
    public function label(Label|string|\Closure|null $label): static
    {
        $this->label = \is_string($label) ? Label::literal($label) : $label;

        return $this;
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

    public function bordered(bool $condition = true): static
    {
        $this->bordered = $condition;

        return $this;
    }

    /** Adds the required mark to the legend. */
    public function required(bool|\Closure $condition = true): static
    {
        $this->required = $condition;

        return $this;
    }

    /** @param list<DefinesComponent> $components */
    public function schema(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Default, $components);
    }

    public function getLabel(): Label|\Closure|null
    {
        return $this->label;
    }

    public function getColumns(): ?ResponsiveValue
    {
        return $this->columns;
    }

    public function isBordered(): bool
    {
        return $this->bordered;
    }

    public function isRequired(): bool|\Closure
    {
        return $this->required;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'fieldset';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new FieldsetDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            label: $this->label,
            columns: $this->columns,
            bordered: $this->bordered,
            required: $this->required,
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility(),
            disablement: $this->toDisablement(),
            placement: $this->getPlacement(),
        );
    }
}
