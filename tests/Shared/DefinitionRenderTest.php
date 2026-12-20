<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Badge;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Button;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Modal;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

final class DefinitionRenderTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testButtonRenders(): void
    {
        $html = $this->render(
            Button::make('go')
                ->label('Go')
                ->color('danger')
                ->size('sm')
                ->outlined()
                ->toDefinition()
        );

        static::assertStringContainsString('<button', $html);
        static::assertStringContainsString('bk-btn bk-color-danger bk-size-sm bk-outlined', $html);
        static::assertStringContainsString('>Go</button>', $html);
    }

    /** @throws \Throwable */
    public function testLinkButtonAndDisabledState(): void
    {
        $html = $this->render(Button::make('go')->url('/x')->toDefinition());
        static::assertStringContainsString('href="/x"', $html);

        $html = $this->render(Button::make('go')->url('/x')->disabled()->toDefinition());
        static::assertStringNotContainsString('href=', $html);
        static::assertStringContainsString('aria-disabled="true"', $html);
    }

    /** @throws \Throwable */
    public function testBadgeRenders(): void
    {
        $html = $this->render(Badge::make('state')->label('Paid')->color('success')->toDefinition());

        static::assertStringContainsString('bk-badge bk-color-success', $html);
        static::assertStringContainsString('>Paid</span>', $html);
    }

    /** @throws \Throwable */
    public function testModalRendersItsOpeningButton(): void
    {
        $html = $this->render(Modal::make('confirm')->heading('Sure?')->label('Open')->slideOver()->toDefinition());

        static::assertStringContainsString('>Open</button>', $html);
        static::assertStringContainsString('BeaconAdmin:Modal', $html);
    }

    /** @throws \Throwable */
    public function testClosuresAreEvaluatedWithTheContext(): void
    {
        $context = EvaluationContext::empty()->withNamed('name', 'Ada')->withNamed('mood', 'late');
        $definition = Button::make('hi')
            ->label(static fn (string $name): string => 'Hello '.$name)
            ->color(static fn (string $mood): string => 'late' === $mood ? 'warning' : 'success')
            ->disabled(static fn (string $mood): bool => 'late' === $mood)
            ->toDefinition();

        $html = $this->render($definition, $context);

        static::assertStringContainsString('Hello Ada', $html);
        static::assertStringContainsString('bk-color-warning', $html);
        static::assertStringContainsString(' disabled', $html);
    }

    /** @throws \Throwable */
    public function testClosureMayReturnALabel(): void
    {
        $html = $this->render(
            Badge::make('b')
                ->label(static fn (): Label => Label::trans('some.key'))
                ->toDefinition()
        );

        static::assertStringContainsString('>some.key</span>', $html);
    }
}
