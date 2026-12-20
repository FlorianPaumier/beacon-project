<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Testing;

use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Testing\UI\AssertsSchemas;
use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use PHPUnit\Framework\AssertionFailedError;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** @internal */
abstract class SchemaTestCase extends KernelTestCase
{
    use AssertsSchemas;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /** @throws \Throwable */
    protected function schema(): SchemaDefinition
    {
        return Schema::make()
            ->components([
                Section::make('Billing')->key('billing')->schema([
                    Group::make()->key('address')->schema([Section::make('City <b>')->key('city')]),
                    Section::make('Secret')->key('secret')->hidden(),
                    Section::make('Admin only')->key('admin')->visible(
                        static fn (string $role): bool => 'admin' === $role
                    ),
                ]),
                Section::make('Gone')
                    ->key('gone')
                    ->hidden()
                    ->schema([Section::make('Inner')->key('inner')]),
            ])
            ->toDefinition();
    }

    /** @throws \Throwable */
    protected function expectFailure(\Closure $assertion, string $message): void
    {
        try {
            $assertion();
        } catch (AssertionFailedError $failure) {
            static::assertStringContainsString($message, $failure->getMessage());

            return;
        }

        static::fail('The assertion passed, expected: '.$message);
    }
}
