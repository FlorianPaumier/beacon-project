<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StatePathTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> */
    public static function resolutions(): iterable
    {
        yield 'absolute' => ['/data.price', 'data.address', 'data.price'];
        yield 'absolute root' => ['/', 'data', ''];
        yield 'one level up' => ['../subtotal', 'data.address', 'data.subtotal'];
        yield 'two levels up' => ['../../x', 'a.b.c', 'a.x'];
        yield 'up to the root' => ['../x', 'data', 'x'];
        yield 'parent only' => ['../', 'data.address', 'data'];
        yield 'empty is the container' => ['', 'data.address', 'data.address'];
        yield 'dot is the container' => ['.', 'data.address', 'data.address'];
        yield 'name' => ['price', 'data', 'data.price'];
        yield 'dotted name' => ['a.b', 'data', 'data.a.b'];
        yield 'name in the root' => ['price', '', 'price'];
    }

    /** @throws \Throwable */
    #[DataProvider('resolutions')]
    public function testResolvesAgainstAContainer(string $input, string $container, string $expected): void
    {
        $resolved = StatePath::parse($input)->resolve(StatePath::absolute($container));

        static::assertTrue($resolved->isAbsolute);
        static::assertSame($expected, $resolved->value);
    }

    /** @throws \Throwable */
    public function testClimbingAboveTheRootThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        StatePath::parse('../../x')->resolve(StatePath::absolute('data'));
    }

    /** @throws \Throwable */
    public function testTheContainerMustBeAbsolute(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        StatePath::parse('x')->resolve(StatePath::parse('data'));
    }

    /** @return iterable<string, array{string}> */
    public static function rejected(): iterable
    {
        yield 'space' => ['a b'];
        yield 'bracket' => ['a[0]'];
        yield 'empty segment' => ['a..b'];
        yield 'trailing dot' => ['a.'];
        yield 'leading dot' => ['./a'];
        yield 'backslash' => ['a\\b'];
        yield 'slash inside' => ['a/b'];
        yield 'bare parent' => ['..'];
        yield 'markup' => ['<b>'];
        yield 'newline at the end' => ["a\n"];
        yield 'absolute with space' => ['/a b'];
        yield 'dot after up' => ['../.'];
    }

    /** @throws \Throwable */
    #[DataProvider('rejected')]
    public function testRejectsInsteadOfStripping(string $input): void
    {
        $this->expectException(\InvalidArgumentException::class);

        StatePath::parse($input);
    }

    /** @throws \Throwable */
    public function testSegmentsAndEquality(): void
    {
        static::assertSame(['data', 'price'], StatePath::absolute('data.price')->segments());
        static::assertSame([], StatePath::root()->segments());
        static::assertTrue(StatePath::parse('/a.b')->equals(StatePath::absolute('a.b')));
        static::assertFalse(StatePath::parse('a.b')->equals(StatePath::absolute('a.b')));
        static::assertFalse(StatePath::parse('../a')->equals(StatePath::parse('a')));
    }
}
