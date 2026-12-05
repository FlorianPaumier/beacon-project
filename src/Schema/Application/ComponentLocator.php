<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Application;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey;
use Devgeek\BeaconAdmin\Schema\Domain\PlacedComponent;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;

/**
 * Finds a component of a freshly built tree by absolute key, state path or predicate.
 *
 * @api
 */
final class ComponentLocator
{
    /** @var array<string, PlacedComponent> */
    private array $byKey = [];

    /** @var list<PlacedComponent> */
    private array $withStatePath = [];

    /** @var list<PlacedComponent> */
    private array $all = [];

    /**
     * @throws DuplicateComponentKey
     * @throws \InvalidArgumentException
     */
    public function __construct(SchemaDefinition $schema, ComponentWalker $walker = new ComponentWalker())
    {
        foreach ($walker->walk($schema) as $placed) {
            if (\array_key_exists($placed->path->value, $this->byKey)) {
                throw DuplicateComponentKey::at($placed->path);
            }

            $this->byKey[$placed->path->value] = $placed;
            $this->all[] = $placed;
            if (null !== $placed->statePath) {
                $this->withStatePath[] = $placed;
            }
        }
    }

    /** @throws \InvalidArgumentException when the key does not follow the key rules */
    public function find(ComponentPath|string $path): ?ComponentDefinition
    {
        $path = \is_string($path) ? ComponentPath::fromString($path) : $path;

        return \array_key_exists($path->value, $this->byKey) ? $this->byKey[$path->value]->definition : null;
    }

    /**
     * Every component the predicate accepts, in tree order.
     *
     * @param \Closure(PlacedComponent): bool $predicate
     *
     * @return list<PlacedComponent>
     */
    public function findWhere(\Closure $predicate): array
    {
        return array_values(array_filter($this->all, $predicate));
    }

    /**
     * Components declaring this absolute path, in tree order.
     *
     * @return list<ComponentDefinition>
     *
     * @throws \InvalidArgumentException when the path is relative or not valid
     */
    public function findByStatePath(StatePath|string $statePath): array
    {
        $statePath = \is_string($statePath) ? StatePath::parse($statePath) : $statePath;
        if (!$statePath->isAbsolute) {
            throw new \InvalidArgumentException('Only an absolute state path can be located.');
        }

        $found = [];
        foreach ($this->withStatePath as $placed) {
            if (!($placed->statePath?->equals($statePath) ?? false)) {
                continue;
            }

            $found[] = $placed->definition;
        }

        return $found;
    }
}
