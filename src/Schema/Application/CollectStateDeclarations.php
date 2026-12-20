<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Application;

use Devgeek\BeaconAdmin\Schema\Domain\HoldsState;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StateDeclaration;

/**
 * Lists the values of a schema, parents first: every component that holds state and
 * declares a state path.
 *
 * @api
 */
final readonly class CollectStateDeclarations
{
    public function __construct(
        private ComponentWalker $walker = new ComponentWalker()
    ) {
    }

    /**
     * @return list<StateDeclaration>
     *
     * @throws \InvalidArgumentException when a state path climbs above the root
     */
    public function __invoke(SchemaDefinition $schema): array
    {
        $declarations = [];

        foreach ($this->walker->walk($schema) as $placed) {
            if (!$placed->definition instanceof HoldsState || null === $placed->statePath) {
                continue;
            }

            $declarations[] = new StateDeclaration(
                $placed->statePath,
                $placed->path,
                $placed->definition,
                $placed->ancestors
            );
        }

        return $declarations;
    }
}
