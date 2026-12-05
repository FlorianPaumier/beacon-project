<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Application;

use Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;

/**
 * Compiles a schema for one request: runs the factory that makes the definition (usually a
 * builder's toDefinition()), refuses duplicate keys, and lists the components and values.
 * Closures stay unresolved.
 *
 * @api
 */
final readonly class BuildSchema
{
    public function __construct(
        private CollectStateDeclarations $declarations = new CollectStateDeclarations(),
    ) {
    }

    /**
     * @param \Closure(): SchemaDefinition $factory
     *
     * @throws DuplicateComponentKey
     * @throws \InvalidArgumentException
     */
    public function __invoke(\Closure $factory): BuiltSchema
    {
        $definition = $factory();

        return new BuiltSchema($definition, new ComponentLocator($definition), ($this->declarations)($definition));
    }
}
