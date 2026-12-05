<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * Hidden and visible conditions, stored as declared. Nothing here evaluates a closure.
 * A component is hidden if hidden is true or visible is false.
 *
 * @api
 */
final readonly class Visibility
{
    public function __construct(
        public bool|\Closure $hidden = false,
        public bool|\Closure $visible = true,
    ) {
    }
}
