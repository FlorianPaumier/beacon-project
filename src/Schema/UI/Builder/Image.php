<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ImageDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * An image. The URL and the alternative text are both required; the URL is checked when rendered.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class Image extends ComponentBuilder implements DefinesComponent
{
    use CanBeHidden;

    private string|\Closure $url = '';

    private Label|\Closure $alt;

    private ?string $size = null;

    public static function make(string|\Closure $url, Label|string|\Closure $alt): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->url($url)->alt($alt);
    }

    public function url(string|\Closure $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function alt(Label|string|\Closure $alt): static
    {
        $this->alt = \is_string($alt) ? Label::literal($alt) : $alt;

        return $this;
    }

    /** A number followed by px, rem, em or %, such as "4rem". The check runs in toDefinition(). */
    public function size(?string $size): static
    {
        $this->size = $size;

        return $this;
    }

    public function getUrl(): string|\Closure
    {
        return $this->url;
    }

    public function getAlt(): Label|\Closure
    {
        return $this->alt;
    }

    public function getSize(): ?string
    {
        return $this->size;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'image';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new ImageDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            url: $this->url,
            alt: $this->alt,
            size: $this->size,
            visibility: $this->toVisibility(),
        );
    }
}
