<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * What a component does with its value, stored as declared. A closure receives a StateReader
 * and returns a bool. Nothing here evaluates it.
 *
 * @api
 */
final readonly class StatePolicy
{
    /**
     * @param bool|\Closure $dehydrated           false drops the value from the returned data
     * @param bool|\Closure $disabled             a disabled component is not saved: its submitted value is ignored
     * @param bool|\Closure $validated            false skips validation of the value
     * @param bool          $dehydratedWhenHidden true keeps the value of a hidden component
     */
    public function __construct(
        public bool|\Closure $dehydrated = true,
        public bool|\Closure $disabled = false,
        public bool|\Closure $validated = true,
        public bool $dehydratedWhenHidden = false,
    ) {
    }
}
