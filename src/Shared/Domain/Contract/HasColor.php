<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain\Contract;

use Devgeek\BeaconAdmin\Shared\Domain\Color;

/**
 * An enum that gives a color to its cases. A name that is not a Color falls back to gray.
 *
 * @api
 */
interface HasColor
{
    public function getColor(): Color|string|null;
}
