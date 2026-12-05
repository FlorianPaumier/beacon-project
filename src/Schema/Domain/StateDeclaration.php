<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * One value of a schema: where it lives and what the component says about it.
 *
 * @api
 */
final readonly class StateDeclaration
{
    public function __construct(
        public StatePath $path,
        public ComponentPath $component,
        public HoldsState&ComponentDefinition $definition,
    ) {
    }
}
