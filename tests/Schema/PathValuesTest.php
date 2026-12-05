<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\GridDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\HeadingLevel;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use PHPUnit\Framework\TestCase;

final class PathValuesTest extends TestCase
{
    /** @throws \Throwable */
    public function testComponentPathJoinsKeysWithADot(): void
    {
        $path = ComponentPath::root()->child(new ComponentKey('billing'))->child(new ComponentKey('city'));

        static::assertSame('billing.city', $path->value);
        static::assertTrue($path->equals(ComponentPath::fromString('billing.city')));
        static::assertSame('', ComponentPath::root()->value);
    }

    /** @throws \Throwable */
    public function testComponentPathRefusesBadSegments(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ComponentPath::fromString('billing..city');
    }

    /** @throws \Throwable */
    public function testHeadingLevelStartsAtTwoAndTurnsIntoAParagraph(): void
    {
        $level = HeadingLevel::default();
        static::assertSame('h2', $level->tag());

        $tags = [];
        for ($step = 0; $step < 6; ++$step) {
            $level = $level->deeper();
            $tags[] = $level->tag();
        }

        static::assertSame(['h3', 'h4', 'h5', 'h6', 'p', 'p'], $tags);
        static::assertTrue($level->isParagraph());
        static::assertSame(7, $level->value);
    }

    /** @throws \Throwable */
    public function testHeadingLevelRefusesLevelOne(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        HeadingLevel::of(1);
    }

    /** @throws \Throwable */
    public function testChildSlotsAreListedInOrder(): void
    {
        $header = new GridDefinition(new ComponentKey('h'));
        $body = new GridDefinition(new ComponentKey('b'));
        $footer = new GridDefinition(new ComponentKey('f'));
        $slots = new ChildSlots(default: [$body], header: [$header], footer: [$footer]);

        static::assertSame([$body, $header, $footer], $slots->all());
        static::assertSame([$header], $slots->get(ChildSlot::Header));
        static::assertSame([$footer], $slots->get(ChildSlot::Footer));
        static::assertSame([$body], $slots->get(ChildSlot::Default));
    }
}
