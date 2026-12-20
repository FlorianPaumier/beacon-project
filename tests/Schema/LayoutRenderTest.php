<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\Breakpoint;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Fieldset;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Flex;
use Devgeek\BeaconAdmin\Schema\UI\Builder\FusedGroup;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Grid;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

// @mago-expect lint:too-many-methods
final class LayoutRenderTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testGridColumnsAreInlineBreakpointProperties(): void
    {
        $html = $this->render(Grid::make(['default' => 1, 'md' => 2, 'xl' => 4])->key('g')->toDefinition());

        static::assertStringContainsString('--bk-columns: 1; --bk-columns-md: 2; --bk-columns-xl: 4', $html);
        static::assertStringContainsString('bk-cols', $html);
    }

    /** @throws \Throwable */
    public function testAPlacedChildIsWrappedInACell(): void
    {
        $html = $this->render(
            Grid::make(['default' => 1, 'lg' => 3])
                ->key('g')
                ->schema([
                    Section::make('Details')
                        ->key('details')
                        ->columnSpan(['lg' => 2])
                        ->columnStart(1)
                        ->columnOrder(['md' => 2]),
                    Section::make('Meta')->key('meta'),
                    Section::make('Wide')->key('wide')->columnSpanFull(),
                ])
                ->toDefinition()
        );

        static::assertStringContainsString(
            '<div class="bk-cell" style="--bk-span-lg: 2; --bk-start: 1; --bk-order-md: 2">',
            $html
        );
        static::assertStringContainsString('class="bk-cell bk-cell--full"', $html);
        static::assertSame(2, substr_count($html, needle: 'class="bk-cell'));
    }

    /** @throws \Throwable */
    public function testAHiddenPlacedChildLeavesNoCell(): void
    {
        $html = $this->render(
            Grid::make()
                ->key('g')
                ->schema([Section::make('A')->key('a')->columnSpan(2)->hidden()])
                ->toDefinition()
        );

        static::assertStringNotContainsString('bk-cell', $html);
    }

    /** @throws \Throwable */
    public function testFlexWrapsEveryChildAndRespectsGrow(): void
    {
        $html = $this->render(
            Flex::make([
                Section::make('Main')->key('main'),
                Section::make('Aside')->key('aside')->grow(false),
            ])
                ->key('f')
                ->from(Breakpoint::Medium)
                ->toDefinition()
        );

        static::assertStringContainsString('class="bk-component bk-flex bk-flex--from-md"', $html);
        static::assertSame(2, substr_count($html, needle: 'class="bk-flex-item'));
        static::assertSame(1, substr_count($html, needle: 'bk-flex-item--fixed'));
        static::assertStringContainsString('id="bk-f.aside"', $html);
    }

    /** @throws \Throwable */
    public function testFieldsetHasALegendTwoColumnsAndARequiredMark(): void
    {
        $html = $this->render(
            Fieldset::make('Address <b>')
                ->key('addr')
                ->required()
                ->schema([Group::make()->key('inner')])
                ->toDefinition()
        );

        static::assertStringContainsString('<fieldset class="bk-component bk-fieldset" id="bk-addr">', $html);
        static::assertStringContainsString(
            '<legend>Address &lt;b&gt;<span class="bk-required" aria-hidden="true">*</span></legend>',
            $html
        );
        static::assertStringContainsString('--bk-columns: 1; --bk-columns-lg: 2', $html);
        static::assertStringContainsString('id="bk-addr.inner"', $html);
    }

    /** @throws \Throwable */
    public function testFieldsetWithoutBorderOrLabel(): void
    {
        $html = $this->render(Fieldset::make()->key('a')->bordered(false)->toDefinition());

        static::assertStringContainsString('bk-fieldset--plain', $html);
        static::assertStringNotContainsString('<legend>', $html);
        static::assertStringNotContainsString('bk-required', $html);
    }

    /** @throws \Throwable */
    public function testFusedGroupSharesOneLabelAndHelpText(): void
    {
        $html = $this->render(
            FusedGroup::make([Group::make()->key('amount'), Group::make()->key('currency')])
                ->key('price')
                ->label('Price')
                ->helperText('Excl. VAT')
                ->toDefinition()
        );

        static::assertStringContainsString(
            '<fieldset class="bk-component bk-fused" id="bk-price" aria-describedby="bk-price-help">',
            $html
        );
        static::assertStringContainsString('<legend>Price</legend>', $html);
        static::assertStringContainsString('<p class="bk-muted" id="bk-price-help">Excl. VAT</p>', $html);
        static::assertStringContainsString('--bk-columns: 2', $html);
    }

    /** @throws \Throwable */
    public function testFusedGroupWithoutHelpHasNoDescription(): void
    {
        $html = $this->render(FusedGroup::make()->key('p')->columns(3)->toDefinition());

        static::assertStringNotContainsString('aria-describedby', $html);
        static::assertStringContainsString('--bk-columns: 3', $html);
    }

    /** @throws \Throwable */
    public function testHiddenLayoutsRenderNothing(): void
    {
        foreach ([Fieldset::make(), Flex::make(), FusedGroup::make()] as $builder) {
            static::assertSame('', $this->render($builder->key('x')->hidden()->toDefinition()));
        }
    }

    /** @throws \Throwable */
    public function testLayoutLabelClosuresUseTheContext(): void
    {
        $html = $this->render(
            Fieldset::make(static fn (string $who): string => 'For '.$who)->key('f')->toDefinition(),
            EvaluationContext::empty()->withNamed('who', 'Ada')
        );

        static::assertStringContainsString('<legend>For Ada</legend>', $html);
    }

    /** @throws \Throwable */
    public function testRequiredMustBeABool(): void
    {
        $this->assertRenderFails(
            Fieldset::make('A')
                ->key('f')
                ->required(static fn (): string => 'yes')
                ->toDefinition(),
            InvalidDefinitionValue::class,
            'Fieldset "f": "required" must be a bool'
        );
    }

    /** @throws \Throwable */
    public function testTheSchemaCarriesTheRevealController(): void
    {
        $html = $this->render(Schema::make()->components([])->toDefinition());

        static::assertMatchesRegularExpression('#<div class="bk-schema" data-controller="[^"]*schema"#', $html);
    }
}
