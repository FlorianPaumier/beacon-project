<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\Domain\DuplicateComponentKey;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\SectionDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\Visibility;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Grid;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Button;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\ButtonLeaf;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;
use Devgeek\BeaconAdmin\Tests\Support\Keys;

final class SchemaRenderTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testNestedTreeRendersWithHeadingsIdsAndAButton(): void
    {
        $button = new ButtonLeaf(Button::make('save')->label('Save')->toDefinition(), 'save');
        $schema = new SchemaDefinition([
            new SectionDefinition(
                key: new ComponentKey('billing'),
                heading: Label::literal('Billing'),
                slots: new ChildSlots(default: [
                    new SectionDefinition(
                        key: new ComponentKey('card'),
                        heading: Label::literal('Card'),
                        slots: new ChildSlots(default: [$button])
                    ),
                ])
            ),
            Grid::make(2)
                ->key('layout')
                ->schema([Group::make()->key('g')->schema([Section::make('Deep')->key('deep')])])
                ->toDefinition(),
        ]);

        $html = $this->render($schema);

        static::assertStringContainsString('class="bk-schema"', $html);
        static::assertMatchesRegularExpression('#<h2[^>]*>Billing</h2>#', $html);
        static::assertMatchesRegularExpression('#<h3[^>]*>Card</h3>#', $html);
        static::assertMatchesRegularExpression('#<h2[^>]*>Deep</h2>#', $html);
        static::assertStringContainsString('id="bk-billing"', $html);
        static::assertStringContainsString('id="bk-billing.card"', $html);
        static::assertStringContainsString('id="bk-billing.card.save"', $html);
        static::assertStringContainsString('id="bk-layout"', $html);
        static::assertStringContainsString('id="bk-layout.g"', $html);
        static::assertStringContainsString('id="bk-layout.g.deep"', $html);
        static::assertStringContainsString('--bk-columns: 1; --bk-columns-lg: 2', $html);
        static::assertStringContainsString('bk-btn', $html);
        static::assertStringContainsString('>Save</button>', $html);
    }

    /** @throws \Throwable */
    public function testHeadingsStopAtLevelSixThenUseAParagraph(): void
    {
        $inner = Section::make('L7')->key('l7');
        $tree = $inner;

        foreach (['l6', 'l5', 'l4', 'l3', 'l2'] as $key) {
            $tree = Section::make(strtoupper($key))->key($key)->schema([$tree]);
        }

        $html = $this->render(Schema::make()->components([$tree])->toDefinition());

        static::assertMatchesRegularExpression('#<h2[^>]*>L2</h2>#', $html);
        static::assertMatchesRegularExpression('#<h6[^>]*>L6</h6>#', $html);
        static::assertMatchesRegularExpression('#<p[^>]*>L7</p>#', $html);

        $custom = $this->render(
            Schema::make()
                ->headingLevel(4)
                ->components([Section::make('X')->key('x')])
                ->toDefinition()
        );
        static::assertMatchesRegularExpression('#<h4[^>]*>X</h4>#', $custom);
    }

    /** @throws \Throwable */
    public function testSectionWithoutHeadingKeepsTheLevel(): void
    {
        $html = $this->render(
            Schema::make()
                ->components([
                    Section::make()->key('a')->schema([Section::make('Inner')->key('b')]),
                ])
                ->toDefinition()
        );

        static::assertMatchesRegularExpression('#<h2[^>]*>Inner</h2>#', $html);
    }

    /** @throws \Throwable */
    public function testHiddenSubtreeIsNotEvaluated(): void
    {
        /** @throws \LogicException */
        $boom = static function (): never {
            throw new \LogicException('evaluated');
        };

        $html = $this->render(
            Schema::make()
                ->components([
                    Section::make($boom)
                        ->key('gone')
                        ->hidden()
                        ->schema([Section::make($boom)->key('inner')]),
                    Group::make()
                        ->key('invisible')
                        ->visible(false)
                        ->schema([Section::make($boom)->key('inner')]),
                    Section::make('Shown')->key('shown'),
                ])
                ->toDefinition()
        );

        static::assertStringContainsString('Shown', $html);
        static::assertStringNotContainsString('bk-gone', $html);
        static::assertStringNotContainsString('bk-invisible', $html);
    }

    /** @throws \Throwable */
    public function testClosureVisibilityUsesTheContext(): void
    {
        $schema = Schema::make()
            ->components([
                Section::make('Admin')->key('admin')->visible(static fn (string $role): bool => 'admin' === $role),
            ])
            ->toDefinition();

        static::assertStringContainsString('Admin', $this->render($schema, EvaluationContext::empty()->withNamed(
            'role',
            'admin'
        )));
        static::assertStringNotContainsString('Admin', $this->render($schema, EvaluationContext::empty()->withNamed(
            'role',
            'guest'
        )));
    }

    /** @throws \Throwable */
    public function testDuplicateKeysThrow(): void
    {
        $schema = Keys::unchecked([Section::make('A')->key('same'), Group::make()->key('same')]);

        $this->expectException(DuplicateComponentKey::class);

        $this->render($schema);
    }

    /** @throws \Throwable */
    public function testHeadingIsEscaped(): void
    {
        $html = $this->render(
            Schema::make()
                ->components([Section::make('<script>alert(1)</script>')->key('x')])
                ->toDefinition()
        );

        static::assertStringNotContainsString('<script>', $html);
        static::assertStringContainsString('&lt;script&gt;', $html);
    }

    /** @throws \Throwable */
    public function testHeadingClosureReceivesTheContext(): void
    {
        $schema = Schema::make()
            ->components([
                Section::make(static fn (string $userName): string => 'Hello '.$userName)->key('hi'),
            ])
            ->toDefinition();

        $html = $this->render($schema, EvaluationContext::empty()->withNamed('userName', 'Ada'));

        static::assertMatchesRegularExpression('#<h2[^>]*>Hello Ada</h2>#', $html);
    }

    /** @throws \Throwable */
    public function testWrongVisibilityTypeIsRefused(): void
    {
        $schema = new SchemaDefinition([
            new SectionDefinition(
                key: new ComponentKey('a'),
                visibility: new Visibility(hidden: static fn (): string => 'yes')
            ),
        ]);

        $this->assertRenderFails($schema, InvalidDefinitionValue::class, 'Section "a": "hidden" must be a bool');
    }

    /** @throws \Throwable */
    public function testHeaderAndFooterSlotsFollowTheBody(): void
    {
        $html = $this->render(
            Section::make('S')
                ->key('s')
                ->schema([Group::make()->key('body')])
                ->afterHeader([Group::make()->key('head')])
                ->footer([Group::make()->key('foot')])
                ->toDefinition()
        );

        $head = strpos($html, needle: 'id="bk-s.head"');
        $body = strpos($html, needle: 'id="bk-s.body"');
        $foot = strpos($html, needle: 'id="bk-s.foot"');

        static::assertIsInt($head);
        static::assertIsInt($body);
        static::assertIsInt($foot);
        static::assertLessThan($body, $head);
        static::assertLessThan($foot, $body);
    }
}
