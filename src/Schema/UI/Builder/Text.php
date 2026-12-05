<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\TextDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\TextSize;
use Devgeek\BeaconAdmin\Schema\Domain\TextWeight;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanBeCopied;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetTooltip;

/**
 * Plain text, always escaped. Rich markup goes through Html and its sanitizer.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class Text extends ComponentBuilder implements DefinesComponent
{
    use CanBeCopied;
    use CanBeHidden;
    use CanSetTooltip;

    private Label|\Closure|null $content = null;

    private Color|\Closure|null $color = null;

    private TextWeight|\Closure|null $weight = null;

    private TextSize|\Closure|null $size = null;

    private bool $badge = false;

    public static function make(Label|string|\Closure|null $content = null): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->content($content);
    }

    public function content(Label|string|\Closure|null $content): static
    {
        $this->content = \is_string($content) ? Label::literal($content) : $content;

        return $this;
    }

    /** @throws \ValueError */
    public function color(Color|string|\Closure|null $color): static
    {
        $this->color = \is_string($color) ? Color::from($color) : $color;

        return $this;
    }

    public function weight(TextWeight|\Closure|null $weight): static
    {
        $this->weight = $weight;

        return $this;
    }

    public function size(TextSize|\Closure|null $size): static
    {
        $this->size = $size;

        return $this;
    }

    /** Shows the text as a badge, in its color. */
    public function badge(bool $condition = true): static
    {
        $this->badge = $condition;

        return $this;
    }

    public function getContent(): Label|\Closure|null
    {
        return $this->content;
    }

    public function getColor(): Color|\Closure|null
    {
        return $this->color;
    }

    public function getWeight(): TextWeight|\Closure|null
    {
        return $this->weight;
    }

    public function getSize(): TextSize|\Closure|null
    {
        return $this->size;
    }

    public function isBadge(): bool
    {
        return $this->badge;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'text';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new TextDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            content: $this->content,
            color: $this->color,
            weight: $this->weight,
            size: $this->size,
            badge: $this->badge,
            copyable: $this->copyable,
            tooltip: $this->tooltip,
            copyableState: $this->copyableState,
            copyMessage: $this->copyMessage,
            copyMessageDuration: $this->copyMessageDuration,
            visibility: $this->toVisibility(),
        );
    }
}
