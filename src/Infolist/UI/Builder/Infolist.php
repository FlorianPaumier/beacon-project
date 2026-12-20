<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Infolist\UI\Builder;

use Devgeek\BeaconAdmin\Infolist\Domain\InfolistDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\DefinesComponent;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Grid;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;

/** @phpstan-consistent-constructor */
class Infolist
{
    /** @var list<DefinesComponent> */
    private array $schema = [];
    /** @var array<array-key, mixed>|\Closure(): array<array-key, mixed> */
    private array|\Closure $data = [];
    private ?object $record = null;
    private ?Ability $ability = null;
    private int $columns = 1;

    protected function __construct(
        private readonly ComponentKey $key
    ) {
    }

    /** @throws \InvalidArgumentException */
    public static function make(string $key): static
    {
        return new static(new ComponentKey($key));
    }

    /** @param list<DefinesComponent> $schema */
    public function schema(array $schema): static
    {
        $this->schema = $schema;

        return $this;
    }

    /** @param array<array-key, mixed>|\Closure(): array<array-key, mixed> $data */
    public function data(array|\Closure $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function record(object $record, Ability $ability = RecordAbility::View): static
    {
        $this->record = $record;
        $this->ability = $ability;

        return $this;
    }

    public function columns(int $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    /**
     * @throws \Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey
     * @throws \InvalidArgumentException
     */
    public function toDefinition(): InfolistDefinition
    {
        $grid = Grid::make(['default' => 1, 'md' => $this->columns])->key($this->key->value)->schema($this->schema);

        return new InfolistDefinition(
            $this->key,
            Schema::make()->components([$grid])->toDefinition(),
            $this->data,
            $this->ability,
            $this->record
        );
    }
}
