<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\IconDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * An icon by name, decorative unless it has a label. Image paths are not icons: use Image.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class Icon extends ComponentBuilder implements DefinesComponent
{
    use CanBeHidden;

    private string $name = '';

    private Label|\Closure|null $label = null;

    public static function make(string $name): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->name($name);
    }

    public function name(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /** Gives the icon a meaning for screen readers. */
    public function label(Label|string|\Closure|null $label): static
    {
        $this->label = \is_string($label) ? Label::literal($label) : $label;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): Label|\Closure|null
    {
        return $this->label;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'icon';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new IconDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            name: $this->name,
            label: $this->label,
            visibility: $this->toVisibility(),
        );
    }
}
