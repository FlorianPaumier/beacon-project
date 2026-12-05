<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\ColorRegistry;
use Devgeek\BeaconAdmin\Shared\Domain\Contrast;
use Devgeek\BeaconAdmin\Shared\Domain\CssColor;
use Devgeek\BeaconAdmin\Shared\Domain\Palette;
use Devgeek\BeaconAdmin\Shared\Domain\PaletteGenerator;
use Devgeek\BeaconAdmin\Shared\Domain\PaletteSeed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// @mago-expect lint:too-many-methods
final class ColorDomainTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function accepted(): iterable
    {
        yield 'short hex' => ['#abc', '#aabbcc'];
        yield 'hex' => ['#1F4FD8', '#1f4fd8'];
        yield 'rgb with spaces' => ['rgb(31 79 216)', '#1f4fd8'];
        yield 'rgb with commas' => ['rgb(31, 79, 216)', '#1f4fd8'];
        yield 'oklch white' => ['oklch(1 0 0)', '#ffffff'];
        yield 'oklch black in percent' => ['oklch(0% 0 0)', '#000000'];
        yield 'oklch with deg' => ['oklch(0.5 0 120deg)', '#636363'];
        yield 'surrounding space' => ['  #000  ', '#000000'];
    }

    /** @throws \Throwable */
    #[DataProvider('accepted')]
    public function testParsesAndPrintsAsHex(string $value, string $hex): void
    {
        static::assertSame($hex, CssColor::parse($value)->toHex());
    }

    /** @return iterable<string, array{string}> */
    public static function refused(): iterable
    {
        yield 'keyword' => ['red'];
        yield 'variable' => ['var(--x)'];
        yield 'url' => ['url(x)'];
        yield 'declaration break' => ['#fff;} body{display:none'];
        yield 'colon' => ['#fff:'];
        yield 'quote' => ['"#fff"'];
        yield 'nested' => ['rgb(var(--a) 0 0)'];
        yield 'alpha' => ['rgb(1 2 3 / 50%)'];
        yield 'channel too big' => ['rgb(256 0 0)'];
        yield 'lightness too big' => ['oklch(1.5 0 0)'];
        yield 'bad hex length' => ['#abcd'];
        yield 'empty' => [''];
    }

    /** @throws \Throwable */
    #[DataProvider('refused')]
    public function testRefusesAnythingElse(string $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        CssColor::parse($value);
    }

    /** @throws \Throwable */
    public function testOklchOutOfGamutKeepsHueAndStaysValid(): void
    {
        $color = CssColor::fromOklch(0.6, 0.6, 30.0);

        static::assertMatchesRegularExpression('/^#[0-9a-f]{6}\z/', $color->toHex());
        static::assertEqualsWithDelta(30.0, $color->toOklch()[2], 6.0);
    }

    /** @throws \Throwable */
    public function testOklchRoundTrip(): void
    {
        $color = CssColor::parse('#3b82f6');
        [$lightness, $chroma, $hue] = $color->toOklch();

        static::assertSame('#3b82f6', CssColor::fromOklch($lightness, $chroma, $hue)->toHex());
    }

    /** @throws \Throwable */
    public function testContrastMatchesWcagReferenceValues(): void
    {
        $black = CssColor::parse('#000');
        $white = CssColor::parse('#fff');

        static::assertEqualsWithDelta(21.0, Contrast::ratio($black, $white), 0.001);
        static::assertEqualsWithDelta(21.0, Contrast::ratio($white, $black), 0.001);
        static::assertEqualsWithDelta(1.0, Contrast::ratio($white, $white), 0.001);
        // #767676 on white is the well-known 4.54:1 limit of AA.
        static::assertEqualsWithDelta(4.54, Contrast::ratio(CssColor::parse('#767676'), $white), 0.01);
        static::assertTrue(Contrast::meets(CssColor::parse('#767676'), $white));
        static::assertFalse(Contrast::meets(CssColor::parse('#777777'), $white));
        static::assertTrue(Contrast::meets(CssColor::parse('#777777'), $white, Contrast::AA_LARGE));
    }

    /** @throws \Throwable */
    public function testSingleSeedGivesElevenOrderedShades(): void
    {
        $palette = (new PaletteGenerator())->generate(PaletteSeed::fromColor('#6366f1'));

        static::assertSame(Palette::SHADES, array_keys($palette->shades));

        $previous = 2.0;

        foreach (Palette::SHADES as $shade) {
            $lightness = $palette->shade($shade)->toOklch()[0];
            static::assertLessThan($previous, $lightness, 'shade '.$shade);
            $previous = $lightness;
        }
    }

    /** @throws \Throwable */
    public function testGeneratedPaletteKeepsTheHueOfTheSeed(): void
    {
        $seed = CssColor::parse('#6366f1');
        $palette = (new PaletteGenerator())->generate(PaletteSeed::fromColor('#6366f1'));

        static::assertEqualsWithDelta($seed->toOklch()[2], $palette->shade(500)->toOklch()[2], 5.0);
    }

    /** @throws \Throwable */
    public function testExplicitShadesAreKeptAsGiven(): void
    {
        $shades = array_combine(Palette::SHADES, array_fill(0, count: 11, value: '#123456'));
        $palette = (new PaletteGenerator())->generate(PaletteSeed::fromShades($shades));

        static::assertSame('#123456', $palette->shade(300)->toHex());
    }

    /** @throws \Throwable */
    public function testMissingShadeIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        PaletteSeed::fromShades([50 => '#fff', 100 => '#eee']);
    }

    /** @throws \Throwable */
    public function testUnknownShadeIsRefused(): void
    {
        $palette = (new PaletteGenerator())->generate(PaletteSeed::fromColor('#6366f1'));

        $this->expectException(\InvalidArgumentException::class);

        $palette->shade(550);
    }

    /** @return iterable<string, array{string}> */
    public static function defaults(): iterable
    {
        foreach (['primary', 'gray', 'info', 'success', 'warning', 'danger'] as $name) {
            yield $name => [$name];
        }
    }

    /**
     * The contrast rule of phase 1: text in shade 700 reads on shade 50 and on white, shade 900 on shade 100,
     * and shade 600 is at least a 3:1 interface component on white.
     *
     * @throws \Throwable
     */
    #[DataProvider('defaults')]
    public function testDefaultPalettesMeetContrast(string $name): void
    {
        $palette = ColorRegistry::create()->palette($name);
        $white = CssColor::parse('#fff');

        static::assertTrue(Contrast::meets($palette->shade(700), $palette->shade(50)), $name.' 700 on 50');
        static::assertTrue(Contrast::meets($palette->shade(700), $white), $name.' 700 on white');
        static::assertTrue(Contrast::meets($palette->shade(900), $palette->shade(100)), $name.' 900 on 100');
        static::assertTrue(Contrast::meets($palette->shade(600), $white, Contrast::AA_LARGE), $name.' 600 on white');
        static::assertTrue(Contrast::meets($white, $palette->shade(800)), $name.' white on 800');
    }

    /** @throws \Throwable */
    public function testShadeSearch(): void
    {
        $palette = ColorRegistry::create()->palette('info');
        $white = CssColor::parse('#fff');
        $shade = Contrast::findShade($palette, $white);

        static::assertNotNull($shade);
        static::assertTrue(Contrast::meets($palette->shade($shade), $white));
        static::assertNull(Contrast::findShade($palette, $palette->shade(500), 21.0));
    }

    /** @throws \Throwable */
    public function testRegistryHasTheDefaultsAndTheConfiguredColors(): void
    {
        $registry = ColorRegistry::create(['brand' => '#6366f1', 'danger' => '#aa0000']);

        static::assertSame(['primary', 'gray', 'info', 'success', 'warning', 'danger', 'brand'], $registry->names());
        static::assertTrue($registry->has('brand'));
        static::assertFalse($registry->has('pink'));
        static::assertEquals(
            (new PaletteGenerator())->generate(PaletteSeed::fromColor('#aa0000')),
            $registry->palette('danger'),
        );
    }

    /** @return iterable<string, array{string}> */
    public static function badNames(): iterable
    {
        yield 'uppercase' => ['Brand'];
        yield 'selector break' => ['a{}'];
        yield 'leading digit' => ['1a'];
        yield 'trailing dash' => ['a-'];
    }

    /** @throws \Throwable */
    #[DataProvider('badNames')]
    public function testBadNamesAreRefused(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Invalid color name');

        ColorRegistry::create([$name => '#fff']);
    }

    /** @throws \Throwable */
    public function testBadColorNamesTheEntry(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Color "brand": Invalid color "red"');

        ColorRegistry::create(['brand' => 'red']);
    }

    /** @throws \Throwable */
    public function testUnknownPaletteIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ColorRegistry::create()->palette('pink');
    }
}
