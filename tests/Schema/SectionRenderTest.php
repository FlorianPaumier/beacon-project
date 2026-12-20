<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

final class SectionRenderTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testASectionIsLabelledByItsHeading(): void
    {
        $html = $this->render(Section::make('Billing')->key('billing')->toDefinition());

        static::assertStringContainsString('aria-labelledby="bk-billing-heading"', $html);
        static::assertMatchesRegularExpression('#<h2 id="bk-billing-heading">Billing</h2>#', $html);
        static::assertStringNotContainsString('<button', $html);
        static::assertStringNotContainsString('data-controller', $html);
    }

    /** @throws \Throwable */
    public function testACollapsibleSectionHasARealToggleButton(): void
    {
        $html = $this->render(
            Section::make('Advanced')
                ->key('adv')
                ->collapsible()
                ->schema([Group::make()->key('inner')])
                ->toDefinition()
        );

        static::assertMatchesRegularExpression(
            '#<h2 id="bk-adv-heading" class="bk-section-heading"><button type="button" class="bk-section-toggle" aria-expanded="true" aria-controls="bk-adv-content"#',
            $html
        );
        static::assertStringContainsString('>Advanced</button></h2>', $html);
        static::assertStringContainsString('id="bk-adv-content"', $html);
        static::assertStringNotContainsString(' hidden', $html);
        static::assertMatchesRegularExpression('#data-controller="[^"]*section#', $html);
        static::assertMatchesRegularExpression('#data-[a-z-]*section-collapsed-value="false"#', $html);
    }

    /** @throws \Throwable */
    public function testACollapsedSectionHidesItsContent(): void
    {
        $html = $this->render(Section::make('Advanced')->key('adv')->collapsible()->collapsed()->toDefinition());

        static::assertStringContainsString('aria-expanded="false"', $html);
        static::assertMatchesRegularExpression('#id="bk-adv-content"[^>]* hidden#', $html);
        static::assertMatchesRegularExpression('#data-[a-z-]*section-collapsed-value="true"#', $html);
    }

    /** @throws \Throwable */
    public function testCollapsibleAndCollapsedAcceptClosures(): void
    {
        $html = $this->render(
            Section::make('A')
                ->key('a')
                ->collapsible(static fn (): bool => true)
                ->collapsed(static fn (): bool => false)
                ->toDefinition()
        );

        static::assertStringContainsString('aria-expanded="true"', $html);

        $this->assertRenderFails(
            Section::make('A')
                ->key('a')
                ->collapsible(static fn (): string => 'yes')
                ->toDefinition(),
            InvalidDefinitionValue::class,
            'Section "a": "collapsible" must be a bool'
        );
    }

    /** @throws \Throwable */
    public function testASectionWithoutHeadingOrAsideIsNeverCollapsible(): void
    {
        $noHeading = $this->render(Section::make()->key('a')->collapsible()->toDefinition());
        $aside = $this->render(
            Section::make('A')
                ->key('b')
                ->collapsible()
                ->collapsed()
                ->aside()
                ->toDefinition()
        );

        static::assertStringNotContainsString('<button', $noHeading);
        static::assertStringNotContainsString('<button', $aside);
        static::assertStringNotContainsString(' hidden', $aside);
        static::assertStringContainsString('bk-section--aside', $aside);
    }

    /** @throws \Throwable */
    public function testPersistedStateNeedsCollapsibleAndUsesTheKey(): void
    {
        $persisted = $this->render(
            Section::make('Advanced')->key('advanced')->collapsible()->persistCollapsed()->toDefinition()
        );
        $plain = $this->render(Section::make('Advanced')->key('advanced')->collapsible()->toDefinition());
        $fixed = $this->render(Section::make('Advanced')->key('advanced')->persistCollapsed()->toDefinition());

        static::assertMatchesRegularExpression(
            '#data-[a-z-]*section-storage-key-value="beacon:section:bk-advanced"#',
            $persisted
        );
        static::assertStringNotContainsString('storage-key', $plain);
        static::assertStringNotContainsString('storage-key', $fixed);
    }

    /** @throws \Throwable */
    public function testVariantsBecomeModifierClasses(): void
    {
        $html = $this->render(
            Section::make('S')
                ->key('s')
                ->compact()
                ->divided()
                ->secondary()
                ->contained()
                ->toDefinition()
        );

        static::assertStringContainsString(
            'bk-component bk-section--compact bk-section--contained bk-section--divided bk-section--secondary',
            $html
        );
    }

    /** @throws \Throwable */
    public function testColumnsAreBreakpointProperties(): void
    {
        $two = $this->render(Section::make('S')->key('s')->columns(2)->toDefinition());
        $one = $this->render(Section::make('S')->key('s')->toDefinition());

        static::assertStringContainsString('--bk-columns: 1; --bk-columns-lg: 2', $two);
        static::assertStringNotContainsString('bk-cols', $one);
    }

    /** @throws \Throwable */
    public function testHeaderSlotSitsInTheIntroAndFooterInTheContent(): void
    {
        $html = $this->render(
            Section::make('S')
                ->key('s')
                ->collapsible()
                ->afterHeader([Group::make()->key('head')])
                ->footer([Group::make()->key('foot')])
                ->toDefinition()
        );

        static::assertMatchesRegularExpression(
            '#<header class="bk-section-intro">.*id="bk-s.head".*</header>#s',
            $html
        );
        static::assertMatchesRegularExpression('#id="bk-s-content".*id="bk-s.foot"#s', $html);
        static::assertMatchesRegularExpression('#<div class="bk-section-footer">#', $html);
    }

    /** @throws \Throwable */
    public function testHiddenSectionsRenderNothing(): void
    {
        static::assertSame('', $this->render(Section::make('S')->key('s')->collapsible()->hidden()->toDefinition()));
    }
}
