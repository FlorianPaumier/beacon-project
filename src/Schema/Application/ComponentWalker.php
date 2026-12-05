<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Application;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\KeyInheritance;
use Devgeek\BeaconAdmin\Schema\Domain\PlacedComponent;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;

/**
 * Lists every component of a tree, parents first, with its absolute key and state path.
 *
 * @internal
 */
final class ComponentWalker
{
    /**
     * @return list<PlacedComponent>
     *
     * @throws \InvalidArgumentException when a state path climbs above the root
     */
    public function walk(SchemaDefinition $schema): array
    {
        $container = $schema->statePath?->resolve(StatePath::root()) ?? StatePath::root();

        return $this->walkChildren($schema->components, ComponentPath::root(), $container, []);
    }

    /**
     * @param list<ComponentDefinition> $children
     * @param list<ComponentDefinition> $ancestors
     *
     * @return list<PlacedComponent>
     *
     * @throws \InvalidArgumentException
     */
    private function walkChildren(array $children, ComponentPath $parent, StatePath $container, array $ancestors): array
    {
        $placed = [];

        foreach ($children as $child) {
            $path = $parent->child($child->key());
            $own = $child->statePath()?->resolve($container);

            $placed[] = new PlacedComponent($child, $path, $own, $ancestors);

            // A key that is not inherited leaves the keys of its descendants to start at the parent.
            $base = $child instanceof KeyInheritance && !$child->inheritsKey() ? $parent : $path;
            array_push($placed, ...$this->walkChildren($child->slots()->all(), $base, $own ?? $container, [...$ancestors, $child]));
        }

        return $placed;
    }
}
