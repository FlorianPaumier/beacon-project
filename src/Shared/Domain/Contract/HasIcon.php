<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain\Contract;

use Devgeek\BeaconAdmin\Shared\Domain\Icon;

/**
 * An enum that gives an icon to its cases. A string is an icon name such as `heroicons:check`.
 *
 * @api
 */
interface HasIcon
{
    public function getIcon(): Icon|string|null;
}
