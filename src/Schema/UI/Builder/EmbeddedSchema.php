<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey;
use Devgeek\BeaconAdmin\Schema\Domain\EmbeddedSchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\CanBeHidden;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns\HasPlacement;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ComponentBuilder;

/**
 * Another named schema of the same host, built by the host, placed here. The name is its key, so the
 * components inside are found under it ("sidebar.name"). The embedded schema's heading level is not used:
 * the host's applies.
 *
 * @phpstan-consistent-constructor
 *
 * @api
 */
class EmbeddedSchema extends ComponentBuilder implements DefinesComponent
{
    use CanBeHidden;
    use HasPlacement;

    private Schema $schema;

    private ?ResponsiveValue $columns = null;

    /** @throws \InvalidArgumentException on a name that is not a valid key */
    public static function make(string $name, Schema $schema): static
    {
        $builder = new static();
        $builder->setUp();
        $builder->schema = $schema;

        return $builder->key($name);
    }

    /**
     * @param int|array<array-key, int>|null $columns null inherits the columns of the parent grid
     *
     * @throws \InvalidArgumentException
     */
    public function columns(int|array|null $columns): static
    {
        $this->columns = null === $columns ? null : ResponsiveValue::columns($columns);

        return $this;
    }

    public function getSchema(): Schema
    {
        return $this->schema;
    }

    public function getColumns(): ?ResponsiveValue
    {
        return $this->columns;
    }

    #[\Override]
    public function getKeyPrefix(): string
    {
        return 'schema';
    }

    /**
     * @throws \InvalidArgumentException
     * @throws DuplicateComponentKey     when the embedded schema repeats a key
     */
    #[\Override]
    public function toDefinition(?ComponentKey $fallbackKey = null): ComponentDefinition
    {
        $schema = $this->schema->toDefinition();

        return new EmbeddedSchemaDefinition(
            key: $this->getKey() ?? $fallbackKey ?? new ComponentKey($this->getKeyPrefix()),
            statePath: $schema->statePath,
            slots: new ChildSlots(default: $schema->components),
            visibility: $this->toVisibility(),
            placement: $this->getPlacement(),
            columns: $this->columns,
        );
    }
}
