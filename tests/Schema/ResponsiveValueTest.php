<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\Breakpoint;
use Devgeek\BeaconAdmin\Schema\Domain\GridPlacement;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Schema\Domain\SectionStyle;
use Devgeek\BeaconAdmin\Schema\UI\Render\PlacementStyle;
use PHPUnit\Framework\TestCase;

final class ResponsiveValueTest extends TestCase
{
    /** @throws \Throwable */
    public function testBreakpointsGrowWithTheirWidth(): void
    {
        $widths = array_map(static fn (Breakpoint $breakpoint): int => $breakpoint->minWidth(), Breakpoint::cases());
        $sorted = $widths;
        sort($sorted);

        static::assertSame($sorted, $widths);
        static::assertSame(1024, Breakpoint::Large->minWidth());
    }

    /** @throws \Throwable */
    public function testValuesAreSortedNarrowestFirst(): void
    {
        $value = new ResponsiveValue(['xl' => 4, 'default' => 1, 'md' => 2]);

        static::assertSame(['default' => 1, 'md' => 2, 'xl' => 4], $value->values);
        static::assertSame(2, $value->for(Breakpoint::Medium));
        static::assertNull($value->for(Breakpoint::Large));
    }

    /** @throws \Throwable */
    public function testAtFallsBackToTheNearestNarrowerValue(): void
    {
        $value = new ResponsiveValue(['default' => 1, 'md' => 2]);

        static::assertSame(1, $value->at(Breakpoint::Small));
        static::assertSame(2, $value->at(Breakpoint::Large));
        static::assertNull(new ResponsiveValue(['md' => 2])->at(Breakpoint::Default));
    }

    /** @throws \Throwable */
    public function testAPlainColumnCountMeansOneBelowLarge(): void
    {
        static::assertSame(['default' => 1, 'lg' => 2], ResponsiveValue::columns(2)->values);
        static::assertSame(['default' => 1], ResponsiveValue::columns(1)->values);
        static::assertSame(['default' => 1, 'sm' => 2], ResponsiveValue::columns(['default' => 1, 'sm' => 2])->values);
        static::assertSame(['default' => 3], ResponsiveValue::of(3)->values);
        static::assertTrue(new ResponsiveValue()->isEmpty());
    }

    /** @throws \Throwable */
    public function testRejectsUnknownBreakpointsAndSmallValues(): void
    {
        foreach ([
            /** @throws \Throwable */
            static fn (): mixed => new ResponsiveValue(['huge' => 1]),
            /** @throws \Throwable */
            static fn (): mixed => new ResponsiveValue(['md' => 0]),
            /** @throws \Throwable */
            static fn (): mixed => ResponsiveValue::columns(0),
            /** @throws \Throwable */
            static fn (): mixed => ResponsiveValue::of(-1, minimum: 0),
        ] as $build) {
            try {
                $build();
                static::fail('The value was accepted.');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        static::assertSame(['default' => 0], ResponsiveValue::of(0, minimum: 0)->values);
    }

    /** @throws \Throwable */
    public function testPlacementKnowsWhetherItNeedsACell(): void
    {
        static::assertFalse(new GridPlacement()->isPlaced());
        static::assertTrue(new GridPlacement(full: true)->isPlaced());
        static::assertTrue(new GridPlacement(span: ResponsiveValue::of(2))->isPlaced());
        static::assertTrue(new GridPlacement(order: ResponsiveValue::of(0, minimum: 0))->isPlaced());
        static::assertFalse(new GridPlacement(grow: false)->isPlaced());
    }

    /** @throws \Throwable */
    public function testStyleHoldsOnlyPropertiesAndNumbers(): void
    {
        static::assertSame('--bk-columns: 1; --bk-columns-lg: 3', PlacementStyle::responsive(
            'columns',
            ResponsiveValue::columns(3)
        ));
        static::assertSame('', PlacementStyle::cell(new GridPlacement()));
        static::assertSame(
            '--bk-span-lg: 2; --bk-start: 1; --bk-order-md: 0',
            PlacementStyle::cell(new GridPlacement(
                span: ResponsiveValue::of(['lg' => 2]),
                start: ResponsiveValue::of(1),
                order: ResponsiveValue::of(['md' => 0], minimum: 0)
            ))
        );
    }

    /** @throws \Throwable */
    public function testSectionStyleListsItsModifiers(): void
    {
        static::assertSame([], new SectionStyle()->modifiers());
        static::assertSame(['compact', 'secondary'], new SectionStyle(compact: true, secondary: true)->modifiers());
    }
}
