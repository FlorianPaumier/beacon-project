<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Schema\UI\Twig\SlotExtension;
use Devgeek\BeaconAdmin\Tests\Support\Chart;
use Devgeek\BeaconAdmin\Tests\Support\ChartDefinition;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;
use Devgeek\BeaconAdmin\Tests\Support\Keys;
use PHPUnit\Framework\Attributes\DataProvider;
use Twig\Markup;

final class FreeSlotsTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testAFreeSlotKeepsItsChildrenAndNumbersTheirKeysAfterTheFixedSlots(): void
    {
        $definition = Chart::make('c')
            ->childComponents([Text::make('d')], ChildSlot::Footer)
            ->childComponents([Text::make('s1'), Text::make('s2')], 'side')
            ->toDefinition();

        static::assertInstanceOf(ChartDefinition::class, $definition);
        static::assertSame(['text-1', 'text-2'], Keys::of($definition->slots()->in('side')));
        static::assertSame(['side'], $definition->slots()->names());
        static::assertSame([], $definition->slots()->in('nothing'));
        static::assertSame(['text-0'], Keys::of($definition->slots()->in('footer')));
        static::assertCount(3, $definition->slots()->all());
    }

    /** @return iterable<string, array{string}> */
    public static function badNames(): iterable
    {
        yield 'space' => ['a b'];
        yield 'dot' => ['a.b'];
        yield 'quote' => ['a"b'];
        yield 'markup' => ['<b>'];
        yield 'empty' => [''];
        yield 'fixed' => ['footer'];
    }

    /** @throws \Throwable */
    #[DataProvider('badNames')]
    public function testASlotNameFollowsTheKeyRule(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Chart::make('c')->childComponents([], $name);
    }

    /** @throws \Throwable */
    public function testTheDomainRefusesABadNameToo(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ChildSlots()->with('a b', []);
    }

    /** @throws \Throwable */
    public function testTheWalkerSeesFreeSlots(): void
    {
        $definition = Schema::make()
            ->components([Chart::make('c')->childComponents([Text::make('x')->key('x')], 'side')])
            ->toDefinition();
        $chart = $definition->components[0] ?? null;

        static::assertNotNull($chart);
        static::assertSame(['x'], Keys::of($chart->slots()->all()));
    }

    /** @throws \Throwable */
    public function testBeaconSlotPrintsAFreeSlotAndEscapesItsChildren(): void
    {
        $html = $this->render(
            Chart::make('c')
                ->heading('H')
                ->childComponents([Text::make('<i>x</i>')->key('x')], 'side')
                ->toDefinition()
        );

        static::assertMatchesRegularExpression(
            '#<aside><span[^>]*id="bk-c.x"[^>]*>&lt;i&gt;x&lt;/i&gt;</span></aside>#',
            $html
        );
        static::assertStringContainsString(
            '<aside></aside>',
            $this->render(Chart::make('d')->heading('H')->toDefinition())
        );
    }

    /** @throws \Throwable */
    public function testBeaconSlotRefusesBadNamesAndForeignComponents(): void
    {
        $extension = new SlotExtension();
        $chart = Chart::make('c')->toDefinition();
        $other = Chart::make('o')->toDefinition();
        $context = ['component' => $chart, 'slots' => ['default' => new Markup('D', 'UTF-8')]];

        static::assertSame('D', (string) $extension->slot($context, $chart));
        static::assertSame('', (string) $extension->slot($context, $chart, 'unknown'));

        try {
            $extension->slot($context, $chart, 'a"b');
            static::fail('Expected an exception.');
        } catch (\InvalidArgumentException) {
            static::addToAssertionCount(1);
        }

        $this->expectException(\InvalidArgumentException::class);

        $extension->slot($context, $other);
    }
}
