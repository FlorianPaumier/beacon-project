<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * A component definition that can be disabled. Kept apart from ComponentDefinition so a definition
 * of another context opts in.
 *
 * @api
 */
interface Disableable
{
    public function disablement(): Disablement;
}
