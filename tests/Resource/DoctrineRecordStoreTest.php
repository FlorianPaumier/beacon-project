<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Resource;

use Devgeek\BeaconAdmin\Resource\Application\RelatedRecords;
use Devgeek\BeaconAdmin\Resource\Infrastructure\DoctrineRecordStore;
use Devgeek\BeaconAdmin\Resource\Infrastructure\DoctrineResourceMetadata;
use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;

final class DoctrineRecordStoreTest extends TestCase
{
    private EntityManager $manager;
    private DoctrineRecordStore $store;

    /** @throws \Throwable */
    #[\Override]
    protected function setUp(): void
    {
        $config = ORMSetup::createAttributeMetadataConfig([__DIR__], isDevMode: true);
        $config->enableNativeLazyObjects(true);
        $this->manager = new EntityManager(DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]), $config);
        new SchemaTool($this->manager)->createSchema([$this->manager->getClassMetadata(StockItem::class)]);
        $this->manager->persist(new StockItem(2));
        $this->manager->flush();
        $scope = $this->manager
            ->createQueryBuilder()
            ->select('i')
            ->from(StockItem::class, 'i')
            ->where('i.tenant = :beacon_record AND i.name <> :beacon_2')
            ->setParameter('beacon_record', 1)
            ->setParameter('beacon_2', 'hidden');
        $this->store = new DoctrineRecordStore(
            $scope,
            ['name', 'status', 'arrival'],
            'name',
            static fn (): StockItem => new StockItem(1)
        );
    }

    /** @throws \Throwable */
    public function testScopedRouteKey(): void
    {
        $scope = $this->manager->createQueryBuilder()->select('i')->from(StockItem::class, 'i')->where('i.tenant = 1');
        $item = new StockItem(1);
        $item->publicKey = 'stock-blue';
        $store = new DoctrineRecordStore(
            $scope,
            ['name'],
            'name',
            static fn (): StockItem => $item,
            routeKey: 'publicKey'
        );
        $store->save(null, ['name' => 'Blue']);
        static::assertSame($item, $store->find('stock-blue'));
        static::assertNull($store->find('2'));
        static::assertSame(
            ['stock-blue'],
            array_keys($store->fetch(new TableQuery(1, 10, [], [], [], null, false))->rows)
        );
        $this->expectException(\InvalidArgumentException::class);
        new DoctrineRecordStore($scope, ['name'], 'name', routeKey: 'tenant');
    }

    /** @throws \Throwable */
    public function testRelatedRecordsRecheckAccessBeforeMutating(): void
    {
        $this->store->save(null, ['name' => 'One']);
        $this->store->save(null, ['name' => 'Two']);
        $access = self::createStub(Authorizer::class);
        $access->method('can')
            ->willReturnCallback(
                static fn (RecordAbility $ability, StockItem $item): bool => (
                    RecordAbility::View === $ability
                    || StockStatus::Active === $item->status
                )
            );
        $records = new RelatedRecords($this->store, $access, ['name'], RecordAbility::Update);
        static::assertSame([['id' => '2', 'label' => 'One']], $records->page('One')['options']);
        static::assertNull($records->label('1'));
        $one = $records->resolve('2');
        $two = $records->resolve('3');
        static::assertInstanceOf(StockItem::class, $two);
        $added = new \SplQueue();
        $removed = new \SplQueue();
        $records->synchronize(['3'], [2 => $one], $added->enqueue(...), $removed->enqueue(...));
        static::assertSame($two, $added->dequeue());
        static::assertSame($one, $removed->dequeue());
        $two->status = StockStatus::Archived;
        static::assertNull($records->label('3'));
        try {
            $records->synchronize(['2', '3'], [], $added->enqueue(...), $removed->enqueue(...));
            static::fail('A revoked assignment was accepted.');
        } catch (\DomainException) {
            static::assertTrue($added->isEmpty());
            static::assertTrue($removed->isEmpty());
        }
    }

    /** @throws \Throwable */
    public function testGeneratedEntityFactory(): void
    {
        $fields = new DoctrineResourceMetadata($this->manager)->fields(StockItem::class);
        static::assertSame(['name', 'status', 'arrival', 'contact', 'unitPrice'], array_keys($fields));
        static::assertSame('EmailInput', $fields['contact']['input'] ?? null);
        static::assertSame('DecimalInput', $fields['unitPrice']['input'] ?? null);
        static::assertSame('active', $fields['status']['choices']['Active'] ?? null);
        $key = 'stock';
        $label = 'Stock';
        $title = 'name';
        ob_start();
        require dirname(__DIR__, levels: 2).'/config/maker/entity.tpl.php';
        $source = (string) ob_get_clean();
        $file = tempnam(sys_get_temp_dir(), prefix: 'beacon');
        static::assertIsString($file);
        try {
            file_put_contents($file, $source);
            /** @var \Closure(\Closure): \Devgeek\BeaconAdmin\Resource\UI\ResourceDefinition $factory */
            $factory = require $file;
            $calls = new \SplQueue();
            $resource = $factory(function () use ($calls): \Doctrine\ORM\QueryBuilder {
                $calls->enqueue(true);

                return $this->manager->createQueryBuilder()->select('i')->from(StockItem::class, 'i');
            });
            static::assertCount(0, $calls);
            $item = $resource->store->find('1');
            static::assertInstanceOf(StockItem::class, $item);
            static::assertCount(1, $calls);
            static::assertCount(5, $resource->table()->getColumns());
            static::assertArrayHasKey('edit', $resource->actions);
            $resource->store->save($item, ['unitPrice' => '12.75']);
            $this->manager->clear();
            $saved = $resource->store->find('1') ?? throw new \LogicException('Saved stock is absent.');
            static::assertSame('12.75', $resource->store->data($saved)['unitPrice'] ?? null);
        } finally {
            unlink($file);
        }
    }

    /** @throws \Throwable */
    public function testScopedCrud(): void
    {
        $this->store->save(null, ['name' => '50%', 'status' => 'active', 'arrival' => '2026-12-16']);
        $this->store->save(null, ['name' => '500']);
        $page = $this->store->fetch(new TableQuery(1, 10, ['name'], ['%'], ['status' => ['active']], 'name', true));
        static::assertSame([2 => ['name' => '50%', 'status' => 'active', 'arrival' => '2026-12-16']], $page->rows);
        static::assertNull($this->store->find('1'));
        $item = $this->store->find('2');
        static::assertInstanceOf(StockItem::class, $item);
        static::assertSame([2 => $item], $this->store->findMany(['1', '2']));
        $this->store->save($item, ['name' => 'Updated']);
        static::assertSame('Updated', $this->store->title($item));
        $this->store->delete($item);
        static::assertNull($this->store->find('2'));
    }

    /** @throws \Throwable */
    public function testScopeViolationRollsBack(): void
    {
        try {
            $this->store->save(null, ['name' => 'hidden']);
            static::fail('Expected scope rejection.');
        } catch (\DomainException) {
            static::assertSame(1, $this->manager->getConnection()->fetchOne('SELECT COUNT(*) FROM StockItem'));
        }
    }

    /** @throws \Throwable */
    public function testCannotAssignTenant(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->store->save(null, ['tenant' => 2]);
    }
}
