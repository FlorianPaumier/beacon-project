<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Devgeek\BeaconAdmin\Shared\Domain\Color;

/**
 * Accepts a color as a string from Twig. An unknown name throws.
 *
 * @api
 */
trait HasColor
{
    public Color $color = Color::Primary;

    /** @throws \ValueError */
    public function setColor(Color|string $color): void
    {
        $this->color = $color instanceof Color ? $color : Color::from($color);
    }
}
