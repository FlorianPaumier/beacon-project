<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\CalloutStatus;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Callout;
use Devgeek\BeaconAdmin\Schema\UI\Builder\EmptyState;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

final class CalloutRenderTest extends DefinitionTestCase
{
    private const string XSS = '<script>alert(1)</script>';

    /** @throws \Throwable */
    public function testCalloutRendersStatusHeadingDescriptionControlsAndFooter(): void
    {
        $html = $this->render(
            Callout::make('Trial ends')
                ->key('trial')
                ->description('Upgrade now')
                ->status(CalloutStatus::Warning)
                ->controls([Text::make('Dismiss')->key('dismiss')])
                ->footer([Text::make('Fine print')->key('fine')])
                ->toDefinition()
        );

        static::assertStringContainsString('bk-color-warning', $html);
        static::assertStringContainsString('id="bk-trial"', $html);
        static::assertStringContainsString('<h3>Trial ends</h3>', $html);
        static::assertStringContainsString('<p>Upgrade now</p>', $html);
        static::assertMatchesRegularExpression('#bk-callout-controls">.*id="bk-trial.dismiss"#s', $html);
        static::assertMatchesRegularExpression('#bk-callout-footer">.*Fine print#s', $html);
    }

    /** @throws \Throwable */
    public function testACustomCalloutColorReplacesTheStatusColor(): void
    {
        $html = $this->render(
            Callout::make('x')->key('c')->status(CalloutStatus::Danger)->color('gray')->toDefinition()
        );

        static::assertStringContainsString('bk-color-gray', $html);
        static::assertStringNotContainsString('bk-color-danger', $html);
    }

    /** @throws \Throwable */
    public function testCalloutValuesAreEscapedAndClosuresUseTheContext(): void
    {
        $html = $this->render(
            Callout::make(static fn (string $who): string => $who)
                ->key('c')
                ->description(self::XSS)
                ->status(static fn (): string => 'success')
                ->toDefinition(),
            EvaluationContext::empty()->withNamed('who', '<b>Ada</b>')
        );

        static::assertStringNotContainsString('<script>', $html);
        static::assertStringContainsString('&lt;script&gt;', $html);
        static::assertStringNotContainsString('<b>Ada</b>', $html);
        static::assertStringContainsString('&lt;b&gt;Ada&lt;/b&gt;', $html);
        static::assertStringContainsString('bk-color-success', $html);
    }

    /** @throws \Throwable */
    public function testAHiddenCalloutIsNotEvaluated(): void
    {
        /** @throws \LogicException */
        $boom = static function (): never {
            throw new \LogicException('evaluated');
        };

        static::assertSame('', $this->render(Callout::make($boom)->key('c')->hidden()->toDefinition()));
    }

    /** @throws \Throwable */
    public function testACalloutRefusesAnUnknownStatus(): void
    {
        $this->assertRenderFails(
            Callout::make('x')
                ->key('c')
                ->status(static fn (): string => 'meh')
                ->toDefinition(),
            InvalidDefinitionValue::class,
            'Callout "c": "status"'
        );
    }

    /** @throws \Throwable */
    public function testEmptyStateRendersHeadingDescriptionAndFooter(): void
    {
        $html = $this->render(
            EmptyState::make('No projects')
                ->key('none')
                ->description('Create one')
                ->compact()
                ->contained(false)
                ->footer([Text::make('Go')->key('go')])
                ->toDefinition()
        );

        static::assertStringContainsString('<h3>No projects</h3>', $html);
        static::assertStringContainsString('Create one', $html);
        static::assertStringContainsString('bk-empty-compact', $html);
        static::assertStringContainsString('bk-empty-plain', $html);
        static::assertStringContainsString('id="bk-none.go"', $html);
    }

    /** @throws \Throwable */
    public function testEmptyStateEscapesAndRequiresAHeading(): void
    {
        $html = $this->render(EmptyState::make(self::XSS)->key('e')->description(self::XSS)->toDefinition());

        static::assertStringNotContainsString('<script>', $html);
        static::assertStringContainsString('&lt;script&gt;', $html);
        $this->assertRenderFails(
            EmptyState::make('')->key('blank')->toDefinition(),
            InvalidDefinitionValue::class,
            'Empty state "blank": "heading"'
        );
        $this->assertRenderFails(
            EmptyState::make(static fn (): null => null)->key('nil')->toDefinition(),
            InvalidDefinitionValue::class,
            'Empty state "nil": "heading"'
        );
        static::assertSame('', $this->render(EmptyState::make('x')->key('gone')->visible(false)->toDefinition()));
    }
}
