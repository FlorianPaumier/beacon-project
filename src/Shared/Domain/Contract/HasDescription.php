<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain\Contract;

use Devgeek\BeaconAdmin\Shared\Domain\Label;

/**
 * An enum that describes its cases. A plain string is literal text.
 *
 * @api
 */
interface HasDescription
{
    public function getDescription(): Label|string|null;
}
