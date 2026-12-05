<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Application;

use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StateDeclaration;

/**
 * A schema compiled for one request. Never serialize it: build it again on the next one.
 *
 * @api
 */
final readonly class BuiltSchema
{
    /** @param list<StateDeclaration> $declarations parents first */
    public function __construct(
        public SchemaDefinition $definition,
        public ComponentLocator $locator,
        public array $declarations,
    ) {
    }
}
