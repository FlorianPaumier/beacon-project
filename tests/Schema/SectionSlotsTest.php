<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\SectionDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Shared\Domain\Icon;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;
use Devgeek\BeaconAdmin\Tests\Support\Keys;

final class SectionSlotsTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testTheOuterSlotsAreFreeSlotsOfTheDefinition(): void
    {
        $definition = Section::make('S')
            ->key('s')
            ->schema([Text::make('body')])
            ->beforeLabel([Text::make('b')->key('b')])
            ->afterLabel([Text::make('a')->key('a')])
            ->aboveContent([Text::make('up')->key('up')])
            ->belowContent([Text::make('down')->key('down')])
            ->toDefinition();

        static::assertInstanceOf(SectionDefinition::class, $definition);
        static::assertSame(['b'], Keys::of($definition->slots()->in(SectionDefinition::BEFORE_LABEL)));
        static::assertSame(['a'], Keys::of($definition->slots()->in(SectionDefinition::AFTER_LABEL)));
        static::assertSame(['up'], Keys::of($definition->slots()->in(SectionDefinition::ABOVE_CONTENT)));
        static::assertSame(['down'], Keys::of($definition->slots()->in(SectionDefinition::BELOW_CONTENT)));
        static::assertCount(5, $definition->slots()->all());
    }

    /** @throws \Throwable */
    public function testTheSlotsRenderAroundTheHeadingAndTheContent(): void
    {
        $html = $this->render(
            Section::make('Title')
                ->key('s')
                ->icon('heroicons:check')
                ->beforeLabel([Text::make('Before')->key('b')])
                ->afterLabel([Text::make('After')->key('a')])
                ->aboveContent([Text::make('Above')->key('up')])
                ->schema([Text::make('Body')->key('body')])
                ->belowContent([Text::make('Below')->key('down')])
                ->footer([Text::make('Foot')->key('foot')])
                ->toDefinition()
        );

        static::assertMatchesRegularExpression(
            '#bk-section-title">.*bk-section-icon.*<svg.*id="bk-s.b".*<h2[^>]*>.*Title.*id="bk-s.a"#s',
            $html
        );
        static::assertMatchesRegularExpression(
            '#bk-section-above">.*Above.*Body.*bk-section-below">.*Below.*bk-section-footer">.*Foot#s',
            $html
        );
    }

    /** @throws \Throwable */
    public function testASectionWithoutSlotsKeepsItsMarkup(): void
    {
        $html = $this->render(Section::make('Title')->key('s')->toDefinition());

        static::assertStringNotContainsString('bk-section-title', $html);
        static::assertStringNotContainsString('bk-section-above', $html);
        static::assertStringNotContainsString('bk-section-icon', $html);
    }

    /** @throws \Throwable */
    public function testTheIconNameIsValidatedAndEscaped(): void
    {
        static::assertSame('heroicons:check', Section::make()->icon(Icon::named('heroicons:check'))->getIcon()?->name);
        static::assertNull(Section::make()->icon('heroicons:check')->icon(null)->getIcon());

        $this->expectException(\InvalidArgumentException::class);

        Section::make()->icon('"><script>');
    }

    /** @throws \Throwable */
    public function testSlotContentIsEscapedAndHiddenSlotsLeaveNothing(): void
    {
        $html = $this->render(
            Section::make('T')
                ->key('s')
                ->afterLabel([Text::make('<script>x</script>')->key('a'), Text::make('gone')->key('g')->hidden()])
                ->toDefinition()
        );

        static::assertStringNotContainsString('<script>', $html);
        static::assertStringContainsString('&lt;script&gt;', $html);
        static::assertStringNotContainsString('gone', $html);
    }
}
