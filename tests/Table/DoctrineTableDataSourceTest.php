<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Table;

use Devgeek\BeaconAdmin\Table\Domain\RangeValue;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;
use Devgeek\BeaconAdmin\Table\Infrastructure\DoctrineTableDataSource;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

#[RequiresPhpExtension('pdo_sqlite')]
final class DoctrineTableDataSourceTest extends TestCase
{
    /** @throws \Throwable */
    public function testQueriesKeepTheScopeAndEscapeWildcards(): void
    {
        $database = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $database->executeStatement('CREATE TABLE inventory (id INTEGER, tenant INTEGER, name TEXT, stage TEXT)');
        $database->insert('inventory', ['id' => 1, 'tenant' => 3, 'name' => 'Lamp 50%', 'stage' => 'active']);
        $database->insert('inventory', ['id' => 2, 'tenant' => 3, 'name' => 'Lamp 50 watts', 'stage' => 'active']);
        $database->insert('inventory', ['id' => 3, 'tenant' => 4, 'name' => 'Lamp 50%', 'stage' => 'active']);
        $database->insert('inventory', ['id' => 4, 'tenant' => 3, 'name' => 'Lamp 50%', 'stage' => 'archived']);
        $scoped = $database->createQueryBuilder()
            ->select('id AS beacon_key', 'name', 'stage')
            ->from('inventory')
            ->where('tenant = :tenant')
            ->setParameter('tenant', 3);
        $source = new DoctrineTableDataSource($scoped, 'id', 'beacon_key', [
            'name' => 'name',
            'stage' => 'stage',
            'rank' => 'id',
        ]);

        $filters = ['stage' => ['active', 'archived'], 'rank' => new RangeValue('2', '4')];
        $page = $source->fetch(new TableQuery(1, 10, [], [], $filters, null, false));
        static::assertSame([2, 4], array_keys($page->rows));

        $page = $source->fetch(new TableQuery(1, 1, ['name'], ['50%'], ['stage' => 'active'], 'name', false));
        static::assertSame([1 => ['name' => 'Lamp 50%', 'stage' => 'active']], $page->rows);
        static::assertFalse($page->hasMore);

        $page = $source->fetch(new TableQuery(1, 1, ['name'], ['lamp'], [], null, false));
        static::assertSame([1], array_keys($page->rows));
        static::assertTrue($page->hasMore);
        $page = $source->fetch(new TableQuery(2, 1, ['name'], ['lamp'], [], null, false));
        static::assertSame([2], array_keys($page->rows));
    }
}
