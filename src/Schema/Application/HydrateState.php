<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Application;

use Devgeek\BeaconAdmin\Schema\Domain\StateDeclaration;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;

/**
 * Fills the state of a schema: the source value at each declared path, else the default, else
 * null. Anything the schema does not declare is left out, since the source is client data. Then each
 * afterStateHydrated hook runs, children first.
 *
 * @api
 */
final readonly class HydrateState
{
    /**
     * @param list<StateDeclaration> $declarations parents first, as CollectStateDeclarations lists them
     *
     * @throws \InvalidArgumentException
     */
    public function __invoke(array $declarations, StateTree $source = new StateTree()): StateTree
    {
        $tree = new StateTree();

        foreach ($declarations as $declaration) {
            $tree = $tree->with(
                $declaration->path,
                $source->has($declaration->path) ? $source->get($declaration->path) : $declaration->definition->defaultState(),
            );
        }

        $store = StateStore::from($tree);

        foreach (array_reverse($declarations) as $declaration) {
            $hook = $declaration->definition->afterStateHydrated();

            if (null !== $hook) {
                $hook($store->get('/'.$declaration->path->value), $store->within($declaration->path));
            }
        }

        return $store->tree();
    }
}
