<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\Domain\SelectFilter;
use Devgeek\BeaconAdmin\Table\Infrastructure\ArrayTableDataSource;
use Devgeek\BeaconAdmin\Table\UI\Builder\ColumnBuilder;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Devgeek\BeaconAdmin\Table\UI\Live\TableHost;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('TablePage', template: 'table-page.html.twig')]
class TablePage
{
    use TableHost;
    use DefaultActionTrait;

    /** @throws \Throwable */
    #[\Override]
    protected function table(): Table
    {
        return Table::make('inventory')
            ->columns(
                new Column('name', 'Name', searchable: true, sortable: true),
                ColumnBuilder::make('category')
                    ->badge()
                    ->tooltip('Group')
                    ->copyable()
                    ->format(static fn (string $value): string => '<'.$value.'>')
            )
            ->filters(new SelectFilter('category', 'Category', ['a' => 'Lighting', 'b' => 'Furniture']))
            ->source(new ArrayTableDataSource([
                'first' => ['name' => 'Desk lamp', 'category' => 'a'],
                'second' => ['name' => 'Chair <sample>', 'category' => 'b'],
            ]));
    }

    #[\Override]
    protected function tableRecord(string $key): ?object
    {
        return \in_array($key, ['first', 'second'], strict: true) ? (object) ['key' => $key] : null;
    }
}
