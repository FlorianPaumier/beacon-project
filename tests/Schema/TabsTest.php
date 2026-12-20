<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\TabsDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Tab;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Tabs;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

final class TabsTest extends DefinitionTestCase
{
    /** @throws \InvalidArgumentException */
    private static function account(): Tabs
    {
        return Tabs::make('Account')->key('account')->tabs([
            Tab::make('Profile')->key('profile')->schema([Text::make('Name')->key('name')]),
            Tab::make('Billing')
                ->key('billing')
                ->badge(3)
                ->schema([Text::make('VAT')->key('vat')]),
        ]);
    }

    /** @throws \Throwable */
    public function testEveryPanelIsRenderedAndOnlyTheActiveOneIsShown(): void
    {
        $html = $this->render(self::account()->toDefinition());

        static::assertStringContainsString('id="bk-account"', $html);
        static::assertStringContainsString('role="tablist"', $html);
        static::assertStringContainsString('aria-label="Account"', $html);
        static::assertStringContainsString('id="bk-account.profile-tab"', $html);
        static::assertStringContainsString('aria-controls="bk-account.profile"', $html);
        static::assertMatchesRegularExpression(
            '#id="bk-account.profile-tab"[^>]*aria-selected="true"[^>]*tabindex="0"#',
            $html
        );
        static::assertMatchesRegularExpression(
            '#id="bk-account.billing-tab"[^>]*aria-selected="false"[^>]*tabindex="-1"#',
            $html
        );
        static::assertMatchesRegularExpression(
            '#id="bk-account.profile" aria-labelledby="bk-account.profile-tab" tabindex="0">#',
            $html
        );
        static::assertMatchesRegularExpression(
            '#id="bk-account.billing" aria-labelledby="bk-account.billing-tab" tabindex="0" hidden>#',
            $html
        );
        static::assertStringContainsString('id="bk-account.profile.name"', $html);
        static::assertStringContainsString('id="bk-account.billing.vat"', $html);
        static::assertStringContainsString('bk-badge', $html);
        static::assertStringContainsString('data-controller="devgeek--beacon-admin--tabs"', $html);
        static::assertStringContainsString('data-action="keydown->devgeek--beacon-admin--tabs#move"', $html);
        static::assertStringContainsString('click->devgeek--beacon-admin--tabs#select', $html);
        static::assertStringContainsString('bk-tabs-contained', $html);
        static::assertStringNotContainsString('bk-tabs-vertical', $html);
    }

    /** @throws \Throwable */
    public function testTheActiveTabComesFromTheDefinition(): void
    {
        $byKey = $this->render(self::account()->activeTab('billing')->toDefinition());
        $byPosition = $this->render(self::account()->activeTab(2)->toDefinition());
        $unknown = $this->render(self::account()->activeTab('nope')->toDefinition());
        $outOfRange = $this->render(self::account()->activeTab(9)->toDefinition());

        foreach ([$byKey, $byPosition] as $html) {
            static::assertMatchesRegularExpression('#id="bk-account.billing-tab"[^>]*aria-selected="true"#', $html);
            static::assertMatchesRegularExpression('#id="bk-account.profile" [^>]*hidden>#', $html);
        }

        foreach ([$unknown, $outOfRange] as $html) {
            static::assertMatchesRegularExpression('#id="bk-account.profile-tab"[^>]*aria-selected="true"#', $html);
        }
    }

    /** @throws \Throwable */
    public function testVerticalAndUncontainedModifiers(): void
    {
        $html = $this->render(self::account()->vertical()->contained(false)->toDefinition());

        static::assertStringContainsString('bk-tabs-vertical', $html);
        static::assertStringContainsString('aria-orientation="vertical"', $html);
        static::assertStringNotContainsString('bk-tabs-contained', $html);
    }

    /** @throws \Throwable */
    public function testAHiddenTabIsLeftOutAndNotEvaluatedAndPositionsSkipIt(): void
    {
        /** @throws \LogicException */
        $boom = static function (): never {
            throw new \LogicException('evaluated');
        };
        $tabs = Tabs::make()
            ->key('t')
            ->activeTab(2)
            ->tabs([
                Tab::make($boom)
                    ->key('gone')
                    ->hidden()
                    ->schema([Text::make($boom)->key('inner')]),
                Tab::make('One')->key('one'),
                Tab::make('Two')->key('two')->visible(static fn (string $role): bool => 'admin' === $role),
            ]);

        $admin = $this->render($tabs->toDefinition(), EvaluationContext::empty()->withNamed('role', 'admin'));
        $guest = $this->render($tabs->toDefinition(), EvaluationContext::empty()->withNamed('role', 'guest'));

        static::assertStringNotContainsString('bk-t.gone', $admin);
        static::assertMatchesRegularExpression('#id="bk-t.two-tab"[^>]*aria-selected="true"#', $admin);
        static::assertStringNotContainsString('bk-t.two', $guest);
        static::assertMatchesRegularExpression('#id="bk-t.one-tab"[^>]*aria-selected="true"#', $guest);
    }

    /** @throws \Throwable */
    public function testNoVisibleTabRendersNothing(): void
    {
        static::assertSame(
            '',
            $this->render(
                Tabs::make()
                    ->key('t')
                    ->tabs([Tab::make('A')->key('a')->hidden()])
                    ->toDefinition()
            )
        );
        static::assertSame(
            '',
            $this->render(
                Tabs::make()
                    ->key('t')
                    ->hidden()
                    ->tabs([Tab::make('A')->key('a')])
                    ->toDefinition()
            )
        );
    }

    /** @throws \Throwable */
    public function testLabelsBadgesAndContentAreEscaped(): void
    {
        $xss = '<script>alert(1)</script>';
        $html = $this->render(
            Tabs::make($xss)
                ->key('t')
                ->tabs([
                    Tab::make($xss)
                        ->key('a')
                        ->badge($xss)
                        ->schema([Text::make($xss)->key('x')]),
                ])
                ->toDefinition()
        );

        static::assertStringNotContainsString('<script>', $html);
        static::assertStringContainsString('aria-label="&lt;script&gt;alert(1)&lt;/script&gt;"', $html);
        static::assertGreaterThanOrEqual(4, substr_count($html, needle: '&lt;script&gt;'));
    }

    /** @throws \Throwable */
    public function testTabsInsideASchemaAndNestedTabs(): void
    {
        $html = $this->render(
            Schema::make()
                ->components([
                    Group::make()->key('g')->schema([
                        Tabs::make()->key('outer')->tabs([
                            Tab::make('A')->key('a')->schema([Tabs::make()->key('inner')->tabs([Tab::make('B')->key(
                                'b'
                            )])]),
                        ]),
                    ]),
                ])
                ->toDefinition()
        );

        static::assertStringContainsString('id="bk-g.outer.a.inner.b"', $html);
    }

    /** @throws \Throwable */
    public function testOnlyTabsCanBePlacedInTabs(): void
    {
        $definition = new TabsDefinition(
            key: new \Devgeek\BeaconAdmin\Shared\Domain\ComponentKey('t'),
            slots: new \Devgeek\BeaconAdmin\Schema\Domain\ChildSlots(default: [Group::make()->key('g')->toDefinition()])
        );

        $this->assertRenderFails($definition, \InvalidArgumentException::class, 'only tabs can be placed in tabs');
    }
}
