<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Schema\Domain\GridPlacement;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetAlignment;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns\CanSetWidth;

/**
 * Where the component sits in its parent grid or flex row.
 *
 * @api
 */
trait HasPlacement
{
    use CanSetAlignment;
    use CanSetWidth;

    private ResponsiveValue $span;

    private bool $spanFull = false;

    private ResponsiveValue $start;

    private ResponsiveValue $order;

    private bool $grow = true;

    /**
     * A number spans that many columns at every width; an array sets each breakpoint.
     *
     * @param int|array<array-key, int> $span
     *
     * @throws \InvalidArgumentException
     */
    public function columnSpan(int|array $span): static
    {
        $this->span = ResponsiveValue::of($span);
        $this->spanFull = false;

        return $this;
    }

    public function columnSpanFull(): static
    {
        $this->spanFull = true;

        return $this;
    }

    /**
     * @param int|array<array-key, int> $start the first column, counted from 1
     *
     * @throws \InvalidArgumentException
     */
    public function columnStart(int|array $start): static
    {
        $this->start = ResponsiveValue::of($start);

        return $this;
    }

    /**
     * @param int|array<array-key, int> $order
     *
     * @throws \InvalidArgumentException
     */
    public function columnOrder(int|array $order): static
    {
        $this->order = ResponsiveValue::of($order, minimum: 0);

        return $this;
    }

    /** Whether the component takes the free room of a flex row. */
    public function grow(bool $condition = true): static
    {
        $this->grow = $condition;

        return $this;
    }

    /** @throws \InvalidArgumentException */
    public function getPlacement(): GridPlacement
    {
        return new GridPlacement(
            span: $this->span ?? new ResponsiveValue(),
            full: $this->spanFull,
            start: $this->start ?? new ResponsiveValue(),
            order: $this->order ?? new ResponsiveValue(minimum: 0),
            grow: $this->grow,
            alignment: $this->alignment,
            width: $this->width,
            verticalAlignment: $this->verticalAlignment,
        );
    }
}
