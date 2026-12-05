<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * Root of a tree: ordered components, heading level and the state path they live under.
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
    ) {
        $this->headingLevel = $headingLevel ?? HeadingLevel::default();
    }
}
