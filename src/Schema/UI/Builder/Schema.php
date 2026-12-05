<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Application\KeyCollisionGuard;
use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey;
use Devgeek\BeaconAdmin\Schema\Domain\HeadingLevel;
use Devgeek\BeaconAdmin\Schema\Domain\Operation;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasChildComponents;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * Root of a component tree.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class Schema extends ComponentBuilder
{
    use HasChildComponents;

    private int $headingLevel = 2;

    private ?string $statePath = null;

    private ?Operation $operation = null;

    public static function make(): static
    {
        $builder = new static();
        $builder->setUp();

        return $builder;
    }

    /** @param list<DefinesComponent> $components */
    public function components(array $components): static
    {
        return $this->setChildComponents(ChildSlot::Default, $components);
    }

    /** The level of the first headings: 2 by default. Sections push their children one level down. */
    public function headingLevel(int $level): static
    {
        $this->headingLevel = $level;

        return $this;
    }

    /** Where the components keep their values: absolute ("/data") or relative to the root. */
    public function statePath(?string $path): static
    {
        $this->statePath = $path;

        return $this;
    }

    /** What the schema is used for: closures receive it. */
    public function operation(?Operation $operation): static
    {
        $this->operation = $operation;

        return $this;
    }

    public function getOperation(): ?Operation
    {
        return $this->operation;
    }

    public function getHeadingLevel(): int
    {
        return $this->headingLevel;
    }

    public function getStatePath(): ?string
    {
        return $this->statePath;
    }

    /**
     * @throws \InvalidArgumentException
     * @throws DuplicateComponentKey     when two components share an absolute key
     */
    public function toDefinition(): SchemaDefinition
    {
        $definition = new SchemaDefinition(
            components: self::compileComponents($this->getChildComponentsIn(ChildSlot::Default)),
            headingLevel: HeadingLevel::of($this->headingLevel),
            statePath: null === $this->statePath ? null : StatePath::parse($this->statePath),
            operation: $this->operation,
        );

        (new KeyCollisionGuard())->assertUnique($definition);

        return $definition;
    }
}
