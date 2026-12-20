<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\UI\Builder;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\Humanizer;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\FormatsValues;
use Devgeek\BeaconAdmin\Table\Domain\Column;

/**
 * @api
 *
 * @phpstan-consistent-constructor
 */
// @mago-expect lint:too-many-methods
class ColumnBuilder
{
    use FormatsValues;

    private string $kind = 'text';
    private bool $searchable = false;
    private bool $sortable = false;
    private ?string $label = null;
    private bool|\Closure $visible = true;
    /** @var array<string, string|int|bool|Color|\Closure> */
    private array $options = [];

    protected function __construct(
        private readonly string $key
    ) {
    }

    public static function make(string $key): static
    {
        return new static($key);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function searchable(bool $enabled = true): static
    {
        $this->searchable = $enabled;

        return $this;
    }

    public function sortable(bool $enabled = true): static
    {
        $this->sortable = $enabled;

        return $this;
    }

    /** @param bool|\Closure():bool $visible */
    public function visible(bool|\Closure $visible): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function align(string $alignment): static
    {
        $this->options['alignment'] = $alignment;

        return $this;
    }

    public function width(int $pixels): static
    {
        $this->options['width'] = $pixels;

        return $this;
    }

    #[\Override]
    public function format(\Closure $format): static
    {
        $this->options['format'] = $format;

        return $this;
    }

    public function description(string|\Closure $description): static
    {
        $this->options['description'] = $description;

        return $this;
    }

    public function tooltip(string|\Closure $tooltip): static
    {
        $this->options['tooltip'] = $tooltip;

        return $this;
    }

    public function color(Color|\Closure $color): static
    {
        $this->options['color'] = $color;

        return $this;
    }

    /** @throws \InvalidArgumentException */
    public function limit(int $length): static
    {
        if ($length < 1) {
            throw new \InvalidArgumentException('The text limit must be positive.');
        }
        $this->options['limit'] = $length;

        return $this;
    }

    public function copyable(): static
    {
        $this->options['copyable'] = true;

        return $this;
    }

    public function badge(): static
    {
        $this->kind = 'badge';

        return $this;
    }

    public function image(bool $avatar = false, string $fallback = ''): static
    {
        $this->kind = 'image';
        $this->options['avatar'] = $avatar;
        $this->options['fallback'] = $fallback;

        return $this;
    }

    public function icon(?\Closure $icon = null): static
    {
        $this->kind = 'icon';
        $this->options['icon'] =
            $icon ?? static fn (mixed $value): string => in_array($value, [true, 1, '1'], strict: true) ? '✓' : '✕';

        return $this;
    }

    public function progress(): static
    {
        $this->kind = 'progress';

        return $this;
    }

    public function view(string $template): static
    {
        $this->kind = 'view';
        $this->options['template'] = $template;

        return $this;
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function toDefinition(): ?Column
    {
        $visible = $this->visible;
        if (true !== ($visible instanceof \Closure ? $visible() : $visible)) {
            return null;
        }

        $label = $this->label ?? Humanizer::humanize($this->key);

        return new Column($this->key, $label, $this->searchable, $this->sortable, $this->kind, $this->options);
    }
}
