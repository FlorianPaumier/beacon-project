<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\EnumPresentation;
use Devgeek\BeaconAdmin\Shared\Domain\Humanizer;
use Devgeek\BeaconAdmin\Shared\Domain\Icon;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Tests\Support\BadIconStatus;
use Devgeek\BeaconAdmin\Tests\Support\InvoiceStatus;
use Devgeek\BeaconAdmin\Tests\Support\PlainStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EnumPresentationTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function names(): iterable
    {
        yield 'pascal case' => ['InProgress', 'In progress'];
        yield 'snake case' => ['in_progress', 'In progress'];
        yield 'kebab case' => ['in-progress', 'In progress'];
        yield 'camel case' => ['inProgress', 'In progress'];
        yield 'acronym' => ['userID', 'User ID'];
        yield 'leading acronym' => ['HTMLParser', 'HTML parser'];
        yield 'shouting' => ['DRAFT', 'DRAFT'];
        yield 'one word' => ['draft', 'Draft'];
        yield 'extra separators' => ['__a__b ', 'A b'];
        yield 'digits' => ['step2Done', 'Step2 done'];
        yield 'accents' => ['éteint', 'Éteint'];
        yield 'empty' => ['', ''];
    }

    /** @throws \Throwable */
    #[DataProvider('names')]
    public function testHumanizer(string $name, string $expected): void
    {
        static::assertSame($expected, Humanizer::humanize($name));
    }

    /** @throws \Throwable */
    public function testCaseWithEveryContract(): void
    {
        $paid = EnumPresentation::of(InvoiceStatus::Paid);

        static::assertSame('paid', $paid->value);
        static::assertEquals(Label::trans('invoice.status.paid', domain: 'messages'), $paid->label);
        static::assertSame(Color::Success, $paid->color);
        static::assertEquals(Icon::named('heroicons:check'), $paid->icon);
        static::assertEquals(Label::literal('Settled'), $paid->description);
    }

    /** @throws \Throwable */
    public function testStringColorOutsideTheNamesFallsBackToGray(): void
    {
        static::assertSame(Color::Gray, EnumPresentation::of(InvoiceStatus::Void)->color);
        static::assertSame(Color::Gray, EnumPresentation::of(InvoiceStatus::Draft)->color);
    }

    /** @throws \Throwable */
    public function testNullsStayNull(): void
    {
        $void = EnumPresentation::of(InvoiceStatus::Void);

        static::assertNull($void->icon);
        static::assertNull($void->description);
    }

    /** @throws \Throwable */
    public function testEnumWithoutContractsUsesTheHumanisedName(): void
    {
        $case = EnumPresentation::of(PlainStatus::InProgress);

        static::assertSame(2, $case->value);
        static::assertEquals(Label::literal('In progress'), $case->label);
        static::assertNull($case->color);
        static::assertNull($case->icon);
        static::assertNull($case->description);
    }

    /** @throws \Throwable */
    public function testNullLabelFallsBackToTheHumanisedName(): void
    {
        static::assertEquals(Label::literal('Void'), EnumPresentation::of(InvoiceStatus::Void)->label);
    }

    /** @throws \Throwable */
    public function testOptionsMapValuesToLabels(): void
    {
        static::assertEquals(
            [1 => Label::literal('Open'), 2 => Label::literal('In progress')],
            EnumPresentation::options(PlainStatus::class),
        );
        static::assertCount(3, EnumPresentation::cases(InvoiceStatus::class));
    }

    /** @throws \Throwable */
    public function testInvalidIconNameFromAnEnumIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        EnumPresentation::of(BadIconStatus::Broken);
    }
}
