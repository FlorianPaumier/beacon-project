<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\Domain\Width;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Modal;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class ModalOptionsTest extends DefinitionTestCase
{
    use InteractsWithLiveComponents;

    /** @throws \Throwable */
    public function testDefaultsKeepTodaysBehaviour(): void
    {
        $definition = Modal::make('m')->toDefinition();

        static::assertNull($definition->description);
        static::assertNull($definition->width);
        static::assertFalse($definition->alert);
        static::assertTrue($definition->closeButton);
        static::assertTrue($definition->closeByClickingAway);
        static::assertTrue($definition->closeByEscaping);
    }

    /** @throws \Throwable */
    public function testBuilderFillsTheDefinition(): void
    {
        $definition = Modal::make('m')
            ->description('Sure?')
            ->width('lg')
            ->alert()
            ->closeButton(false)
            ->closeByClickingAway(false)
            ->closeByEscaping(false)
            ->toDefinition();

        static::assertEquals(Label::literal('Sure?'), $definition->description);
        static::assertSame(Width::Large, $definition->width);
        static::assertTrue($definition->alert);
        static::assertFalse($definition->closeButton);
        static::assertFalse($definition->closeByClickingAway);
        static::assertFalse($definition->closeByEscaping);
    }

    /** @throws \Throwable */
    public function testRenderedModalCarriesTheOptionsAsProps(): void
    {
        $html = $this->render(
            Modal::make('m')
                ->heading('H')
                ->label('Open')
                ->description('Careful')
                ->width(Width::Small)
                ->alert()
                ->closeButton(false)
                ->toDefinition()
        );

        static::assertStringContainsString('&quot;description&quot;:&quot;Careful&quot;', $html);
        static::assertStringContainsString('&quot;width&quot;:&quot;sm&quot;', $html);
        static::assertStringContainsString('&quot;alert&quot;:true', $html);
        static::assertStringContainsString('&quot;closeButton&quot;:false', $html);
    }

    /** @throws \Throwable */
    public function testClosuresAreEvaluatedWithTheContext(): void
    {
        $context = EvaluationContext::empty()->withNamed('name', 'Ada');
        $definition = Modal::make('m')
            ->label('Open')
            ->description(static fn (string $name): string => 'For '.$name)
            ->width(static fn (): Width => Width::Large)
            ->alert(static fn (string $name): bool => 'Ada' === $name)
            ->toDefinition();

        $html = $this->render($definition, $context);

        static::assertStringContainsString('For Ada', $html);
        static::assertStringContainsString('&quot;width&quot;:&quot;lg&quot;', $html);
        static::assertStringContainsString('&quot;alert&quot;:true', $html);
    }

    /** @throws \Throwable */
    public function testWrongValuesNameTheComponent(): void
    {
        $this->assertRenderFails(
            Modal::make('m')
                ->width(static fn (): string => 'huge')
                ->toDefinition(),
            InvalidDefinitionValue::class,
            'Modal "m": "width"'
        );
        $this->assertRenderFails(
            Modal::make('m')
                ->closeButton(static fn (): string => 'no')
                ->toDefinition(),
            InvalidDefinitionValue::class,
            'Modal "m": "closeButton" must be a bool'
        );
    }

    /** @throws \Throwable */
    public function testOpenDialogIsDescribedAndSized(): void
    {
        $modal = $this->createLiveComponent('BeaconAdmin:Modal', [
            'name' => 'edit',
            'title' => 'Edit',
            'description' => 'Pick one',
            'width' => 'xl',
            'template' => 'panel.html.twig',
        ]);
        $html = (string) $modal->call('show')->render();

        static::assertStringContainsString('role="dialog"', $html);
        static::assertStringContainsString('aria-describedby="bk-modal-edit-description"', $html);
        static::assertStringContainsString('id="bk-modal-edit-description"', $html);
        static::assertStringContainsString('>Pick one</p>', $html);
        static::assertStringContainsString('data-bk-width="xl"', $html);
        static::assertStringContainsString('aria-label="Close"', $html);
    }

    /** @throws \Throwable */
    public function testAlertDialogHasTheAlertRole(): void
    {
        $modal = $this->createLiveComponent('BeaconAdmin:Modal', [
            'name' => 'del',
            'title' => 'Delete?',
            'alert' => true,
        ]);

        static::assertStringContainsString('role="alertdialog"', (string) $modal->call('show')->render());
    }

    /** @throws \Throwable */
    public function testWithoutCloseButtonTheServerCloseStaysReachableByEscape(): void
    {
        $modal = $this->createLiveComponent('BeaconAdmin:Modal', [
            'name' => 'del',
            'title' => 'Delete?',
            'closeButton' => false,
        ]);
        $html = (string) $modal->call('show')->render();

        static::assertStringNotContainsString('aria-label="Close"', $html);
        static::assertStringContainsString('hidden data-bk-close', $html);
    }

    /** @throws \Throwable */
    public function testCloseOptionsReachTheController(): void
    {
        $html = (string) $this->createLiveComponent('BeaconAdmin:Modal', [
            'name' => 'a',
            'title' => 'A',
            'closeByEscaping' => false,
            'closeByClickingAway' => false,
        ])
            ->call('show')
            ->render();

        static::assertStringContainsString('close-by-escaping-value="false"', $html);
        static::assertStringContainsString('close-by-clicking-away-value="false"', $html);

        $default = (string) $this->createLiveComponent('BeaconAdmin:Modal', ['name' => 'a', 'title' => 'A'])
            ->call('show')
            ->render();
        static::assertStringContainsString('close-by-escaping-value="true"', $default);
    }

    /** @throws \Throwable */
    public function testForgedWidthAndNameNeverReachMarkup(): void
    {
        $modal = $this->createLiveComponent('BeaconAdmin:Modal', [
            'name' => 'a"><i>',
            'title' => 'A',
            'description' => 'd',
            'width' => '"><b>',
        ]);
        $html = (string) $modal->call('show')->render();

        static::assertStringNotContainsString('data-bk-width', $html);
        static::assertStringNotContainsString('<i>', $html);
        static::assertStringNotContainsString('<b>', $html);
        static::assertStringContainsString('aria-describedby="bk-modal-a-i-description"', $html);
    }
}
