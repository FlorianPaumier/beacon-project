<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\UI\Builder;

use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Table\Application\Port\TableDataSource;
use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\Domain\CustomFilter;
use Devgeek\BeaconAdmin\Table\Domain\RangeFilter;
use Devgeek\BeaconAdmin\Table\Domain\RowLayout;
use Devgeek\BeaconAdmin\Table\Domain\SelectFilter;
use Devgeek\BeaconAdmin\Table\Domain\TablePage;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;

/** @phpstan-consistent-constructor */
// @mago-expect lint:cyclomatic-complexity,too-many-methods
class Table
{
    /** @var array<string, Column> */
    private array $columns = [];
    /** @var array<string, SelectFilter|RangeFilter|CustomFilter> */
    private array $filters = [];
    /** @var array<string, array{label: string, ability: Ability, run: \Closure}> */
    private array $bulk = [];
    public private(set) bool $immediate = false;
    public private(set) ?SelectFilter $tabs = null;
    /** @var \Closure(TableQuery):array<array-key,int>|null */
    private ?\Closure $counts = null;
    private ?TableDataSource $source = null;
    /** @var array{?string,bool} */
    private array $sorting = [null, false];
    /** @var array{dropdown:bool,sticky:bool,inline:bool,customizable:bool,presentation:RowLayout|null} */
    public private(set) array $layout = [
        'dropdown' => false,
        'sticky' => false,
        'inline' => false,
        'customizable' => false,
        'presentation' => null,
    ];
    /** @var non-empty-list<int> */
    public private(set) array $sizes = [25, 10, 50, 100];

    protected function __construct(
        public readonly ComponentKey $key
    ) {
    }

    /** @throws \InvalidArgumentException */
    public static function make(string $key): static
    {
        return new static(new ComponentKey($key));
    }

    /** @throws \InvalidArgumentException */
    public function columns(Column|ColumnBuilder ...$columns): static
    {
        foreach ($columns as $builder) {
            $column = $builder instanceof ColumnBuilder ? $builder->toDefinition() : $builder;
            if (null === $column) {
                continue;
            }
            if (array_key_exists($column->key, $this->columns)) {
                throw new \InvalidArgumentException('Duplicate table column: '.$column->key);
            }
            $this->columns[$column->key] = $column;
        }

        return $this;
    }

    /** @throws \InvalidArgumentException */
    public function filters(SelectFilter|RangeFilter|CustomFilter ...$filters): static
    {
        foreach ($filters as $filter) {
            if (array_key_exists($filter->key, $this->filters)) {
                throw new \InvalidArgumentException('Duplicate table filter: '.$filter->key);
            }
            $this->filters[$filter->key] = $filter;
        }

        return $this;
    }

    public function immediateFilters(): static
    {
        $this->immediate = true;

        return $this;
    }

    /**
     * @param \Closure(TableQuery):array<array-key,int>|null $counts
     *
     * @throws \InvalidArgumentException
     */
    public function tabs(SelectFilter $filter, ?\Closure $counts = null): static
    {
        $this->filters($filter);
        $this->tabs = $filter;
        $this->counts = $counts;

        return $this;
    }

    /**
     * @return array<array-key,int>
     *
     * @throws \InvalidArgumentException
     */
    public function tabCounts(TableQuery $query): array
    {
        if (null === $this->counts || null === $this->tabs) {
            return [];
        }
        $filters = $query->filters;
        unset($filters[$this->tabs->key]);

        return ($this->counts)(
            new TableQuery(1, $query->size, $query->searchColumns, $query->words, $filters, null, false)
        );
    }

    public function defaultSort(string $key, bool $descending = false): static
    {
        $this->sorting = [$key, $descending];

        return $this;
    }

    public function rows(RowLayout $layout): static
    {
        $this->layout['presentation'] = $layout;

        return $this;
    }

    public function manageColumns(): static
    {
        $this->layout['customizable'] = true;

        return $this;
    }

    public function inlineEditing(): static
    {
        $this->layout['inline'] = true;

        return $this;
    }

    public function actionDropdown(): static
    {
        $this->layout['dropdown'] = true;

        return $this;
    }

    public function stickyHeader(): static
    {
        $this->layout['sticky'] = true;

        return $this;
    }

    /** @throws \InvalidArgumentException */
    public function pageSizes(int $first, int ...$others): static
    {
        $sizes = [$first, ...array_values($others)];
        if (min($sizes) < 1 || max($sizes) > 100 || count(array_unique($sizes)) !== count($sizes)) {
            throw new \InvalidArgumentException('Page sizes must be unique and between 1 and 100.');
        }
        $this->sizes = $sizes;

        return $this;
    }

    public function source(TableDataSource $source): static
    {
        $this->source = $source;

        return $this;
    }

    /** @throws \InvalidArgumentException */
    public function bulkAction(string $key, string $label, Ability $ability, \Closure $run): static
    {
        new ComponentKey($key);
        if ('' === trim($label) || array_key_exists($key, $this->bulk)) {
            throw new \InvalidArgumentException('A bulk action needs a unique key and a label.');
        }
        $this->bulk[$key] = ['label' => $label, 'ability' => $ability, 'run' => $run];

        return $this;
    }

    /** @return array<string, Column> */
    public function getColumns(): array
    {
        return $this->columns;
    }

    /** @return array<string, SelectFilter|RangeFilter|CustomFilter> */
    public function getFilters(): array
    {
        return $this->filters;
    }

    /** @return array<string, array{label: string, ability: Ability, run: \Closure}> */
    public function getBulkActions(): array
    {
        return $this->bulk;
    }

    /**
     * @param array<array-key, mixed> $filters
     *
     * @throws \InvalidArgumentException
     */
    // @mago-expect lint:excessive-parameter-list
    public function query(
        string $search,
        array $filters,
        ?string $sort,
        bool $descending,
        int $page,
        int $size
    ): TableQuery {
        $columns = array_keys(array_filter($this->columns, static fn (Column $column): bool => $column->searchable));
        $words = [] === $columns
            ? []
            : preg_split(
                '/\s+/u',
                trim(mb_substr($search, start: 0, length: 100, encoding: 'UTF-8')),
                flags: PREG_SPLIT_NO_EMPTY
            );
        $words = \is_array($words) ? $words : [];
        $accepted = [];
        foreach ($this->filters as $key => $definition) {
            $default = $definition instanceof SelectFilter ? $definition->default : null;
            $choice = $definition->accept($filters[$key] ?? $default);
            if (null !== $choice) {
                $accepted[$key] = $choice;
            }
        }
        if (null === $sort) {
            [$sort, $descending] = $this->sorting;
        }
        $sort = null !== $sort && array_key_exists($sort, $this->columns) && $this->columns[$sort]->sortable
            ? $sort
            : null;

        return new TableQuery(
            min(10_000, max(1, $page)),
            \in_array($size, $this->sizes, strict: true) ? $size : $this->sizes[0],
            $columns,
            \array_slice($words, offset: 0, length: 8),
            $accepted,
            $sort,
            $descending
        );
    }

    /**
     * @throws \LogicException
     * @throws \UnexpectedValueException
     */
    public function fetch(TableQuery $query): TablePage
    {
        $rows = ($this->source ?? throw new \LogicException('Configure a table data source first.'))->fetch($query);
        if (\count($rows->rows) > $query->size) {
            throw new \UnexpectedValueException('The table source returned more than one page.');
        }

        return $rows;
    }
}
