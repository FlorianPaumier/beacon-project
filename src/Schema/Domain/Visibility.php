<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * When a component is shown, stored as declared. Nothing here evaluates a closure.
 * A component is hidden if "hidden" is true, "visible" is false, the operation is in "hiddenOn" or
 * outside a non-empty "visibleOn", a "whenTruthy" path is falsy or a "whenFalsy" path is truthy.
 * The browser rule only moves the component on screen.
 *
 * @api
 */
final readonly class Visibility
{
    /**
     * @param list<Operation> $hiddenOn
     * @param list<Operation> $visibleOn
     * @param list<string>    $whenTruthy
     * @param list<string>    $whenFalsy
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public bool|\Closure $hidden = false,
        public bool|\Closure $visible = true,
        public array $hiddenOn = [],
        public array $visibleOn = [],
        public array $whenTruthy = [],
        public array $whenFalsy = [],
        public bool $hiddenWhenAllChildrenHidden = false,
        public ?ClientCondition $browser = null,
    ) {
    }
}
