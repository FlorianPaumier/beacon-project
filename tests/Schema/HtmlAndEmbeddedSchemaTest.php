<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\EmbeddedSchemaDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\EmbeddedSchema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Html;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

final class HtmlAndEmbeddedSchemaTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testHtmlKeepsSafeMarkup(): void
    {
        $html = $this->render(Html::make('<p>Hello <strong>you</strong></p>')->key('h')->toDefinition());

        static::assertStringContainsString('<p>Hello <strong>you</strong></p>', $html);
        static::assertStringContainsString('id="bk-h"', $html);
    }

    /** @throws \Throwable */
    public function testHtmlIsSanitized(): void
    {
        $html = $this->render(
            Html::make(
                '<p onclick="x()">a</p><script>alert(1)</script><img src="x" onerror="y()"><a href="javascript:alert(2)">l</a><style>p{}</style>'
            )->key('h')->toDefinition()
        );

        static::assertStringNotContainsString('<script', $html);
        static::assertStringNotContainsString('onclick', $html);
        static::assertStringNotContainsString('onerror', $html);
        static::assertStringNotContainsString('javascript:', $html);
        static::assertStringNotContainsString('<style', $html);
        static::assertStringContainsString('<p>a</p>', $html);
    }

    /** @throws \Throwable */
    public function testAClosureResultIsSanitizedToo(): void
    {
        $html = $this->render(
            Html::make(static fn (string $who): string => '<b>'.$who.'</b><script>x</script>')->key(
                'h'
            )->toDefinition(),
            EvaluationContext::empty()->withNamed('who', 'Ada')
        );

        static::assertStringContainsString('<b>Ada</b>', $html);
        static::assertStringNotContainsString('<script', $html);
    }

    /** @throws \Throwable */
    public function testHiddenOrEmptyHtmlRendersNothingAndIsNotEvaluated(): void
    {
        /** @throws \LogicException */
        $boom = static function (): never {
            throw new \LogicException('evaluated');
        };

        static::assertSame('', $this->render(Html::make($boom)->key('h')->hidden()->toDefinition()));
        static::assertSame('', $this->render(Html::make('<script>x</script>')->key('h')->toDefinition()));
        $this->assertRenderFails(
            Html::make(static fn (): int => 3)->key('h')->toDefinition(),
            InvalidDefinitionValue::class,
            'Html "h": "content"'
        );
    }

    /** @throws \Throwable */
    public function testAnEmbeddedSchemaPutsItsComponentsUnderItsName(): void
    {
        $sidebar = Schema::make()
            ->components([Text::make('Side')->key('title')])
            ->statePath('sidebar');
        $definition = EmbeddedSchema::make('side', $sidebar)->toDefinition();
        $html = $this->render(
            Schema::make()
                ->components([EmbeddedSchema::make('side', $sidebar)])
                ->toDefinition()
        );

        static::assertInstanceOf(EmbeddedSchemaDefinition::class, $definition);
        static::assertSame('side', $definition->key()->value);
        static::assertSame('sidebar', $definition->statePath()?->value);
        static::assertCount(1, $definition->slots()->default);
        static::assertStringContainsString('id="bk-side.title"', $html);
        static::assertStringContainsString('>Side<', $html);
    }

    /** @throws \Throwable */
    public function testAnEmbeddedSchemaNeedsAValidName(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        EmbeddedSchema::make('not valid.', Schema::make());
    }

    /** @throws \Throwable */
    public function testAHiddenEmbeddedSchemaRendersNothing(): void
    {
        static::assertSame(
            '',
            $this->render(
                EmbeddedSchema::make('e', Schema::make()->components([Text::make('x')]))
                    ->hidden()
                    ->toDefinition()
            )
        );
    }

    /** @throws \Throwable */
    public function testChildSchemasInheritTheColumnsOfTheirGridUnlessTheyHaveTheirOwn(): void
    {
        $inner = Schema::make()->components([Text::make('t')->key('t')]);
        $html = $this->render(
            \Devgeek\BeaconAdmin\Schema\UI\Builder\Grid::make(['default' => 1, 'md' => 3])
                ->key('g')
                ->schema([
                    Group::make()->key('inherits')->schema([Text::make('a')->key('a')]),
                    Group::make()
                        ->key('own')
                        ->columns(1)
                        ->schema([Text::make('b')->key('b')]),
                    EmbeddedSchema::make('emb', $inner),
                    EmbeddedSchema::make('emb2', $inner)->columns(2),
                ])
                ->toDefinition()
        );

        static::assertMatchesRegularExpression(
            '#class="bk-component bk-group bk-cols" id="bk-g.inherits" style="--bk-columns: 1; --bk-columns-md: 3"#',
            $html
        );
        static::assertStringContainsString('class="bk-component bk-group" id="bk-g.own"', $html);
        static::assertMatchesRegularExpression('#id="bk-g.emb" style="--bk-columns: 1; --bk-columns-md: 3"#', $html);
        static::assertMatchesRegularExpression('#id="bk-g.emb2" style="--bk-columns: 1; --bk-columns-lg: 2"#', $html);
    }
}
