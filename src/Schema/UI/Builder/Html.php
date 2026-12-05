<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\HtmlDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasPlacement;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * Developer HTML. It is always sanitized when rendered (scripts, event handlers, styles and unsafe
 * links are dropped): there is no way to switch that off. Plain text belongs in Text, which escapes it.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class Html extends ComponentBuilder implements DefinesComponent
{
    use CanBeHidden;
    use HasPlacement;

    private string|\Closure $content = '';

    public static function make(string|\Closure $content = ''): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder->content($content);
    }

    /** @param string|\Closure $content HTML, or a closure returning it */
    public function content(string|\Closure $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getContent(): string|\Closure
    {
        return $this->content;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'html';
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        return new HtmlDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            content: $this->content,
            visibility: $this->toVisibility(),
            placement: $this->getPlacement(),
        );
    }
}
