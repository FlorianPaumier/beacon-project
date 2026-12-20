<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * A definition that may keep its key out of its descendants' absolute keys. Without it, a
 * key is always inherited.
 *
 * @api
 */
interface KeyInheritance
{
    /** False: the children's absolute keys start at this component's parent. */
    public function inheritsKey(): bool;
}
