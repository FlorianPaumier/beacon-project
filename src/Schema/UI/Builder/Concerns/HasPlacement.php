<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Schema\Domain\GridPlacement;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Shared\Domain\Alignment;
use Devgeek\BeaconAdmin\Shared\Domain\Width;

/**
 * Where the component sits in its parent grid or flex row.
 *
 * @api
 */
trait HasPlacement
{
    private ResponsiveValue $span;

    private bool $spanFull = false;

    private ResponsiveValue $start;

    private ResponsiveValue $order;

    private bool $grow = true;

    private ?Alignment $alignment = null;

    private ?Width $width = null;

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

    /** Aligns the component inside its cell or flex item. */
    public function alignment(?Alignment $alignment): static
    {
        $this->alignment = $alignment;

        return $this;
    }

    public function alignStart(): static
    {
        return $this->alignment(Alignment::Start);
    }

    public function alignCenter(): static
    {
        return $this->alignment(Alignment::Center);
    }

    public function alignEnd(): static
    {
        return $this->alignment(Alignment::End);
    }

    /** Limits the width of the component inside its cell or flex item. */
    public function width(?Width $width): static
    {
        $this->width = $width;

        return $this;
    }

    public function getAlignment(): ?Alignment
    {
        return $this->alignment;
    }

    public function getWidth(): ?Width
    {
        return $this->width;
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
        );
    }
}
