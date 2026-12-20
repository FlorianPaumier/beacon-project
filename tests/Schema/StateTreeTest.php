<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use PHPUnit\Framework\TestCase;

final class StateTreeTest extends TestCase
{
    /** @throws \Throwable */
    public function testReadsNestedValues(): void
    {
        $tree = new StateTree(['data' => ['price' => 10, 'note' => null]]);

        static::assertSame(10, $tree->get(StatePath::absolute('data.price')));
        static::assertTrue($tree->has(StatePath::absolute('data.note')));
        static::assertNull($tree->get(StatePath::absolute('data.note'), 'fallback'));
        static::assertFalse($tree->has(StatePath::absolute('data.missing')));
        static::assertSame('fallback', $tree->get(StatePath::absolute('data.missing.deeper'), 'fallback'));
        static::assertSame(['data' => ['price' => 10, 'note' => null]], $tree->get(StatePath::root()));
    }

    /** @throws \Throwable */
    public function testWritesReturnACopy(): void
    {
        $tree = new StateTree(['a' => 1]);
        $changed = $tree->with(StatePath::absolute('b.c'), 2)->with(StatePath::absolute('a.x'), 3);

        static::assertSame(['a' => 1], $tree->toArray());
        static::assertSame(['a' => ['x' => 3], 'b' => ['c' => 2]], $changed->toArray());
    }

    /** @throws \Throwable */
    public function testRemovesAPathAndKeepsParents(): void
    {
        $tree = new StateTree(['a' => ['b' => 1, 'c' => 2]]);

        static::assertSame(['a' => ['c' => 2]], $tree->without(StatePath::absolute('a.b'))->toArray());
        static::assertSame($tree->toArray(), $tree->without(StatePath::absolute('x.y'))->toArray());
        static::assertSame([], $tree->without(StatePath::root())->toArray());
    }

    /** @throws \Throwable */
    public function testReplacingTheRootNeedsAnArray(): void
    {
        static::assertSame(
            ['a' => 1],
            new StateTree()->with(StatePath::root(), ['a' => 1])
                ->toArray()
        );

        $this->expectException(\InvalidArgumentException::class);

        new StateTree()->with(StatePath::root(), 'scalar');
    }

    /** @throws \Throwable */
    public function testARelativePathIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new StateTree()->get(StatePath::parse('price'));
    }
}
