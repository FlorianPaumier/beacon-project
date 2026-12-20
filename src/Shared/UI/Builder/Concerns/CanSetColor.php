<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Shared\Domain\Color;

/** @api */
trait CanSetColor
{
    private Color|\Closure|null $color = null;

    /** @throws \ValueError on an unknown color name */
    public function color(Color|string|\Closure|null $color): static
    {
        $this->color = \is_string($color) ? Color::from($color) : $color;

        return $this;
    }

    public function getColor(): Color|\Closure|null
    {
        return $this->color;
    }
}
