<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\Operation;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OperationTest extends TestCase
{
    /** @throws \Throwable */
    public function testTheBuiltInOperations(): void
    {
        static::assertTrue(Operation::create()->isCreate());
        static::assertTrue(Operation::edit()->isEdit());
        static::assertTrue(Operation::view()->isView());
        static::assertFalse(Operation::view()->isEdit());
        static::assertTrue(Operation::edit()->equals(new Operation('edit')));
        static::assertFalse(Operation::edit()->equals(Operation::view()));
    }

    /** @throws \Throwable */
    public function testACustomOperation(): void
    {
        $custom = new Operation('clone-me');

        static::assertSame('clone-me', $custom->value);
        static::assertFalse($custom->isCreate());
    }

    /** @return iterable<string, array{string}> */
    public static function invalidNames(): iterable
    {
        yield 'empty' => [''];
        yield 'upper case' => ['Edit'];
        yield 'space' => ['my op'];
        yield 'markup' => ['<b>'];
        yield 'leading digit' => ['1st'];
    }

    /** @throws \InvalidArgumentException */
    #[DataProvider('invalidNames')]
    public function testInvalidNamesAreRefused(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Operation($name);
    }

    /** @throws \Throwable */
    public function testTheSchemaCarriesItsOperation(): void
    {
        static::assertNull(Schema::make()->toDefinition()->operation);
        static::assertSame('edit', Schema::make()->operation(Operation::edit())->toDefinition()->operation?->value);
    }
}
