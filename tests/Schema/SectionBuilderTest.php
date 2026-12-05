<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\SectionDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use PHPUnit\Framework\TestCase;

final class SectionBuilderTest extends TestCase
{
    /** @throws \Throwable */
    public function testSectionDefaults(): void
    {
        $section = Section::make();

        static::assertNull($section->getKey());
        static::assertNull($section->getHeading());
        static::assertNull($section->getDescription());
        static::assertFalse($section->isCollapsible());
        static::assertFalse($section->isCollapsed());
        static::assertFalse($section->isHidden());
        static::assertTrue($section->isVisible());
        static::assertSame(['default' => 1], $section->getColumns()->values);
    }

    /** @throws \Throwable */
    public function testSectionCompilesToADefinition(): void
    {
        $closure = static fn (): bool => true;

        $definition = Section::make('Billing')
            ->key('billing')
            ->description(Label::trans('billing.help'))
            ->collapsible()
            ->collapsed($closure)
            ->columns(2)
            ->hidden($closure)
            ->toDefinition();

        static::assertInstanceOf(SectionDefinition::class, $definition);
        static::assertSame('billing', $definition->key()->value);
        static::assertEquals(Label::literal('Billing'), $definition->heading);
        static::assertEquals(Label::trans('billing.help'), $definition->description);
        static::assertTrue($definition->collapsible);
        static::assertSame($closure, $definition->collapsed);
        static::assertSame($closure, $definition->visibility()->hidden);
        static::assertTrue($definition->visibility()->visible);
        static::assertSame(['default' => 1, 'lg' => 2], $definition->columns->values);
        static::assertNull($definition->statePath());
    }

    /** @throws \Throwable */
    public function testTheHeadingIsNeverTheKeySource(): void
    {
        $definition = Section::make('Facturation')->toDefinition();

        static::assertSame('section', $definition->key()->value);
    }

    /** @throws \Throwable */
    public function testHeadingClosuresAreStoredUntouched(): void
    {
        $closure = static fn (): string => 'later';

        static::assertSame($closure, Section::make($closure)->getHeading());
    }
}
