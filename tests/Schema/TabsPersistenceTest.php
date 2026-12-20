<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\TabsDefinition;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Tab;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Tabs;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class TabsPersistenceTest extends DefinitionTestCase
{
    /** @throws \InvalidArgumentException */
    private static function tabs(): Tabs
    {
        return Tabs::make('Account')->key('account')->tabs([
            Tab::make('Profile')->key('profile')->schema([Text::make('Name')->key('name')]),
            Tab::make('Billing')->key('billing'),
        ]);
    }

    /** @throws \Throwable */
    public function testNothingIsRememberedByDefault(): void
    {
        $html = $this->render(self::tabs()->toDefinition());

        static::assertStringNotContainsString('storage-key-value', $html);
        static::assertStringNotContainsString('query-param-value', $html);
        static::assertStringContainsString('data-key="profile"', $html);
        static::assertStringContainsString('data-key="billing"', $html);
    }

    /** @throws \Throwable */
    public function testPersistTabGivesTheControllerAStorageKey(): void
    {
        $html = $this->render(self::tabs()->persistTab()->toDefinition());

        static::assertStringContainsString(
            'data-devgeek--beacon-admin--tabs-storage-key-value="beacon:tabs:bk-account"',
            $html
        );
        static::assertStringNotContainsString('query-param-value', $html);
    }

    /** @throws \Throwable */
    public function testPersistTabInQueryStringGivesTheControllerTheParameter(): void
    {
        $tabs = self::tabs()->persistTabInQueryString('section');
        $html = $this->render($tabs->toDefinition());

        static::assertSame('section', $tabs->getQueryParam());
        static::assertStringContainsString('data-devgeek--beacon-admin--tabs-query-param-value="section"', $html);
        static::assertSame('tab', Tabs::make()->persistTabInQueryString()->getQueryParam());
    }

    /** @throws \Throwable */
    public function testPersistTabNeedsAnExplicitKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('explicit key()');

        Tabs::make()->persistTab()->toDefinition();
    }

    /** @return iterable<string, array{string}> */
    public static function badParams(): iterable
    {
        yield 'empty' => [''];
        yield 'digit first' => ['1tab'];
        yield 'space' => ['a b'];
        yield 'bracket' => ['a[]'];
        yield 'quote' => ['a"onload="x'];
        yield 'ampersand' => ['a&b'];
        yield 'too long' => [str_repeat('a', times: 33)];
    }

    /** @throws \Throwable */
    #[DataProvider('badParams')]
    public function testTheQueryParameterNameIsValidated(string $param): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Tabs::make()->persistTabInQueryString($param);
    }

    /** @throws \Throwable */
    public function testTheDefinitionValidatesTheParameterToo(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new TabsDefinition(new ComponentKey('t'), queryParam: 'a b');
    }

    /** @throws \Throwable */
    public function testTheTabKeysComeFromTheRebuiltSchemaAndNothingElse(): void
    {
        // The browser can only select a tab that was rendered: a hidden tab has no button to match.
        $html = $this->render(
            Tabs::make()
                ->key('t')
                ->persistTabInQueryString()
                ->tabs([
                    Tab::make('A')->key('a'),
                    Tab::make('B')->key('b')->hidden(),
                ])
                ->toDefinition()
        );

        static::assertStringContainsString('data-key="a"', $html);
        static::assertStringNotContainsString('data-key="b"', $html);
    }
}
