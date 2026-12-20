<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Button;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

// @mago-expect lint:too-many-methods
final class ButtonExtrasTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testDefinitionCarriesTooltipAndBadge(): void
    {
        $definition = Button::make('inbox')
            ->tooltip('Open')
            ->badge(3)
            ->badgeColor('danger')
            ->badgeTooltip('Unread')
            ->toDefinition();

        static::assertEquals(Label::literal('Open'), $definition->tooltip);
        static::assertSame(3, $definition->badge);
        static::assertSame(Color::Danger, $definition->badgeColor);
        static::assertEquals(Label::literal('Unread'), $definition->badgeTooltip);
        static::assertNull(Button::make('plain')->toDefinition()->tooltip);
        static::assertNull(Button::make('plain')->toDefinition()->badge);
    }

    /** @throws \Throwable */
    public function testTooltipIsLinkedToTheButton(): void
    {
        $html = $this->render(Button::make('save')->label('Save')->tooltip('Saves the record')->toDefinition());

        static::assertStringContainsString('role="tooltip"', $html);
        static::assertStringContainsString('Saves the record', $html);
        static::assertStringContainsString('id="bk-button-save-tooltip"', $html);
        static::assertStringContainsString('aria-describedby="bk-button-save-tooltip"', $html);
        static::assertStringContainsString('bk-has-tooltip', $html);
        static::assertStringNotContainsString('tabindex="0"', $html);
    }

    /** @throws \Throwable */
    public function testDisabledButtonWithTooltipStaysFocusable(): void
    {
        $html = $this->render(
            Button::make('save')
                ->label('Save')
                ->tooltip('Not allowed')
                ->url('/x')
                ->disabled()
                ->toDefinition()
        );

        static::assertStringContainsString('tabindex="0" aria-describedby="bk-button-save-tooltip"', $html);
        static::assertStringContainsString('aria-disabled="true"', $html);
        static::assertStringNotContainsString('href=', $html);
    }

    /** @throws \Throwable */
    public function testNoTooltipMeansNoWrapper(): void
    {
        $html = $this->render(
            Button::make('save')
                ->label('Save')
                ->tooltip(static fn (): string => '')
                ->toDefinition()
        );

        static::assertStringNotContainsString('role="tooltip"', $html);
        static::assertStringNotContainsString('bk-has-tooltip', $html);
    }

    /** @throws \Throwable */
    public function testBadgeShowsANumberOrAText(): void
    {
        $number = $this->render(Button::make('inbox')->label('Inbox')->badge(0)->toDefinition());
        static::assertStringContainsString('bk-badge bk-color-primary', $number);
        static::assertStringContainsString('>0</span>', $number);

        $text = $this->render(
            Button::make('inbox')
                ->label('Inbox')
                ->color('info')
                ->badge('New')
                ->badgeColor('danger')
                ->badgeTooltip('Unread')
                ->toDefinition()
        );
        static::assertStringContainsString('bk-badge bk-color-danger', $text);
        static::assertStringContainsString('>New</span>', $text);
        static::assertStringContainsString('title="Unread"', $text);
    }

    /** @throws \Throwable */
    public function testBadgeFollowsTheButtonColorByDefaultAndIsEscaped(): void
    {
        $html = $this->render(Button::make('b')->label('B')->color('success')->badge('<b>1</b>')->toDefinition());

        static::assertStringContainsString('bk-badge bk-color-success', $html);
        static::assertStringNotContainsString('<b>1</b>', $html);
    }

    /** @throws \Throwable */
    public function testBlankOrNullBadgeIsOmitted(): void
    {
        static::assertStringNotContainsString(
            'bk-badge',
            $this->render(
                Button::make('b')
                    ->label('B')
                    ->badge(static fn (): null => null)
                    ->toDefinition()
            )
        );
        static::assertStringNotContainsString(
            'bk-badge',
            $this->render(Button::make('b')->label('B')->badge('')->toDefinition())
        );
    }

    /** @throws \Throwable */
    public function testClosuresSeeTheContext(): void
    {
        $context = EvaluationContext::empty()->withNamed('count', 7);
        $definition = Button::make('b')
            ->label('B')
            ->badge(static fn (int $count): int => $count)
            ->tooltip(static fn (int $count): string => $count.' unread')
            ->toDefinition();

        $html = $this->render($definition, $context);

        static::assertStringContainsString('>7</span>', $html);
        static::assertStringContainsString('7 unread', $html);
    }

    /** @throws \Throwable */
    public function testWrongBadgeTypeNamesTheComponent(): void
    {
        $this->assertRenderFails(
            Button::make('b')
                ->badge(static fn (): float => 1.5)
                ->toDefinition(),
            InvalidDefinitionValue::class,
            'Button "b": "badge" must be a Label, a string, a number or null, got float.'
        );
    }

    /** @throws \Throwable */
    public function testWrongBadgeColorIsRefused(): void
    {
        $this->assertRenderFails(
            Button::make('b')
                ->badge(1)
                ->badgeColor(static fn (): string => 'mauve')
                ->toDefinition(),
            InvalidDefinitionValue::class,
            'Button "b": "badgeColor"'
        );
    }

    /** @throws \Throwable */
    public function testIdIsDerivedSafelyFromTheKeyOrName(): void
    {
        $html = $this->render(Button::make('a b"c')->tooltip('t')->toDefinition());

        static::assertStringContainsString('id="bk-button-a-b-c"', $html);
    }
}
