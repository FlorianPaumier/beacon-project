<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Application\Port;

use Devgeek\BeaconAdmin\Shared\Domain\Ability;

/**
 * The single entry point for permission checks. It denies by default: an
 * ability that nothing supports, or a request without a signed-in user, is refused.
 *
 * @api
 */
interface Authorizer
{
    public function can(Ability $ability, mixed $subject): bool;
}
