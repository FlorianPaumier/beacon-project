<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Application\BuildSchema;
use Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey;
use Devgeek\BeaconAdmin\Schema\Domain\PlacedComponent;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Tests\Support\Keys;
use Devgeek\BeaconAdmin\Tests\Support\StateInput;
use PHPUnit\Framework\TestCase;

final class BuildSchemaTest extends TestCase
{
    /** @throws \Throwable */
    public function testBuildsTheDefinitionTheLocatorAndTheDeclarations(): void
    {
        $definition = Schema::make()
            ->statePath('data')
            ->components([
                StateInput::make('name')->default('Ada'),
                Group::make()->key('extra')->schema([StateInput::make('note')]),
            ])
            ->toDefinition();
        $built = new BuildSchema()(static fn (): SchemaDefinition => $definition);

        static::assertCount(2, $built->definition->components);
        static::assertSame('name', $built->locator->find('name')?->key()->value);
        static::assertSame('note', $built->locator->find('extra.note')?->key()->value);
        static::assertSame(
            ['/data.name' => 'name', '/data.note' => 'extra.note'],
            $this->declared($built->declarations)
        );
    }

    /** @throws \Throwable */
    public function testClosuresStayUnresolved(): void
    {
        $calls = 0;
        $definition = Schema::make()
            ->components([
                StateInput::make('name')->hidden(static function () use (&$calls): bool {
                    ++$calls;

                    return true;
                }),
            ])
            ->toDefinition();
        $built = new BuildSchema()(static fn (): SchemaDefinition => $definition);

        static::assertNotNull($built->locator->find('name'));
        static::assertSame(0, $calls);
    }

    /** @throws \Throwable */
    public function testDuplicateKeysAreRefused(): void
    {
        $definition = Keys::unchecked([
            StateInput::make('name'),
            Group::make()->key('name'),
        ]);

        $this->expectException(DuplicateComponentKey::class);
        new BuildSchema()(static fn (): SchemaDefinition => $definition);
    }

    /** @throws \Throwable */
    public function testEveryBuildRunsTheFactoryAgain(): void
    {
        $definition = Schema::make()
            ->components([StateInput::make('name')])
            ->toDefinition();
        $calls = 0;
        $factory = static function () use (&$calls, $definition): SchemaDefinition {
            ++$calls;

            return $definition;
        };
        $build = new BuildSchema();

        $build($factory);
        $built = $build($factory);

        static::assertSame(2, $calls);
        static::assertCount(
            1,
            $built->locator->findWhere(static fn (PlacedComponent $placed): bool => 'name' === $placed->path->value)
        );
    }

    /**
     * @param list<\Devgeek\BeaconAdmin\Schema\Domain\StateDeclaration> $declarations
     *
     * @return array<string, string>
     */
    private function declared(array $declarations): array
    {
        $result = [];

        foreach ($declarations as $declaration) {
            $result['/'.$declaration->path->value] = $declaration->component->value;
        }

        return $result;
    }
}
