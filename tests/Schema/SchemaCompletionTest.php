<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey;
use Devgeek\BeaconAdmin\Schema\Domain\HoldsState;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Callout;
use Devgeek\BeaconAdmin\Schema\UI\Builder\EmptyState;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Fieldset;
use Devgeek\BeaconAdmin\Schema\UI\Builder\FusedGroup;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Icon;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Tab;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Tabs;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;
use Devgeek\BeaconAdmin\Tests\Support\StateInput;

/** The last items of the schema phase 1 pages: icons, disabled tabs, container columns and the key check. */
final class SchemaCompletionTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testIconsAreDrawnInCalloutsEmptyStatesTabsAndTheIconComponent(): void
    {
        static::assertStringContainsString(
            '<svg',
            $this->render(Icon::make('heroicons:check')->key('i')->toDefinition())
        );
        static::assertMatchesRegularExpression(
            '#bk-callout-icon">.*<svg#s',
            $this->render(Callout::make('Heads up')->key('c')->icon('heroicons:check')->toDefinition())
        );
        static::assertMatchesRegularExpression(
            '#bk-empty-icon">.*<svg#s',
            $this->render(EmptyState::make('Nothing')->key('e')->icon('heroicons:plus')->toDefinition())
        );
        static::assertStringNotContainsString(
            'bk-callout-icon',
            $this->render(Callout::make('Plain')->key('p')->toDefinition())
        );

        $tabs = $this->render(
            Tabs::make()
                ->key('t')
                ->tabs([Tab::make('One')->key('one')->icon('heroicons:pencil'), Tab::make('Two')->key('two')])
                ->toDefinition()
        );
        static::assertSame(1, substr_count($tabs, needle: 'bk-tab-icon'));
        static::assertMatchesRegularExpression('#bk-tab-icon">.*<svg.*</span>One#s', $tabs);
    }

    /** @throws \Throwable */
    public function testAnInvalidIconNameIsRefusedWhereItIsSet(): void
    {
        foreach ([
/** @throws \InvalidArgumentException */ static fn (): Callout => Callout::make('x')->icon('"><script>'),
/** @throws \InvalidArgumentException */ static fn (): EmptyState => EmptyState::make('x')->icon('nocolon'),
/** @throws \InvalidArgumentException */ static fn (): Tab => Tab::make('x')->icon('A:b'),
        ] as $make) {
            try {
                $make();
                static::fail('Expected an exception.');
            } catch (\InvalidArgumentException $exception) {
                static::assertStringContainsString('Invalid icon name', $exception->getMessage());
            }
        }
    }

    /** @throws \Throwable */
    public function testADisabledTabDisablesOnlyItsPanelAndDisabledTabsDisableEverything(): void
    {
        $html = $this->render(
            Tabs::make()
                ->key('t')
                ->tabs([
                    Tab::make('One')
                        ->key('one')
                        ->disabled()
                        ->schema([Text::make('a')->key('a')]),
                    Tab::make('Two')->key('two')->schema([Text::make('b')->key('b')]),
                ])
                ->toDefinition()
        );

        static::assertSame(1, substr_count($html, needle: 'bk-conditional--disabled'));
        static::assertMatchesRegularExpression(
            '#id="bk-t.one"[^>]*><fieldset class="bk-conditional bk-conditional--disabled" disabled>#',
            $html
        );

        $whole = $this->render(
            Group::make()
                ->key('g')
                ->schema([Tabs::make()
                    ->key('w')
                    ->disabled(static fn (): bool => true)
                    ->tabs([Tab::make('One')->key('one')])])
                ->toDefinition()
        );
        static::assertStringContainsString('bk-conditional--disabled', $whole);
        static::assertStringNotContainsString(
            'bk-conditional--disabled',
            $this->render(
                Group::make()
                    ->key('g')
                    ->schema([Tabs::make()->key('n')->tabs([Tab::make('One')->key('one')])])
                    ->toDefinition()
            )
        );
    }

    /** @throws \Throwable */
    public function testContainerColumnsOnSectionFieldsetAndFusedGroup(): void
    {
        $columns = ['default' => 1, '@md' => 2];
        $section = $this->render(
            Section::make('S')
                ->key('s')
                ->columns($columns)
                ->schema([Text::make('a')->key('a')])
                ->toDefinition()
        );
        $fieldset = $this->render(
            Fieldset::make('F')
                ->key('f')
                ->columns($columns)
                ->schema([Text::make('a')->key('a')])
                ->toDefinition()
        );
        $fused = $this->render(
            FusedGroup::make([Group::make()->key('x'), Group::make()->key('y')])
                ->key('u')
                ->columns($columns)
                ->toDefinition()
        );

        foreach ([$section, $fieldset, $fused] as $html) {
            static::assertStringContainsString('<div class="bk-container">', $html);
            static::assertStringContainsString('bk-cols--container', $html);
            static::assertStringContainsString('--bk-columns-c-md: 2', $html);
        }

        static::assertStringNotContainsString(
            'bk-container',
            $this->render(
                Section::make('S')
                    ->key('s')
                    ->columns(2)
                    ->schema([Text::make('a')->key('a')])
                    ->toDefinition()
            )
        );
        static::assertStringNotContainsString(
            'bk-container',
            $this->render(Fieldset::make('F')->key('f')->toDefinition())
        );
        static::assertStringNotContainsString(
            'bk-container',
            $this->render(FusedGroup::make([Group::make()->key('x')])->key('u')->toDefinition())
        );
    }

    /** @throws \Throwable */
    public function testTheSchemaBuilderRefusesDuplicateKeys(): void
    {
        $this->expectException(DuplicateComponentKey::class);
        $this->expectExceptionMessageIsOrContains('share the key "a"');

        Schema::make()
            ->components([Text::make('x')->key('a'), Text::make('y')->key('a')])
            ->toDefinition();
    }

    /** @throws \Throwable */
    public function testTheSchemaBuilderAcceptsUniqueKeys(): void
    {
        static::assertCount(
            2,
            Schema::make()
                ->components([Text::make('x')->key('a'), Text::make('y')->key('b')])
                ->toDefinition()
                ->components
        );
    }

    /** @throws \Throwable */
    public function testBuildersCanKeepAHiddenValue(): void
    {
        $kept = StateInput::make('a')->dehydratedWhenHidden()->toDefinition();
        $dropped = StateInput::make('a')->toDefinition();

        static::assertInstanceOf(HoldsState::class, $kept);
        static::assertInstanceOf(HoldsState::class, $dropped);
        static::assertTrue($kept->statePolicy()->dehydratedWhenHidden);
        static::assertFalse($dropped->statePolicy()->dehydratedWhenHidden);
    }
}
