<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\TabDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\TabsDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Tab;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Tabs;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

final class TabsBuilderTest extends DefinitionTestCase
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
    public function testBuildersCompileToDefinitions(): void
    {
        $tabs = self::account()->activeTab('billing')->vertical()->contained(false)->hidden();
        $definition = $tabs->toDefinition();

        static::assertInstanceOf(TabsDefinition::class, $definition);
        static::assertSame('account', $definition->key()->value);
        static::assertEquals(Label::literal('Account'), $definition->label);
        static::assertSame('billing', $definition->activeKey?->value);
        static::assertNull($definition->activePosition);
        static::assertTrue($definition->vertical);
        static::assertFalse($definition->contained);
        static::assertTrue($definition->visibility()->hidden);
        static::assertSame('billing', $tabs->getActiveTab());
        static::assertTrue($tabs->isVertical());
        static::assertFalse($tabs->isContained());
        static::assertEquals(Label::literal('Account'), $tabs->getLabel());

        $tab = $definition->slots()->default[1] ?? null;
        static::assertInstanceOf(TabDefinition::class, $tab);
        static::assertSame('billing', $tab->key()->value);
        static::assertSame('3', $tab->badge);
        static::assertEquals(Label::literal('Billing'), $tab->label);
        static::assertCount(1, $tab->slots()->default);
    }

    /** @throws \Throwable */
    public function testTabBuilderGetters(): void
    {
        $tab = Tab::make('Profile')->icon('lucide:user')->badge('new');

        static::assertSame('lucide:user', $tab->getIcon());
        static::assertSame('new', $tab->getBadge());
        static::assertEquals(Label::literal('Profile'), $tab->getLabel());
        static::assertSame('tab', $tab->toDefinition()->key()->value);
        static::assertSame('tabs', Tabs::make()->toDefinition()->key()->value);
    }

    /** @throws \Throwable */
    public function testTabsKeepTheirPositionalKeyWithoutAnExplicitOne(): void
    {
        $definition = Tabs::make()
            ->tabs([Tab::make('A'), Tab::make('B')])
            ->toDefinition();

        static::assertSame(
            ['tab-0', 'tab-1'],
            array_map(static fn (object $tab): string => $tab instanceof TabDefinition
                ? $tab->key()->value
                : '', $definition->slots()->default)
        );
    }
}
