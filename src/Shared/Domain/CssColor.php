<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * One sRGB color. It accepts a hex value (`#abc`, `#aabbcc`), `rgb(r g b)` with 0 to 255, or `oklch(L C H)`,
 * and always prints back as hex, so nothing but a hex value ever reaches a style block.
 * Nesting, `var()`, `url()`, quotes, `;`, `:` and alpha channels are refused.
 *
 * @api
 */
// @mago-expect lint:cyclomatic-complexity,too-many-methods
final readonly class CssColor
{
    private const string NUMBER = '[0-9]+(?:\.[0-9]+)?';

    private function __construct(
        public int $red,
        public int $green,
        public int $blue
    ) {
    }

    /** @throws \InvalidArgumentException */
    public static function parse(string $value): self
    {
        $value = trim($value);
        $matches = [];

        if (1 === preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})\z/i', $value, $matches)) {
            $digits = substr($value, offset: 1);
            $hex = 3 === \strlen($digits) ? preg_replace('/./', replacement: '$0$0', subject: $digits) : $digits;
            \assert(\is_string($hex), description: 'the expanded hex value is a string');

            return new self(
                (int) hexdec(substr($hex, offset: 0, length: 2)),
                (int) hexdec(substr($hex, offset: 2, length: 2)),
                (int) hexdec(substr($hex, offset: 4, length: 2))
            );
        }

        if (
            1 === preg_match(
                '/^rgb\(\s*(\d{1,3})(?:\s*,\s*|\s+)(\d{1,3})(?:\s*,\s*|\s+)(\d{1,3})\s*\)\z/i',
                $value,
                $matches
            )
        ) {
            [$red, $green, $blue] = self::numbers($matches, [1, 2, 3]);

            if ($red > 255 || $green > 255 || $blue > 255) {
                throw new \InvalidArgumentException(\sprintf(
                    'Invalid color "%s": rgb() channels go from 0 to 255.',
                    $value
                ));
            }

            return new self((int) $red, (int) $green, (int) $blue);
        }

        $number = self::NUMBER;

        if (
            1 === preg_match(
                '/^oklch\(\s*('.$number.')(%?)\s+('.$number.')\s+('.$number.')(?:deg)?\s*\)\z/i',
                $value,
                $matches
            )
        ) {
            [$lightness, $chroma, $hue] = self::numbers($matches, [1, 3, 4]);
            $lightness /= 1 === preg_match('/^oklch\(\s*'.$number.'%/i', $value) ? 100 : 1;

            if ($lightness > 1) {
                throw new \InvalidArgumentException(\sprintf(
                    'Invalid color "%s": lightness goes from 0 to 1.',
                    $value
                ));
            }

            return self::fromOklch($lightness, $chroma, $hue);
        }

        throw new \InvalidArgumentException(\sprintf(
            'Invalid color "%s": use #rgb, #rrggbb, rgb(r g b) or oklch(L C H).',
            $value
        ));
    }

    /** Lightness 0 to 1, chroma from 0, hue in degrees. Chroma is reduced until the color fits in sRGB. */
    public static function fromOklch(float $lightness, float $chroma, float $hue): self
    {
        $lightness = max(0.0, min(1.0, $lightness));
        $radians = deg2rad($hue);
        $low = 0.0;
        $high = max(0.0, $chroma);
        $channels = self::linear($lightness, $high * cos($radians), $high * sin($radians));

        if (!self::fits($channels)) {
            for ($step = 0; $step < 24; ++$step) {
                $middle = ($low + $high) / 2;

                if (self::fits(self::linear($lightness, $middle * cos($radians), $middle * sin($radians)))) {
                    $low = $middle;
                    continue;
                }

                $high = $middle;
            }

            $channels = self::linear($lightness, $low * cos($radians), $low * sin($radians));
        }

        [$red, $green, $blue] = array_map(self::encode(...), $channels);

        return new self($red, $green, $blue);
    }

    public function toHex(): string
    {
        return \sprintf('#%02x%02x%02x', $this->red, $this->green, $this->blue);
    }

    /** WCAG relative luminance. */
    public function luminance(): float
    {
        return
            (0.2126 * self::decode($this->red))
            + (0.7152 * self::decode($this->green))
            + (0.0722 * self::decode($this->blue))
        ;
    }

    /** @return array{float, float, float} lightness, chroma and hue in degrees */
    public function toOklch(): array
    {
        $red = self::decode($this->red);
        $green = self::decode($this->green);
        $blue = self::decode($this->blue);
        $long =
            (($red * 0.412_221_470_8) + ($green * 0.536_332_536_3) + ($blue * 0.051_445_992_9)) ** (1 / 3);
        $medium =
            (($red * 0.211_903_498_2) + ($green * 0.680_699_545_1) + ($blue * 0.107_396_956_6)) ** (1 / 3);
        $short =
            (($red * 0.088_302_461_9) + ($green * 0.281_718_837_6) + ($blue * 0.629_978_700_5)) ** (1 / 3);
        $lightness = (0.210_454_255_3 * $long) + (0.793_617_785 * $medium) - (0.004_072_046_8 * $short);
        $a = (1.977_998_495_1 * $long) - (2.428_592_205 * $medium) + (0.450_593_709_9 * $short);
        $b = (0.025_904_037_1 * $long) + (0.782_771_766_2 * $medium) - (0.808_675_766 * $short);
        $hue = rad2deg(atan2($b, $a));

        return [$lightness, sqrt(($a * $a) + ($b * $b)), $hue < 0 ? $hue + 360 : $hue];
    }

    /** @return array{float, float, float} linear sRGB, possibly out of gamut */
    private static function linear(float $lightness, float $a, float $b): array
    {
        $long = ($lightness + (0.396_337_777_4 * $a) + (0.215_803_757_3 * $b)) ** 3;
        $medium = ($lightness - (0.105_561_345_8 * $a) - (0.063_854_172_8 * $b)) ** 3;
        $short = ($lightness - (0.089_484_177_5 * $a) - (1.291_485_548 * $b)) ** 3;

        return [
            (4.076_741_662_1 * $long) - (3.307_711_591_3 * $medium) + (0.230_969_929_2 * $short),
            (-1.268_438_004_6 * $long) + (2.609_757_401_1 * $medium) - (0.341_319_396_5 * $short),
            (-0.004_196_086_3 * $long) - (0.703_418_614_7 * $medium) + (1.707_614_701 * $short),
        ];
    }

    /** @param array{float, float, float} $channels */
    private static function fits(array $channels): bool
    {
        return array_all($channels, static fn (float $channel): bool => $channel >= -0.0005 && $channel <= 1.0005);
    }

    private static function encode(float $linear): int
    {
        $linear = max(0.0, min(1.0, $linear));
        $gamma = $linear <= 0.003_130_8 ? 12.92 * $linear : (1.055 * ($linear ** (1 / 2.4))) - 0.055;

        return (int) round($gamma * 255);
    }

    private static function decode(int $channel): float
    {
        $value = $channel / 255;

        return $value <= 0.040_45 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }

    /**
     * Three captured groups as numbers; a missing group reads as 0.
     *
     * @param array<array-key, string> $matches
     * @param array{int, int, int}     $groups
     *
     * @return array{float, float, float}
     */
    private static function numbers(array $matches, array $groups): array
    {
        [$first, $second, $third] = $groups;

        return [
            floatval($matches[$first] ?? '0'),
            floatval($matches[$second] ?? '0'),
            floatval($matches[$third] ?? '0'),
        ];
    }
}
