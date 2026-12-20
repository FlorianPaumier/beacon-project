<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Widget\UI;

use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Table\Application\Port\TableDataSource;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;

final readonly class Widget
{
    /**
     * @param \Closure(string,?object):(array<string,int|float|string|Statistic|null>|TableDataSource|Chart|Table) $load
     *
     * @throws \InvalidArgumentException
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public string $label,
        public Ability $ability,
        private \Closure $load,
        public string $kind = 'stats',
        public ?string $page = null,
        public WidgetLayout $layout = new WidgetLayout(),
        public ?WidgetRefresh $refresh = null
    ) {
        if (!in_array($kind, ['stats', 'chart', 'table', 'activity', 'actions', 'interactive'], strict: true)) {
            throw new \InvalidArgumentException('Unknown widget kind.');
        }
    }

    /** @throws \UnexpectedValueException */
    public function table(string $filter, ?object $record = null): Table
    {
        $table = ($this->load)($filter, $record);
        if (!$table instanceof Table || [] !== $table->getBulkActions()) {
            throw new \UnexpectedValueException('Use a read-only table for an interactive widget.');
        }

        return clone $table;
    }

    /**
     * @return array<array-key,mixed>
     *
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \UnexpectedValueException
     */
    public function data(string $filter, ?object $record): array
    {
        $data = ($this->load)($filter, $record);
        if ('chart' === $this->kind && $data instanceof Chart) {
            return ['chart' => $data];
        }
        if ('table' === $this->kind && $data instanceof TableDataSource) {
            $rows = $data->fetch(new TableQuery(1, 10, [], [], [], null, false))->rows;
            if (count($rows) <= 10) {
                return $rows;
            }
        }
        if ('table' !== $this->kind && is_array($data) && count($data) <= 100) {
            return $data;
        }
        throw new \UnexpectedValueException('Invalid or oversized widget data.');
    }
}
