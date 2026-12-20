<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Resource;

use Devgeek\BeaconAdmin\Resource\Application\RecordStore;
use Devgeek\BeaconAdmin\Resource\UI\Resource;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\Domain\TablePage;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use PHPUnit\Framework\TestCase;

final class ResourceSearchTest extends TestCase
{
    /** @throws \Throwable */
    public function testSearchLimitIsIndependentOfConfiguredTablePageSizes(): void
    {
        $store = self::createMock(RecordStore::class);
        $store->expects(self::once())->method('fetch')->with(
            new TableQuery(1, 10, ['name'], ['Pika'], [], null, false)
        )->willReturn(new TablePage([]));
        $resource = Resource::make('products')->store($store)->table(
            Table::make('products')->columns(new Column('name', 'Name', searchable: true))->pageSizes(100)
        )->toDefinition();
        $access = self::createStub(Authorizer::class);
        $access->method('can')->willReturn(true);

        static::assertSame([], $resource->search('Pika', $access));
    }
}
