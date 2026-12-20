<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\Domain\Size;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Badge;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Button;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Modal;
use Devgeek\BeaconAdmin\Tests\Support\DangerButton;
use PHPUnit\Framework\TestCase;

final class BuilderDefinitionTest extends TestCase
{
    /** @throws \Throwable */
    public function testButtonDefaults(): void
    {
        $definition = Button::make('save')->toDefinition();

        static::assertSame('save', $definition->name);
        static::assertNull($definition->key);
        static::assertNull($definition->label);
        static::assertSame(Color::Primary, $definition->color);
        static::assertSame(Size::Medium, $definition->size);
        static::assertNull($definition->url);
        static::assertFalse($definition->outlined);
        static::assertFalse($definition->disabled);
    }

    /** @throws \Throwable */
    public function testButtonSettersFillTheDefinition(): void
    {
        $definition = Button::make('save')
            ->key('save-key')
            ->label('Save')
            ->color('danger')
            ->size('sm')
            ->url('/save')
            ->outlined()
            ->disabled()
            ->toDefinition();

        static::assertSame('save-key', $definition->key?->value);
        static::assertEquals(Label::literal('Save'), $definition->label);
        static::assertSame(Color::Danger, $definition->color);
        static::assertSame(Size::Small, $definition->size);
        static::assertSame('/save', $definition->url);
        static::assertTrue($definition->outlined);
        static::assertTrue($definition->disabled);
    }

    /** @throws \Throwable */
    public function testClosuresReachTheDefinitionUntouched(): void
    {
        $closure = static fn (): bool => true;

        static::assertSame($closure, Button::make('a')->outlined($closure)->toDefinition()->outlined);
        static::assertSame($closure, Button::make('a')->disabled($closure)->toDefinition()->disabled);
        static::assertSame($closure, Badge::make('a')->color($closure)->toDefinition()->color);
        static::assertSame($closure, Modal::make('a')->slideOver($closure)->toDefinition()->slideOver);
    }

    /** @throws \Throwable */
    public function testBadgeAndModalDefinitions(): void
    {
        $badge = Badge::make('state')->label('Paid')->color(Color::Success)->toDefinition();
        static::assertSame('state', $badge->name);
        static::assertEquals(Label::literal('Paid'), $badge->label);
        static::assertSame(Color::Success, $badge->color);

        $modal = Modal::make('confirm')
            ->heading('Sure?')
            ->label('Open')
            ->slideOver()
            ->template('confirm.html.twig', ['id' => 4])
            ->toDefinition();

        static::assertEquals(Label::literal('Sure?'), $modal->heading);
        static::assertEquals(Label::literal('Open'), $modal->label);
        static::assertTrue($modal->slideOver);
        static::assertSame('confirm.html.twig', $modal->template);
        static::assertSame(['id' => 4], $modal->templateContext);
    }

    /** @throws \Throwable */
    public function testBuildersAreSubclassable(): void
    {
        static::assertSame(Color::Danger, DangerButton::make('x')->toDefinition()->color);
        static::assertSame(Color::Success, DangerButton::make('x')->color('success')->toDefinition()->color);
    }

    /** @throws \Throwable */
    public function testUnknownSizeIsRefused(): void
    {
        $this->expectException(\ValueError::class);

        Button::make('a')->size('huge');
    }

    /** @throws \InvalidArgumentException */
    public function testModalTemplateContextRefusesNonScalars(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('"user" must be a scalar or null, got stdClass');

        Modal::make('m')->template('x.html.twig', ['ok' => 1, 'user' => new \stdClass()]);
    }

    /** @throws \InvalidArgumentException */
    public function testModalTemplateContextRefusesArrays(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Modal::make('m')->template('x.html.twig', ['list' => [1]]);
    }
}
