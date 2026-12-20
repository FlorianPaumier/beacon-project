<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Flex;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Grid;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Tab;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Tabs;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Shared\Domain\Alignment;
use Devgeek\BeaconAdmin\Shared\Domain\Width;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

final class LayoutOptionsTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testContainerBreakpointsBecomeContainerProperties(): void
    {
        $html = $this->render(Grid::make(['default' => 1, '@md' => 2, '@xl' => 4])->key('g')->toDefinition());

        static::assertStringContainsString('--bk-columns: 1; --bk-columns-c-md: 2; --bk-columns-c-xl: 4', $html);
        static::assertStringContainsString('<div class="bk-container">', $html);
        static::assertStringContainsString('bk-cols--container', $html);
        static::assertStringNotContainsString(
            'bk-container',
            $this->render(Grid::make(2)->key('plain')->toDefinition())
        );
    }

    /** @throws \Throwable */
    public function testContainerBreakpointsRulesAreStrict(): void
    {
        foreach ([['sm' => 1, '@md' => 2], ['@nope' => 2], ['@md' => 0]] as $columns) {
            try {
                ResponsiveValue::columns($columns, containers: true);
                static::fail('Expected an exception.');
            } catch (\InvalidArgumentException) {
                static::addToAssertionCount(1);
            }
        }

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Unknown breakpoint "@md"');

        Group::make()->columns(['@md' => 2]);
    }

    /** @throws \Throwable */
    public function testAlignmentAndWidthMarkTheCell(): void
    {
        $html = $this->render(
            Grid::make(2)
                ->key('g')
                ->schema([
                    Group::make()->key('a')->alignCenter()->width(Width::Large),
                    Group::make()->key('b')->alignment(static fn (): Alignment => Alignment::End),
                    Group::make()->key('c'),
                ])
                ->toDefinition()
        );

        static::assertStringContainsString('class="bk-cell bk-align-center bk-width-lg"', $html);
        static::assertStringContainsString('class="bk-cell bk-align-end"', $html);
        static::assertSame(2, substr_count($html, needle: 'class="bk-cell'));
    }

    /** @throws \Throwable */
    public function testAlignmentAndWidthMarkFlexItems(): void
    {
        $html = $this->render(
            Flex::make([Group::make()->key('a')->alignStart()->width('xl')])->key('f')->toDefinition()
        );

        static::assertStringContainsString('class="bk-flex-item bk-align-start bk-width-xl"', $html);
    }

    /** @throws \Throwable */
    public function testAnUnknownAlignmentFromAClosureIsRefused(): void
    {
        $this->expectException(\Throwable::class);

        $this->render(
            Grid::make(1)
                ->key('g')
                ->schema([Group::make()->key('a')->alignment(static fn (): string => 'diagonal')])
                ->toDefinition()
        );
    }

    /** @throws \Throwable */
    public function testTabsPanelsInheritTheGridColumns(): void
    {
        $html = $this->render(
            Grid::make(['default' => 1, 'md' => 2])
                ->key('g')
                ->schema([
                    Tabs::make()->key('t')->tabs([Tab::make('A')->key('a')->schema([Text::make('x')->key('x')])]),
                ])
                ->toDefinition()
        );

        static::assertStringContainsString('bk-grid bk-cols" style="--bk-columns: 1; --bk-columns-md: 2"', $html);
    }
}
