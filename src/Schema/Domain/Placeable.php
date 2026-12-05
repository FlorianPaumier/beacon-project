<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * A definition that can be placed in its parent grid or flex row.
 *
 * @api
 */
interface Placeable
{
    public function placement(): GridPlacement;
}
