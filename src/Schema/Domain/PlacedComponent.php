<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * A definition found at one place of a tree. The state path is set only when the
 * component declares one of its own, already resolved to an absolute path. Ancestors run from
 * the root down.
 *
 * @api
 */
final readonly class PlacedComponent
{
    /** @param list<ComponentDefinition> $ancestors */
    public function __construct(
        public ComponentDefinition $definition,
        public ComponentPath $path,
        public ?StatePath $statePath,
        public array $ancestors = [],
    ) {
    }
}
