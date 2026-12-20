<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * A named permission. Implement it only with enums: an ability is never built
 * from a string, and a browser-supplied string only ever selects a case.
 *
 * @api
 */
interface Ability
{
    /** The attribute a voter receives, such as "beacon.record.view". */
    public function attribute(): string;
}
