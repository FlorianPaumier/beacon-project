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
    /** @param list<ComponentDefinition> $ancestors the components around it, from the root down */
    public function __construct(
        public StatePath $path,
        public ComponentPath $component,
        public HoldsState&ComponentDefinition $definition,
        public array $ancestors = [],
    ) {
    }
}
