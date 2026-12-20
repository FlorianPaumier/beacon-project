<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Tests\Support\StatusPill;
use PHPUnit\Framework\TestCase;

final class ComponentBuilderTest extends TestCase
{
    /** @throws \Throwable */
    public function testSetUpGivesDefaultsAndSettersOverrideThem(): void
    {
        $pill = StatusPill::make();
        static::assertSame(Color::Gray, $pill->getColor());
        static::assertNull($pill->getKey());
        static::assertFalse($pill->isHiddenLabel());

        $pill = StatusPill::make()->key('status')->label('Status')->hiddenLabel()->color('danger');

        static::assertSame('status', $pill->getKey()?->value);
        static::assertEquals(Label::literal('Status'), $pill->getLabel());
        static::assertSame(Color::Danger, $pill->getColor());
        static::assertTrue($pill->isHiddenLabel());
    }

    /** @throws \Throwable */
    public function testClosuresAreStoredUntouched(): void
    {
        $closure = static fn (): string => 'later';

        static::assertSame($closure, StatusPill::make()->label($closure)->getLabel());
    }

    /** @throws \Throwable */
    public function testWhenRunsOnlyIfTheConditionHolds(): void
    {
        $pill = StatusPill::make()
            ->when(false, static fn (StatusPill $pill): StatusPill => $pill->label('no'))
            ->when(true, static fn (StatusPill $pill): StatusPill => $pill->label('yes'));

        static::assertEquals(Label::literal('yes'), $pill->getLabel());
    }

    /** @throws \Throwable */
    public function testUnknownColorsAreRefused(): void
    {
        $this->expectException(\ValueError::class);

        StatusPill::make()->color('mauve');
    }
}
