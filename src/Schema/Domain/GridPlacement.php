<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\Alignment;
use Devgeek\BeaconAdmin\Shared\Domain\VerticalAlignment;
use Devgeek\BeaconAdmin\Shared\Domain\Width;

/**
 * Where a component sits in its parent: grid span, start column and order by breakpoint,
 * whether it grows inside a flex row, and its alignment and maximum width.
 *
 * @api
 */
final readonly class GridPlacement
{
    public ResponsiveValue $order;

    /** @throws \InvalidArgumentException */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public ResponsiveValue $span = new ResponsiveValue(),
        public bool $full = false,
        public ResponsiveValue $start = new ResponsiveValue(),
        ?ResponsiveValue $order = null,
        public bool $grow = true,
        public Alignment|\Closure|null $alignment = null,
        public Width|\Closure|null $width = null,
        public VerticalAlignment|\Closure|null $verticalAlignment = null
    ) {
        $this->order = $order ?? new ResponsiveValue(minimum: 0);
    }

    /** Whether a grid needs to wrap the component in a cell. */
    public function isPlaced(): bool
    {
        return
            $this->full
            || !$this->span->isEmpty()
            || !$this->start->isEmpty()
            || !$this->order->isEmpty()
            || null !== $this->alignment
            || null !== $this->width
            || null !== $this->verticalAlignment
        ;
    }
}
