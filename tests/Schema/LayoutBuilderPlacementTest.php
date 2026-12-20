<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\Breakpoint;
use Devgeek\BeaconAdmin\Schema\Domain\FieldsetDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\FlexDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\FusedGroupDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\GridDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\Placeable;
use Devgeek\BeaconAdmin\Schema\Domain\SectionDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Fieldset;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Flex;
use Devgeek\BeaconAdmin\Schema\UI\Builder\FusedGroup;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Grid;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Tests\Support\Keys;
use PHPUnit\Framework\TestCase;

final class LayoutBuilderPlacementTest extends TestCase
{
    /** @throws \Throwable */
    public function testGridTakesABreakpointArray(): void
    {
        $grid = Grid::make(['default' => 1, 'md' => 2, 'xl' => 4])->toDefinition();
        static::assertInstanceOf(GridDefinition::class, $grid);

        static::assertSame(['default' => 1, 'md' => 2, 'xl' => 4], $grid->columns->values);
    }

    /** @throws \Throwable */
    public function testPlacementDefaultsToNone(): void
    {
        $placement = Section::make()->getPlacement();

        static::assertFalse($placement->isPlaced());
        static::assertTrue($placement->grow);
    }

    /** @throws \Throwable */
    public function testEveryLayoutCanBePlaced(): void
    {
        foreach ([
            Grid::make(),
            Group::make(),
            Section::make(),
            Fieldset::make(),
            Flex::make(),
            FusedGroup::make(),
        ] as $builder) {
            $definition = $builder->columnSpan(['lg' => 2])
                ->columnStart(2)
                ->columnOrder(['md' => 0])
                ->grow(false)
                ->toDefinition();

            static::assertInstanceOf(Placeable::class, $definition);
            $placement = $definition->placement();
            static::assertSame(['lg' => 2], $placement->span->values);
            static::assertSame(['default' => 2], $placement->start->values);
            static::assertSame(['md' => 0], $placement->order->values);
            static::assertFalse($placement->grow);
            static::assertFalse($placement->full);
        }
    }

    /** @throws \Throwable */
    public function testSpanFullAndSpanReplaceEachOther(): void
    {
        $full = Section::make()->columnSpan(2)->columnSpanFull();
        static::assertTrue($full->getPlacement()->full);

        static::assertFalse($full->columnSpan(3)->getPlacement()->full);
    }

    /** @throws \Throwable */
    public function testPlacementRejectsBadNumbers(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Section::make()->columnSpan(0);
    }

    /** @throws \Throwable */
    public function testFieldsetCompiles(): void
    {
        $default = Fieldset::make('Address')->toDefinition();

        static::assertInstanceOf(FieldsetDefinition::class, $default);
        static::assertEquals(Label::literal('Address'), $default->label);
        static::assertTrue($default->bordered);
        static::assertSame(['default' => 1, 'lg' => 2], $default->resolvedColumns()->values);
        static::assertSame('fieldset', $default->key()->value);

        $custom = Fieldset::make()
            ->key('f')
            ->columns(3)
            ->bordered(false)
            ->required()
            ->schema([Group::make()->key('inner')])
            ->toDefinition();

        static::assertInstanceOf(FieldsetDefinition::class, $custom);
        static::assertSame(['default' => 1, 'lg' => 3], $custom->resolvedColumns()->values);
        static::assertFalse($custom->bordered);
        static::assertTrue($custom->required);
        static::assertSame(['inner'], Keys::of($custom->slots()->default));
    }

    /** @throws \Throwable */
    public function testFlexCompiles(): void
    {
        $flex = Flex::make([Group::make()->key('a'), Group::make()->key('b')])->from(
            Breakpoint::Medium
        )->toDefinition();

        static::assertInstanceOf(FlexDefinition::class, $flex);
        static::assertSame(Breakpoint::Medium, $flex->from);
        static::assertSame(['a', 'b'], Keys::of($flex->slots()->default));
        static::assertSame(Breakpoint::Default, Flex::make()->getFrom());
    }

    /** @throws \Throwable */
    public function testFusedGroupCompiles(): void
    {
        $group = FusedGroup::make([Group::make()->key('a')])
            ->label('Price')
            ->helperText(Label::trans('vat'))
            ->columns(2)
            ->toDefinition();

        static::assertInstanceOf(FusedGroupDefinition::class, $group);
        static::assertEquals(Label::literal('Price'), $group->label);
        static::assertEquals(Label::trans('vat'), $group->helperText);
        static::assertSame(['default' => 2], $group->columns?->values);
        $empty = FusedGroup::make()->toDefinition();
        static::assertInstanceOf(FusedGroupDefinition::class, $empty);
        static::assertNull($empty->columns);
    }

    /** @throws \Throwable */
    public function testSectionOptionsCompile(): void
    {
        $section = Section::make('S')
            ->key('s')
            ->aside()
            ->persistCollapsed()
            ->compact()
            ->contained()
            ->divided()
            ->secondary()
            ->toDefinition();
        static::assertInstanceOf(SectionDefinition::class, $section);

        static::assertTrue($section->aside);
        static::assertTrue($section->persistCollapsed);
        static::assertSame(['compact', 'contained', 'divided', 'secondary'], $section->style->modifiers());
    }

    /** @throws \Throwable */
    public function testPersistingNeedsAnExplicitKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('explicit key()');

        Section::make('Advanced')->collapsible()->persistCollapsed()->toDefinition();
    }
}
