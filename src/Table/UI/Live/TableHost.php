<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\UI\Live;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/** @api */
// @mago-expect lint:cyclomatic-complexity,too-many-methods,too-many-properties
trait TableHost
{
    #[LiveProp(writable: true, onUpdated: 'applyTableFilters', url: true, modifier: 'tableUrl')]
    public string $tableSearch = '';
    /** @var array<string, mixed> */
    #[LiveProp(writable: true, onUpdated: 'applyTableFilters', url: true, modifier: 'tableUrl')]
    public array $tableFilters = [];
    #[LiveProp(writable: true, onUpdated: 'resetTableAfterSizeChange', url: true, modifier: 'tableUrl')]
    public int $tableSize = 25;
    #[LiveProp(writable: true, url: true, modifier: 'tableUrl')]
    public int $tablePage = 1;
    #[LiveProp(writable: true, url: true, modifier: 'tableUrl')]
    public ?string $tableSort = null;
    #[LiveProp(writable: true, url: true, modifier: 'tableUrl')]
    public bool $tableDescending = false;
    /** @var list<mixed> */
    #[LiveProp(writable: true)]
    public array $tableSelected = [];
    #[LiveProp]
    public ?string $tableBulkConfirmation = null;
    #[LiveProp]
    public int $bulkSucceeded = 0;
    #[LiveProp]
    public int $bulkFailed = 0;
    private Authorizer $tableAuthorizer;

    public function tableUrl(LiveProp $prop): LiveProp
    {
        return $prop;
    }

    /** @return array<string,mixed> */
    public function listState(): array
    {
        return array_filter(
            [
                'tableSearch' => $this->tableSearch,
                'tableFilters' => $this->tableFilters,
                'tableSort' => $this->tableSort,
                'tableDescending' => $this->tableDescending,
                'tablePage' => 1 === $this->tablePage ? null : $this->tablePage,
                'tableSize' => 25 === $this->tableSize ? null : $this->tableSize,
            ],
            static fn (mixed $value): bool => !in_array($value, [null, false, '', []], strict: true)
        );
    }

    abstract protected function table(): Table;

    protected function tableForControls(): ?Table
    {
        return $this->table();
    }

    /** Reload from the host's scope. Use the record subject your voter understands. */
    abstract protected function tableRecord(string $key): ?object;

    #[Required]
    public function setTableAuthorizer(Authorizer $authorizer): void
    {
        $this->tableAuthorizer = $authorizer;
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \UnexpectedValueException
     */
    #[LiveAction]
    public function selectTablePage(): void
    {
        $view = $this->getTableView();
        // @mago-expect analysis:mixed-assignment
        $rows = $view['rows'] ?? [];
        if (!is_array($rows)) {
            throw new \LogicException('Missing table rows.');
        }
        $this->tableSelected = array_map(strval(...), array_keys($rows));
        $this->tableBulkConfirmation = null;
    }

    #[LiveAction]
    public function confirmTableBulkAction(#[LiveArg] ?string $key = null): void
    {
        $this->tableBulkConfirmation = $key;
    }

    /**
     * @throws AccessDeniedHttpException
     * @throws \LogicException
     * @throws \UnexpectedValueException
     * @throws \InvalidArgumentException
     */
    #[LiveAction]
    public function runTableBulkAction(#[LiveArg] string $key): void
    {
        $table = $this->table();
        $action = $table->getBulkActions()[$key] ?? throw new AccessDeniedHttpException();
        $page = $table->fetch($this->tableQuery($table));
        if (\count($this->tableSelected) > \count($page->rows)) {
            throw new AccessDeniedHttpException();
        }

        $records = [];
        // @mago-expect analysis:mixed-assignment
        foreach ($this->tableSelected as $recordKey) {
            if (!\is_string($recordKey) || !array_key_exists($recordKey, $page->rows)) {
                throw new AccessDeniedHttpException();
            }
            $record = $this->tableRecord($recordKey);
            if (null === $record || !$this->tableAuthorizer->can($action['ability'], $record)) {
                throw new AccessDeniedHttpException();
            }
            $records[$recordKey] = $record;
        }
        $this->bulkSucceeded = 0;
        $this->bulkFailed = 0;
        foreach ($records as $record) {
            try {
                $action['run']($record);
                ++$this->bulkSucceeded;
            } catch (\RuntimeException) {
                ++$this->bulkFailed;
            }
        }
        $this->tableSelected = [];
        $this->tableBulkConfirmation = null;
    }

    #[LiveAction]
    public function applyTableFilters(): void
    {
        $this->bulkSucceeded = 0;
        $this->bulkFailed = 0;
        $this->tablePage = 1;
        $this->tableSelected = [];
        $this->tableBulkConfirmation = null;
    }

    public function resetTableAfterSizeChange(int $previousSize): void
    {
        if ($this->tableSize !== $previousSize) {
            $this->applyTableFilters();
        }
    }

    #[LiveAction]
    public function chooseTableTab(#[LiveArg] string $value): void
    {
        $tabs = $this->tableForControls()?->tabs;
        if (null !== $tabs) {
            $this->tableFilters[$tabs->key] = $tabs->accept($value) ?? '';
            $this->applyTableFilters();
        }
    }

    #[LiveAction]
    public function clearTableFilters(): void
    {
        $table = $this->tableForControls();
        if (null === $table) {
            return;
        }
        $this->tableFilters = array_fill_keys(array_keys($table->getFilters()), value: '');
        $this->tableSearch = '';
        $this->applyTableFilters();
    }

    #[LiveAction]
    public function sortTable(#[LiveArg] string $key): void
    {
        $column = $this->tableForControls()?->getColumns()[$key] ?? null;
        if (null === $column || !$column->sortable) {
            return;
        }

        $this->tableDescending = $this->tableSort === $key && !$this->tableDescending;
        $this->tableSort = $key;
        $this->applyTableFilters();
    }

    #[LiveAction]
    public function pageTable(#[LiveArg] int $page): void
    {
        $this->tablePage = min(10_000, max(1, $page));
        $this->tableSelected = [];
        $this->tableBulkConfirmation = null;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws \LogicException
     * @throws \UnexpectedValueException
     * @throws \InvalidArgumentException
     */
    public function getTableView(): array
    {
        $table = $this->table();
        $query = $this->tableQuery($table);
        $page = $table->fetch($query);
        if ([] === $page->rows && $query->page > 1) {
            $this->pageTable(null === $page->total ? 1 : (int) ceil($page->total / $query->size));
            $query = $this->tableQuery($table);
            $page = $table->fetch($query);
        }

        return [
            'sizes' => $table->sizes,
            'tabs' => $table->tabs,
            'counts' => $table->tabCounts($query),
            'immediate' => $table->immediate,
            ...$table->layout,
            'total' => $page->total,
            'key' => $table->key->value,
            'columns' => $table->getColumns(),
            'filters' => $table->getFilters(),
            'bulkActions' => array_map(
                /** @param array{label: string, ability: \Devgeek\BeaconAdmin\Shared\Domain\Ability, run: \Closure} $action */
                static fn (
                    array $action
                ): string => $action['label'],
                $table->getBulkActions()
            ),
            'query' => $query,
            'rows' => $page->rows,
            'hasMore' => $page->hasMore && $query->page < 10_000,
            'search' => $this->tableSearch,
        ];
    }

    /** @throws \InvalidArgumentException */
    private function tableQuery(Table $table): TableQuery
    {
        return $table->query(
            $this->tableSearch,
            $this->tableFilters,
            $this->tableSort,
            $this->tableDescending,
            $this->tablePage,
            $this->tableSize
        );
    }
}
