<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\GridDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\GroupDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Grid;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Tests\Support\Keys;
use PHPUnit\Framework\TestCase;

final class LayoutBuilderTest extends TestCase
{
    /** @throws \Throwable */
    public function testSchemaDerivesFallbackKeysFromTypeAndPosition(): void
    {
        $definition = Schema::make()
            ->components([
                Section::make('A'),
                Grid::make(),
                Section::make('B')->key('b'),
                Group::make(),
            ])
            ->toDefinition();

        static::assertSame(['section-0', 'grid-1', 'b', 'group-3'], Keys::of($definition->components));
    }

    /** @throws \Throwable */
    public function testPositionsRunAcrossSlots(): void
    {
        $definition = Section::make()
            ->schema([Group::make()])
            ->afterHeader([Group::make()])
            ->footer([Group::make()])
            ->toDefinition();

        static::assertSame(['group-0'], Keys::of($definition->slots()->get(ChildSlot::Default)));
        static::assertSame(['group-1'], Keys::of($definition->slots()->get(ChildSlot::Header)));
        static::assertSame(['group-2'], Keys::of($definition->slots()->get(ChildSlot::Footer)));
    }

    /** @throws \Throwable */
    public function testSchemaDefaultsAndOverrides(): void
    {
        $schema = Schema::make();
        static::assertSame(2, $schema->getHeadingLevel());
        static::assertNull($schema->getStatePath());

        $definition = $schema->headingLevel(3)->statePath('data')->toDefinition();

        static::assertSame(3, $definition->headingLevel->value);
        static::assertSame('data', $definition->statePath?->value);
        static::assertSame([], $definition->components);
    }

    /** @throws \Throwable */
    public function testGridAndGroupCompile(): void
    {
        $grid = Grid::make(3)
            ->key('layout')
            ->visible(false)
            ->schema([Group::make()->key('inner')])
            ->toDefinition();

        static::assertInstanceOf(GridDefinition::class, $grid);
        static::assertSame(['default' => 1, 'lg' => 3], $grid->columns->values);
        static::assertFalse($grid->visibility()->visible);

        static::assertSame(['inner'], Keys::of($grid->slots()->default));

        $group = Group::make()->statePath('address')->toDefinition();
        static::assertInstanceOf(GroupDefinition::class, $group);
        static::assertSame('address', $group->statePath()?->value);
    }

    /** @throws \Throwable */
    public function testFallbackKeyOfALoneBuilderIsItsType(): void
    {
        static::assertSame('grid', Grid::make()->toDefinition()->key()->value);
        static::assertSame('group', Group::make()->toDefinition()->key()->value);
    }

    /** @throws \Throwable */
    public function testColumnsMustBePositive(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Grid::make(0);
    }

    /** @throws \Throwable */
    public function testBadStatePathIsRejectedWhenCompiling(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Group::make()->statePath('a b')->toDefinition();
    }
}
