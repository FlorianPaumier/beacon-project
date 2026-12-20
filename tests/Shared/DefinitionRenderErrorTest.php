<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\UI\Builder\Badge;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Button;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Modal;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;
use Devgeek\BeaconAdmin\Tests\Support\Note;

final class DefinitionRenderErrorTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testWrongReturnTypeNamesTheComponent(): void
    {
        $definition = Button::make('save')
            ->key('save-key')
            ->label(static fn (): int => 3)
            ->toDefinition();

        $this->assertRenderFails(
            $definition,
            InvalidDefinitionValue::class,
            'Button "save-key": "label" must be a Label, a string or null, got int.'
        );
    }

    /** @throws \Throwable */
    public function testWrongBoolIsRefused(): void
    {
        $this->assertRenderFails(
            Button::make('save')
                ->disabled(static fn (): string => 'yes')
                ->toDefinition(),
            InvalidDefinitionValue::class,
            'Button "save": "disabled" must be a bool, got string.'
        );
    }

    /** @throws \Throwable */
    public function testWrongColorIsRefused(): void
    {
        $this->assertRenderFails(
            Badge::make('b')
                ->color(static fn (): string => 'mauve')
                ->toDefinition(),
            InvalidDefinitionValue::class,
            'Badge "b": "color"'
        );
    }

    /** @throws \Throwable */
    public function testMarkupInLabelsIsEscaped(): void
    {
        $html = $this->render(Button::make('x')->label('<script>alert(1)</script>')->toDefinition());
        static::assertStringNotContainsString('<script>', $html);
        static::assertStringContainsString('&lt;script&gt;', $html);

        $html = $this->render(
            Badge::make('x')
                ->label(static fn (): string => '<script>alert(1)</script>')
                ->toDefinition()
        );
        static::assertStringNotContainsString('<script>', $html);

        $html = $this->render(
            Modal::make('x')->label('<script>a</script>')->heading('<img onerror=x>')->toDefinition()
        );
        static::assertStringNotContainsString('<script>', $html);
        static::assertStringNotContainsString('<img', $html);
    }

    /** @throws \Throwable */
    public function testAnotherContextCanRegisterARenderer(): void
    {
        static::assertStringContainsString('<p>Hi &amp; bye</p>', $this->render(new Note('Hi & bye')));
    }

    /** @throws \Throwable */
    public function testUnsupportedDefinitionIsRefused(): void
    {
        $this->assertRenderFails(new \stdClass(), \InvalidArgumentException::class, 'No renderer for stdClass');
    }
}
