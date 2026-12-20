<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Infolist\UI\Builder;

use Devgeek\BeaconAdmin\Infolist\Domain\EntryDefinition;
use Devgeek\BeaconAdmin\Infolist\Domain\EntryKind;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Component;
use Devgeek\BeaconAdmin\Schema\UI\Builder\DefinesComponent;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

/**
 * @phpstan-consistent-constructor
 *
 * @api
 */
abstract class Entry extends Component
{
    protected const EntryKind KIND = EntryKind::Text;

    private StatePath $readPath;
    private ?Label $label = null;
    private mixed $state = null;
    private mixed $default = null;
    private string $placeholder = '—';
    private ?\Closure $format = null;
    /** @var array{copy?:bool,url?:string|\Closure,template?:string} */
    protected array $options = [];
    protected bool $isBadge = false;
    /** @var list<DefinesComponent> */
    protected array $entries = [];

    /** @throws \InvalidArgumentException */
    public static function make(string $path): static
    {
        $builder = new static();
        $builder->setUp();
        $builder->readPath = StatePath::parse($path);
        $builder->key(implode('-', $builder->readPath->segments()));

        return $builder;
    }

    public function label(Label|string $label): static
    {
        $this->label = \is_string($label) ? Label::literal($label) : $label;

        return $this;
    }

    public function state(mixed $value): static
    {
        $this->state = $value;

        return $this;
    }

    public function default(mixed $value): static
    {
        $this->default = $value;

        return $this;
    }

    public function view(string $template): static
    {
        $this->options['template'] = $template;

        return $this;
    }

    public function placeholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    /** @param \Closure(mixed): mixed $formatter */
    public function formatStateUsing(\Closure $formatter): static
    {
        $this->format = $formatter;

        return $this;
    }

    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): EntryDefinition
    {
        $key = $this->resolveKey($fallbackKey);

        return new EntryDefinition(
            $key,
            static::KIND,
            $this->readPath,
            $this->label ?? Label::literal(ucfirst(str_replace(['-', '_'], replace: ' ', subject: $key->value))),
            $this->toVisibility(),
            $this->state,
            $this->default,
            $this->placeholder,
            $this->format,
            $this->isBadge,
            array_map(
                /** @throws \InvalidArgumentException */
                static fn (
                    DefinesComponent $entry
                ): ComponentDefinition => $entry->toDefinition(),
                $this->entries
            ),
            $this->options
        );
    }
}
