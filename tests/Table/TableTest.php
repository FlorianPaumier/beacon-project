<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Table;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\Domain\RangeFilter;
use Devgeek\BeaconAdmin\Table\Domain\SelectFilter;
use Devgeek\BeaconAdmin\Table\Infrastructure\ArrayTableDataSource;
use Devgeek\BeaconAdmin\Table\UI\Builder\ColumnBuilder;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Devgeek\BeaconAdmin\Table\UI\Live\TableHost;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class TableTest extends TestCase
{
    /** @throws \Throwable */
    public function testMultipleChoicesAndInclusiveRanges(): void
    {
        $stage = new SelectFilter('stage', 'Stage', ['active' => 'Active', 'archived' => 'Archived'], multiple: true);
        $rank = new RangeFilter('rank', 'Rank');
        $table = Table::make('inventory')
            ->filters($stage, $rank)
            ->source(new ArrayTableDataSource([
                ['rank' => 1, 'stage' => 'active'],
                ['rank' => 2, 'stage' => 'active'],
                ['rank' => 3, 'stage' => 'archived'],
                ['rank' => 3, 'stage' => 'pending'],
            ]));
        $filters = ['stage' => ['active', 'archived'], 'rank' => ['min' => '2', 'max' => '3']];
        $query = $table->query('', $filters, null, descending: false, page: 1, size: 10);
        static::assertSame([2, 3], array_column($table->fetch($query)->rows, 'rank'));
        static::assertNull($stage->accept(['active', 'unknown']));
        static::assertNull($rank->accept(['min' => '3', 'max' => '2']));
        static::assertNull(new RangeFilter('day', 'Day', 'date')->accept(['min' => '2025-02-29']));
    }

    /** @throws \Throwable */
    public function testDisplayDoesNotChangeQueryValues(): void
    {
        $table = Table::make('products')
            ->columns(
                ColumnBuilder::make('price')->money('USD')->sortable()->align('end')->width(120),
                ColumnBuilder::make('secret')
                    ->searchable()
                    ->visible(static fn (): bool => false)
            )
            ->source(new ArrayTableDataSource([['price' => 20], ['price' => 3]]));
        $query = $table->query('', [], 'price', descending: false, page: 1, size: 10);
        static::assertSame([], $query->searchColumns);
        static::assertSame([3, 20], array_column($table->fetch($query)->rows, 'price'));
        $price = $table->getColumns()['price'] ?? throw new \LogicException();
        static::assertSame('end', $price->alignment);
        static::assertSame(120, $price->width);
        static::assertSame('$3.00', $price->cell(3, 'en_US')['text'] ?? null);
        static::assertTrue($price->cell(null, 'en_US')['empty'] ?? false);
    }

    /** @throws \Throwable */
    public function testQueryIsBoundedAndClientKeysAreAllowlisted(): void
    {
        $rows = [];
        for ($index = 1; $index <= 30; ++$index) {
            $rows['row-'.$index] = ['name' => 'French lamp', 'stage' => 'active', 'rank' => $index];
        }
        $table = Table::make('inventory')
            ->columns(new Column('name', 'Name', searchable: true), new Column('rank', 'Rank', sortable: true))
            ->filters(new SelectFilter('stage', 'Stage', ['active' => 'Active']))
            ->source(new ArrayTableDataSource($rows));
        $query = $table->query(
            'French lamp',
            ['stage' => 'active', 'unexpected' => 'hidden'],
            'rank',
            descending: true,
            page: 2,
            size: 10
        );
        $page = $table->fetch($query);

        static::assertSame(['stage' => 'active'], $query->filters);
        static::assertCount(10, $page->rows);
        static::assertSame('row-20', array_key_first($page->rows));
        static::assertTrue($page->hasMore);

        $forged = $table->query(
            str_repeat('one ', times: 150),
            ['stage' => 'unregistered'],
            'hidden',
            descending: false,
            page: PHP_INT_MAX,
            size: PHP_INT_MAX
        );
        static::assertCount(8, $forged->words);
        static::assertSame([], $forged->filters);
        static::assertNull($forged->sort);
        static::assertSame(25, $forged->size);
        static::assertSame(10_000, $forged->page);
    }

    /** @throws \Throwable */
    public function testBulkAuthorizesEveryRecordBeforeRunningAny(): void
    {
        $host = new class {
            use TableHost;

            /** @var list<string> */
            public array $ran = [];

            /** @throws \InvalidArgumentException */
            #[\Override]
            protected function table(): Table
            {
                return Table::make('inventory')
                    ->source(new ArrayTableDataSource(['a' => ['name' => 'One'], 'b' => ['name' => 'Two']]))
                    ->bulkAction(
                        'archive',
                        'Archive',
                        RecordAbility::Update,
                        /** @throws \RuntimeException */
                        function (object $record): void {
                            if ($record instanceof TableTestRecord && 'b' === $record->key) {
                                throw new \RuntimeException('Write failed.');
                            }
                            if ($record instanceof TableTestRecord) {
                                $this->ran[] = $record->key;
                            }
                        }
                    );
            }

            #[\Override]
            protected function tableRecord(string $key): ?object
            {
                return \in_array($key, ['a', 'b'], strict: true) ? new TableTestRecord($key) : null;
            }
        };
        $authorizer = self::createStub(Authorizer::class);
        $authorizer->method('can')
            ->willReturnCallback(
                static fn (mixed $_, mixed $record): bool => $record instanceof TableTestRecord && 'a' === $record->key
            );
        $host->setTableAuthorizer($authorizer);
        $host->tableSelected = ['a', 'b'];

        try {
            $host->runTableBulkAction('archive');
            static::fail('An unauthorized record should refuse the bulk action.');
        } catch (AccessDeniedHttpException) {
            static::assertSame([], $host->ran);
        }
        $host->tableSelected = ['a'];
        $host->runTableBulkAction('archive');
        static::assertSame(['a'], $host->ran);
        static::assertSame([], $host->tableSelected);

        $access = self::createStub(Authorizer::class);
        $access->method('can')->willReturn(true);
        $host->setTableAuthorizer($access);
        $host->selectTablePage();
        $host->runTableBulkAction('archive');
        static::assertSame(1, $host->bulkSucceeded);
        static::assertSame(1, $host->bulkFailed);
    }
}
