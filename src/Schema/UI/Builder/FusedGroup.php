<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\FusedGroupDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeDisabled;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasPlacement;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * Joined controls that share one label and one help text. The children need accessible
 * names of their own, since their labels are not shown.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class FusedGroup extends ComponentBuilder implements DefinesComponent
{
    use CanBeDisabled;
    use CanBeHidden;
    use HasChildComponents;
    use HasPlacement;

    private Label|\Closure|null $label = null;

    private Label|\Closure|null $helperText = null;

    private ?ResponsiveValue $columns = null;

    /** @param list<DefinesComponent> $components */
    public static function make(array $components = []): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->schema($components);
    }

    /** A plain string is literal: translation is explicit, through Label::trans(). */
    public function label(Label|string|\Closure|null $label): static
    {
        $this->label = \is_string($label) ? Label::literal($label) : $label;

        return $this;
    }

    public function helperText(Label|string|\Closure|null $text): static
    {
        $this->helperText = \is_string($text) ? Label::literal($text) : $text;

        return $this;
    }

    /**
     * One column per child unless set.
     *
     * @param int|array<array-key, int> $columns
     *
     * @throws \InvalidArgumentException
     */
    public function columns(int|array $columns): static
    {
        $this->columns = ResponsiveValue::of($columns, containers: true);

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

    public function getHelperText(): Label|\Closure|null
    {
        return $this->helperText;
    }

    public function getColumns(): ?ResponsiveValue
    {
        return $this->columns;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'fused';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new FusedGroupDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            label: $this->label,
            helperText: $this->helperText,
            columns: $this->columns,
            slots: $this->compileChildSlots(),
            visibility: $this->toVisibility(),
            disablement: $this->toDisablement(),
            placement: $this->getPlacement(),
        );
    }
}
