<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Section;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

final class BrowserRuleRenderTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testABrowserRuleBecomesJsonData(): void
    {
        $html = $this->render(
            Schema::make()
                ->components([Group::make()->key('g')->visibleInBrowserWhen('type', equals: 'other')])
                ->toDefinition()
        );

        static::assertMatchesRegularExpression(
            '#<fieldset class="bk-conditional" data-controller="[^"]*condition"#',
            $html
        );
        static::assertStringContainsString(
            'condition-rule-value="{&quot;path&quot;:&quot;type&quot;,&quot;comparison&quot;:&quot;equals&quot;,&quot;values&quot;:[&quot;other&quot;]}"',
            $html
        );
        static::assertStringNotContainsString(' disabled', $html);
    }

    /** @throws \Throwable */
    public function testABrowserRuleValueIsEscaped(): void
    {
        $html = $this->render(
            Schema::make()
                ->components([
                    Group::make()->key('g')->visibleInBrowserWhen('type', in: ['"><script>alert(1)</script>', "a'b"]),
                ])
                ->toDefinition()
        );

        static::assertStringNotContainsString('<script>', $html);
        static::assertStringContainsString(
            '&quot;values&quot;:[&quot;\&quot;&gt;&lt;script&gt;alert(1)&lt;\/script&gt;&quot;,&quot;a&#039;b&quot;]',
            $html
        );
    }

    /** @throws \Throwable */
    public function testABrowserRuleLeavesTheFieldsInThePage(): void
    {
        $html = $this->render(
            Schema::make()
                ->components([
                    Group::make()
                        ->key('g')
                        ->visibleInBrowserWhenTruthy('type')
                        ->schema([Text::make('Kept in the page')->key('t')]),
                ])
                ->toDefinition()
        );

        static::assertStringContainsString('Kept in the page', $html);
        static::assertStringNotContainsString(' hidden', $html);
    }

    /** @throws \Throwable */
    public function testABrowserRuleAndDisablingShareOneWrapper(): void
    {
        $html = $this->render(
            Schema::make()
                ->components([Group::make()->key('g')->disabled()->visibleInBrowserWhenFalsy('a')])
                ->toDefinition()
        );

        static::assertSame(1, substr_count($html, needle: '<fieldset'));
        static::assertMatchesRegularExpression(
            '#<fieldset class="bk-conditional bk-conditional--disabled" disabled data-controller=#',
            $html
        );
    }

    /** @throws \Throwable */
    public function testADisabledClosureMustAnswerWithABool(): void
    {
        $this->assertRenderFails(
            Schema::make()
                ->components([Group::make()->key('g')->disabled(static fn (): string => 'yes')])
                ->toDefinition(),
            InvalidDefinitionValue::class,
            'Component "g": "disabled" must be a bool'
        );
    }

    /** @throws \Throwable */
    public function testADisabledParentContainsItsChildren(): void
    {
        $html = $this->render(
            Schema::make()
                ->components([
                    Section::make('Locked')
                        ->key('s')
                        ->disabled()
                        ->schema([Group::make()->key('inner')]),
                ])
                ->toDefinition()
        );

        static::assertMatchesRegularExpression(
            '#<fieldset[^>]* disabled>.*id="bk-s".*id="bk-s.inner".*</fieldset>#s',
            $html
        );
    }

    /** @throws \Throwable */
    public function testARelativeRulePathIsResolvedToTheAbsoluteStatePath(): void
    {
        $html = $this->render(
            Schema::make()
                ->statePath('data')
                ->components([
                    Group::make()
                        ->key('address')
                        ->statePath('address')
                        ->schema([
                            Group::make()->key('g')->visibleInBrowserWhenTruthy('../type'),
                            Group::make()->key('h')->visibleInBrowserWhenTruthy('country'),
                        ]),
                ])
                ->toDefinition()
        );

        static::assertStringContainsString('&quot;path&quot;:&quot;data.type&quot;', $html);
        static::assertStringContainsString('&quot;path&quot;:&quot;data.address.country&quot;', $html);
    }

    /** @throws \Throwable */
    public function testARulePathAboveTheRootIsRefused(): void
    {
        $this->assertRenderFails(
            Schema::make()
                ->components([Group::make()->key('g')->visibleInBrowserWhenTruthy('../type')])
                ->toDefinition(),
            \InvalidArgumentException::class,
            'climbs above the root'
        );
    }
}
