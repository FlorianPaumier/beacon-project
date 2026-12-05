<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * Root of a tree: ordered components, heading level, the state path they live under and the operation.
 *
 * @api
 */
final readonly class SchemaDefinition
{
    public HeadingLevel $headingLevel;

    /** @param list<ComponentDefinition> $components */
    public function __construct(
        public array $components = [],
        ?HeadingLevel $headingLevel = null,
        public ?StatePath $statePath = null,
        public ?Operation $operation = null,
    ) {
        $this->headingLevel = $headingLevel ?? HeadingLevel::default();
    }
}
