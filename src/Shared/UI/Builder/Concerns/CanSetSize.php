<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Shared\Domain\Size;

/** @api */
trait CanSetSize
{
    private Size|\Closure|null $size = null;

    /** @throws \ValueError on an unknown size name */
    public function size(Size|string|\Closure|null $size): static
    {
        $this->size = \is_string($size) ? Size::from($size) : $size;

        return $this;
    }

    public function getSize(): Size|\Closure|null
    {
        return $this->size;
    }
}
