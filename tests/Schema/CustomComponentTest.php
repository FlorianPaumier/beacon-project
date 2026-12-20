<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ViewDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Schema\UI\Builder\View;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Tests\Support\BareComponent;
use Devgeek\BeaconAdmin\Tests\Support\Chart;
use Devgeek\BeaconAdmin\Tests\Support\ChartDefinition;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

final class CustomComponentTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testACustomBuilderCompilesToItsOwnDefinition(): void
    {
        $chart = Chart::make('sales')
            ->heading('Sales')
            ->hidden()
            ->childComponents([Text::make('x')->key('x')])
            ->childComponents([Text::make('f')->key('f')], ChildSlot::Footer);
        $definition = $chart->toDefinition();

        static::assertInstanceOf(ChartDefinition::class, $definition);
        static::assertSame('sales', $definition->key()->value);
        static::assertSame('Sales', $definition->heading);
        static::assertTrue($definition->visibility()->hidden);
        static::assertCount(1, $definition->slots()->default);
        static::assertCount(1, $definition->slots()->footer);
    }

    /** @throws \Throwable */
    public function testTheFallbackKeyIsUsedWhenNoKeyIsSetAndThePrefixOtherwise(): void
    {
        $definition = Schema::make()
            ->components([Group::make()->key('g'), BareComponent::make()])
            ->toDefinition();

        static::assertSame('component-1', ($definition->components[1] ?? null)?->key()->value);
        static::assertSame('component', BareComponent::make()->toDefinition()->key()->value);
    }

    /** @throws \Throwable */
    public function testTheHostRendererRendersTheTemplateWithValuesAndSlots(): void
    {
        $html = $this->render(
            Chart::make('sales')
                ->heading(static fn (string $period): string => 'Sales '.$period)
                ->childComponents([Text::make('Body')->key('body')])
                ->childComponents([Text::make('Foot')->key('foot')], ChildSlot::Footer)
                ->toDefinition(),
            EvaluationContext::empty()->withNamed('period', 'Q1')
        );

        static::assertStringContainsString('<div class="chart" id="bk-sales">', $html);
        static::assertStringContainsString('<h3>Sales Q1</h3>', $html);
        static::assertStringContainsString('id="bk-sales.body"', $html);
        static::assertMatchesRegularExpression('#<footer><span[^>]*id="bk-sales.foot"#', $html);
    }

    /** @throws \Throwable */
    public function testValuesAreEscapedAndSlotsAreNotDoubleEscaped(): void
    {
        $html = $this->render(
            Chart::make('c')
                ->heading('<script>alert(1)</script>')
                ->childComponents([Text::make('<i>x</i>')->key('t')])
                ->toDefinition()
        );

        static::assertStringNotContainsString('<script>', $html);
        static::assertStringContainsString('&lt;script&gt;', $html);
        static::assertStringContainsString('<span class="bk-component bk-text"', $html);
        static::assertStringContainsString('&lt;i&gt;x&lt;/i&gt;', $html);
        static::assertStringNotContainsString('&amp;lt;', $html);
    }

    /** @throws \Throwable */
    public function testAHiddenCustomComponentIsNotEvaluated(): void
    {
        /** @throws \LogicException */
        $boom = static function (): never {
            throw new \LogicException('evaluated');
        };

        static::assertSame('', $this->render(Chart::make('c')->heading($boom)->hidden()->toDefinition()));
    }

    /** @throws \Throwable */
    public function testACustomComponentIsFoundInsideASchema(): void
    {
        $html = $this->render(
            Schema::make()
                ->components([Group::make()->key('g')->schema([Chart::make('c')->heading('H')])])
                ->toDefinition()
        );

        static::assertStringContainsString('id="bk-g.c"', $html);
    }

    /** @throws \Throwable */
    public function testAViewRendersATemplateWithEvaluatedData(): void
    {
        $view = View::make('view.html.twig', ['title' => '<b>T</b>', 'count' => static fn (int $n): int => $n + 1])
            ->key('v')
            ->schema([Text::make('child')->key('child')]);
        $definition = $view->toDefinition();
        $html = $this->render($definition, EvaluationContext::empty()->withNamed('n', 41));

        static::assertInstanceOf(ViewDefinition::class, $definition);
        static::assertSame('view.html.twig', $view->getTemplate());
        static::assertArrayHasKey('title', $view->getData());
        static::assertStringContainsString('<div id="bk-v" data-key="v">&lt;b&gt;T&lt;/b&gt;|42', $html);
        static::assertStringContainsString('id="bk-v.child"', $html);
        static::assertSame('view', View::make('view.html.twig')->toDefinition()->key()->value);
    }

    /** @throws \Throwable */
    public function testAHiddenViewRendersNothing(): void
    {
        static::assertSame('', $this->render(View::make('view.html.twig')->key('v')->hidden()->toDefinition()));
    }

    /** @throws \Throwable */
    public function testAViewNeedsATemplate(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        View::make('')->toDefinition();
    }
}
