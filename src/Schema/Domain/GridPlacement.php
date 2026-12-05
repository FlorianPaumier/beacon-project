<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * Where a component sits in its parent: grid span, start column and order by breakpoint,
 * and whether it grows inside a flex row.
 *
 * @api
 */
final readonly class GridPlacement
{
    public ResponsiveValue $order;

    /** @throws \InvalidArgumentException */
    public function __construct(
        public ResponsiveValue $span = new ResponsiveValue(),
        public bool $full = false,
        public ResponsiveValue $start = new ResponsiveValue(),
        ?ResponsiveValue $order = null,
        public bool $grow = true,
    ) {
        $this->order = $order ?? new ResponsiveValue(minimum: 0);
    }

    /** Whether a grid needs to wrap the component in a cell. */
    public function isPlaced(): bool
    {
        return $this->full || !$this->span->isEmpty() || !$this->start->isEmpty() || !$this->order->isEmpty();
    }
}
