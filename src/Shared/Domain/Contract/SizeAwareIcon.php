<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain\Contract;

use Devgeek\BeaconAdmin\Shared\Domain\Icon;
use Devgeek\BeaconAdmin\Shared\Domain\IconSize;

/**
 * An enum that picks another icon per size, for instance a solid variant at small sizes.
 *
 * @api
 */
interface SizeAwareIcon
{
    public function getIconForSize(IconSize $size): Icon|string;
}
