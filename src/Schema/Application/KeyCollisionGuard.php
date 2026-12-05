<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Application;

use Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;

/**
 * Refuses a tree in which two components share an absolute key.
 *
 * @api
 */
final readonly class KeyCollisionGuard
{
    public function __construct(
        private ComponentWalker $walker = new ComponentWalker(),
    ) {
    }

    /**
     * @throws DuplicateComponentKey
     * @throws \InvalidArgumentException
     */
    public function assertUnique(SchemaDefinition $schema): void
    {
        $seen = [];

        foreach ($this->walker->walk($schema) as $placed) {
            if (\array_key_exists($placed->path->value, $seen)) {
                throw DuplicateComponentKey::at($placed->path);
            }

            $seen[$placed->path->value] = true;
        }
    }
}
