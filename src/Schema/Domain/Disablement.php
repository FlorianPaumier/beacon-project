<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * When a component is disabled, stored as declared. A disabled component shows its value but accepts
 * none from the browser. A disabled parent disables its descendants.
 *
 * @api
 */
final readonly class Disablement
{
    /** @param list<Operation> $disabledOn */
    public function __construct(
        public bool|\Closure $disabled = false,
        public array $disabledOn = [],
    ) {
    }
}
