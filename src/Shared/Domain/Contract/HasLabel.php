<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain\Contract;

use Devgeek\BeaconAdmin\Shared\Domain\Label;

/**
 * An enum that says how to show its cases. A plain string is literal text.
 *
 * @api
 */
interface HasLabel
{
    public function getLabel(): Label|string|null;
}
