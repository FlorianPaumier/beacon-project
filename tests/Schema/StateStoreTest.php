<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Application\StateStore;
use Devgeek\BeaconAdmin\Schema\Domain\InvalidStateValue;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Tests\Support\StoreSuit;
use PHPUnit\Framework\TestCase;

final class StateStoreTest extends TestCase
{
    private function store(): StateStore
    {
        return StateStore::from(new StateTree([
            'data' => [
                'name' => 'Ada',
                'age' => 36,
                'ships' => true,
                'born' => '2000-01-02',
                'suit' => 'h',
                'empty' => '',
                'zero' => 0,
                'list' => [],
            ],
            'other' => 5,
        ]));
    }

    /** @throws \Throwable */
    public function testTypedReadersReturnTheValue(): void
    {
        $store = $this->store();

        static::assertSame('Ada', $store->string('/data.name'));
        static::assertSame(36, $store->integer('/data.age'));
        static::assertTrue($store->boolean('/data.ships'));
        static::assertSame('2000-01-02', $store->date('/data.born')?->format('Y-m-d'));
        static::assertSame(StoreSuit::Hearts, $store->enum('/data.suit', StoreSuit::class));
        static::assertNull($store->string('/data.missing'));
        static::assertNull($store->date('/data.missing'));
        static::assertNull($store->enum('/data.missing', StoreSuit::class));
    }

    /** @throws \Throwable */
    public function testDateAcceptsADateObject(): void
    {
        $store = StateStore::from(new StateTree(['d' => new \DateTime('2001-02-03')]));

        static::assertSame('2001-02-03', $store->date('/d')?->format('Y-m-d'));
    }

    /** @throws \Throwable */
    public function testWrongShapesAreRejected(): void
    {
        $store = $this->store();

        foreach ([
            /** @throws \Throwable */
            static fn (): mixed => $store->string('/data.age'),
            /** @throws \Throwable */
            static fn (): mixed => $store->integer('/data.name'),
            /** @throws \Throwable */
            static fn (): mixed => $store->boolean('/data.age'),
            /** @throws \Throwable */
            static fn (): mixed => $store->date('/data.name'),
            /** @throws \Throwable */
            static fn (): mixed => $store->date('/data.age'),
            /** @throws \Throwable */
            static fn (): mixed => $store->enum('/data.name', StoreSuit::class),
        ] as $read) {
            try {
                $read();
                static::fail('The value was accepted.');
            } catch (InvalidStateValue $exception) {
                static::assertStringContainsString('must be', $exception->getMessage());
            }
        }
    }

    /** @throws \Throwable */
    public function testFilledAndBlank(): void
    {
        $store = $this->store();

        static::assertTrue($store->filled('/data.name'));
        static::assertTrue($store->filled('/data.zero'));
        static::assertTrue($store->blank('/data.empty'));
        static::assertTrue($store->blank('/data.list'));
        static::assertTrue($store->blank('/data.missing'));
    }

    /** @throws \Throwable */
    public function testRelativePathsResolveAgainstTheContainer(): void
    {
        $view = $this->store()->within(StatePath::absolute('data'));

        static::assertSame('Ada', $view->string('name'));
        static::assertSame(5, $view->get('../other'));
        static::assertTrue($view->has('.'));
    }

    /** @throws \Throwable */
    public function testViewsShareTheirWrites(): void
    {
        $store = $this->store();
        $store->within(StatePath::absolute('data'))->set('name', 'Grace');

        static::assertSame('Grace', $store->string('/data.name'));
        static::assertSame('Grace', $store->tree()->get(StatePath::absolute('data.name')));
    }
}
