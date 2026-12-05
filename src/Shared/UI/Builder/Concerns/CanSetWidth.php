<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Shared\Domain\Width;

/** @api */
trait CanSetWidth
{
    private Width|\Closure|null $width = null;

    /** @throws \ValueError on an unknown width name */
    public function width(Width|string|\Closure|null $width): static
    {
        $this->width = \is_string($width) ? Width::from($width) : $width;

        return $this;
    }

    public function getWidth(): Width|\Closure|null
    {
        return $this->width;
    }
}
