<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\Alignment;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\FontFamily;
use Devgeek\BeaconAdmin\Shared\Domain\FontWeight;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\Domain\SlideOverPosition;
use Devgeek\BeaconAdmin\Shared\Domain\VerticalAlignment;
use Devgeek\BeaconAdmin\Shared\Domain\Width;
use Devgeek\BeaconAdmin\Shared\UI\Builder\ExtraAttributes;
use Devgeek\BeaconAdmin\Tests\Support\FullBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// @mago-expect lint:too-many-methods
final class SetterTraitsTest extends TestCase
{
    /** @throws \Throwable */
    public function testDefaultsAreEmpty(): void
    {
        $builder = FullBuilder::make();

        static::assertNull($builder->getTooltip());
        static::assertNull($builder->getBadge());
        static::assertNull($builder->getPlaceholder());
        static::assertNull($builder->getAlignment());
        static::assertNull($builder->getWidth());
        static::assertFalse($builder->isCopyable());
        static::assertTrue($builder->isWrapped());
        static::assertSame([], $builder->getExtraAttributes());
    }

    /** @throws \Throwable */
    public function testTextSettersTakeLiteralsLabelsAndClosures(): void
    {
        $closure = static fn (): string => 'later';
        $builder = FullBuilder::make()
            ->tooltip('Hint')
            ->placeholder(Label::trans('ph'))
            ->badge(3)
            ->badgeTooltip($closure);

        static::assertEquals(Label::literal('Hint'), $builder->getTooltip());
        static::assertEquals(Label::trans('ph'), $builder->getPlaceholder());
        static::assertSame(3, $builder->getBadge());
        static::assertSame($closure, $builder->getBadgeTooltip());
        static::assertEquals(Label::literal('New'), $builder->badge('New')->getBadge());
        static::assertSame($closure, $builder->tooltip($closure)->getTooltip());
    }

    /** @throws \Throwable */
    public function testBadgeColor(): void
    {
        static::assertSame(Color::Danger, FullBuilder::make()->badgeColor('danger')->getBadgeColor());

        $this->expectException(\ValueError::class);

        FullBuilder::make()->badgeColor('mauve');
    }

    /** @throws \Throwable */
    public function testAlignment(): void
    {
        $builder = FullBuilder::make()->alignEnd();
        static::assertSame(Alignment::End, $builder->getAlignment());
        static::assertSame(Alignment::Center, $builder->alignCenter()->getAlignment());
        static::assertSame(Alignment::Start, $builder->alignStart()->getAlignment());
        static::assertSame(Alignment::Between, $builder->alignment('between')->getAlignment());
        static::assertSame(VerticalAlignment::Center, $builder->verticalAlignment('center')->getVerticalAlignment());
    }

    /** @throws \Throwable */
    public function testUnknownAlignmentIsRefused(): void
    {
        $this->expectException(\ValueError::class);

        FullBuilder::make()->alignment('diagonal');
    }

    /** @throws \Throwable */
    public function testTypographyAndWidth(): void
    {
        $builder = FullBuilder::make()
            ->weight('bold')
            ->fontFamily(FontFamily::Mono)
            ->lineClamp(2)
            ->wrap(false)
            ->width('2xl');

        static::assertSame(FontWeight::Bold, $builder->getWeight());
        static::assertSame(FontFamily::Mono, $builder->getFontFamily());
        static::assertSame(2, $builder->getLineClamp());
        static::assertFalse($builder->isWrapped());
        static::assertSame(Width::TwoExtraLarge, $builder->getWidth());
        static::assertNull($builder->lineClamp(null)->getLineClamp());
    }

    /** @throws \Throwable */
    public function testClosuresAreStoredUntouched(): void
    {
        $closure = static fn (): int => 1;
        $builder = FullBuilder::make()
            ->weight($closure)
            ->width($closure)
            ->lineClamp($closure)
            ->copyable($closure)
            ->copyableState($closure)
            ->copyMessageDuration($closure)
            ->extraAttributes($closure);

        static::assertSame($closure, $builder->getWeight());
        static::assertSame($closure, $builder->getWidth());
        static::assertSame($closure, $builder->getLineClamp());
        static::assertSame($closure, $builder->isCopyable());
        static::assertSame($closure, $builder->getCopyableState());
        static::assertSame($closure, $builder->getCopyMessageDuration());
        static::assertSame($closure, $builder->getExtraAttributes());
    }

    /** @return iterable<string, array{int}> */
    public static function badNumbers(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-3];
    }

    /** @throws \Throwable */
    #[DataProvider('badNumbers')]
    public function testLineClampBelowOneIsRefused(int $lines): void
    {
        $this->expectException(\InvalidArgumentException::class);

        FullBuilder::make()->lineClamp($lines);
    }

    /** @throws \Throwable */
    #[DataProvider('badNumbers')]
    public function testCopyDurationBelowOneIsRefused(int $milliseconds): void
    {
        $this->expectException(\InvalidArgumentException::class);

        FullBuilder::make()->copyMessageDuration($milliseconds);
    }

    /** @throws \Throwable */
    public function testCopyable(): void
    {
        $builder = FullBuilder::make()->copyable()->copyableState(42)->copyMessage('Copied!');

        static::assertTrue($builder->isCopyable());
        static::assertSame(42, $builder->getCopyableState());
        static::assertEquals(Label::literal('Copied!'), $builder->getCopyMessage());
        static::assertSame(2000, $builder->getCopyMessageDuration());
        static::assertSame(500, $builder->copyMessageDuration(500)->getCopyMessageDuration());
    }

    /** @throws \Throwable */
    public function testExtraAttributesReplaceOrMerge(): void
    {
        $builder = FullBuilder::make()->extraAttributes([
            'class' => 'a',
            'data-x' => 1,
            'hidden' => true,
            'title' => null,
        ]);
        static::assertSame(['class' => 'a', 'data-x' => '1', 'hidden' => true], $builder->getExtraAttributes());

        $builder->extraAttributes(['class' => 'b', 'aria-label' => 'Go'], merge: true);
        static::assertSame(
            ['class' => 'a b', 'data-x' => '1', 'hidden' => true, 'aria-label' => 'Go'],
            $builder->getExtraAttributes()
        );

        $builder->extraAttributes(['id' => 'z']);
        static::assertSame(['id' => 'z'], $builder->getExtraAttributes());
    }

    /** @return iterable<string, array{array<array-key, mixed>}> */
    public static function forbidden(): iterable
    {
        yield 'event handler' => [['onclick' => 'alert(1)']];
        yield 'event handler uppercase' => [['onMouseOver' => 'x']];
        yield 'style' => [['style' => 'position:fixed']];
        yield 'href' => [['href' => 'javascript:alert(1)']];
        yield 'src' => [['src' => 'x']];
        yield 'formaction' => [['formaction' => 'x']];
        yield 'quote in name' => [['data-x" onclick="y' => 'v']];
        yield 'space in name' => [['data-x onclick' => 'v']];
        yield 'bare data' => [['data-' => 'v']];
        yield 'uppercase data' => [['DATA-x' => 'v']];
        yield 'empty name' => [['' => 'v']];
        yield 'list index' => [['value']];
        yield 'array value' => [['class' => ['a']]];
        yield 'object value' => [['class' => new \stdClass()]];
    }

    /**
     * @param array<array-key, mixed> $attributes
     *
     * @throws \Throwable
     */
    #[DataProvider('forbidden')]
    public function testForbiddenAttributesAreRefused(array $attributes): void
    {
        $this->expectException(\InvalidArgumentException::class);

        FullBuilder::make()->extraAttributes($attributes);
    }

    /** @throws \Throwable */
    public function testRefusedAttributesLeaveTheBuilderUnchanged(): void
    {
        $builder = FullBuilder::make()->extraAttributes(['id' => 'a']);

        try {
            $builder->extraAttributes(['onclick' => 'x'], merge: true);
        } catch (\InvalidArgumentException) {
            static::assertSame(['id' => 'a'], $builder->getExtraAttributes());

            return;
        }

        static::fail('The attribute was accepted.');
    }

    /** @throws \Throwable */
    public function testAttributeValuesAreEscapedWhenPrinted(): void
    {
        $html = ExtraAttributes::toHtml([
            'title' => '"><script>x</script>',
            'hidden' => true,
            'data-n' => 5,
            'id' => null,
        ]);

        static::assertSame(' title="&quot;&gt;&lt;script&gt;x&lt;/script&gt;" hidden data-n="5"', $html);
    }

    /** @throws \Throwable */
    public function testPrintingChecksTheNamesAgain(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ExtraAttributes::toHtml(['onerror' => 'x']);
    }

    /** @return iterable<string, array{list<\BackedEnum>, list<string>}> */
    public static function enums(): iterable
    {
        yield 'alignment' => [Alignment::cases(), ['start', 'center', 'end', 'justify', 'between']];
        yield 'vertical alignment' => [VerticalAlignment::cases(), ['start', 'center', 'end']];
        yield 'font family' => [FontFamily::cases(), ['sans', 'serif', 'mono']];
        yield 'slide over position' => [SlideOverPosition::cases(), ['start', 'end']];
    }

    /**
     * @param list<\BackedEnum> $cases
     * @param list<string>      $values
     *
     * @throws \Throwable
     */
    #[DataProvider('enums')]
    public function testEnumValues(array $cases, array $values): void
    {
        static::assertSame($values, array_map(static fn (\BackedEnum $case): int|string => $case->value, $cases));
    }

    /** @throws \Throwable */
    public function testWidthAndWeightRoundTrip(): void
    {
        foreach (Width::cases() as $case) {
            static::assertSame($case, Width::from($case->value));
        }

        foreach (FontWeight::cases() as $case) {
            static::assertSame($case, FontWeight::from($case->value));
        }
    }
}
