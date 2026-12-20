<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Panel;

use PHPUnit\Framework\TestCase;

// @mago-expect lint:kan-defect
final class ThemeStylesheetTest extends TestCase
{
    private const string STYLES = __DIR__.'/../../assets/styles';

    private const array THEMES = ['light', 'dark', 'monokai'];

    /** @throws \Throwable */
    public function testDistributedThemesIncludeBaseAndCurrentColors(): void
    {
        $base = $this->read('base.css');
        foreach (self::THEMES as $theme) {
            $bundle = $this->read('../dist/styles/themes/'.$theme.'.css');
            static::assertSame(
                $base.$this->read('themes/'.$theme.'.css'),
                $bundle,
                'Run sh tools/build-themes.sh'
            );
            static::assertStringNotContainsString('@import', $bundle);
        }
    }

    /** @throws \Throwable */
    public function testEveryThemeDefinesTheSameVariables(): void
    {
        $light = array_keys($this->colors('light'));

        foreach (self::THEMES as $theme) {
            static::assertSame($light, array_keys($this->colors($theme)), $theme);
        }
    }

    /** @throws \Throwable */
    public function testEveryVariableUsedByTheBaseStylesheetIsDefined(): void
    {
        $base = $this->read('base.css');
        $used = $this->captures('/var\((--bk-[\w-]+)/', $base);
        $defined = [...$this->captures('/(--bk-[\w-]+):/', $base), ...array_keys($this->colors('light'))];

        static::assertSame([], array_values(array_diff($used, $defined)));
    }

    /**
     * @param non-empty-string $pattern
     *
     * @return list<string> every match of the first group
     */
    private function captures(string $pattern, string $subject): array
    {
        $found = [];
        preg_match_all($pattern, $subject, $found);

        return $found[1] ?? [];
    }

    /** @throws \Throwable */
    public function testTextAndControlsAreReadable(): void
    {
        foreach (self::THEMES as $theme) {
            $colors = $this->colors($theme);

            foreach (['--bk-text', '--bk-muted'] as $text) {
                foreach (['--bk-bg', '--bk-surface', '--bk-raised'] as $ground) {
                    $this->assertContrast(4.5, $colors, $text, $ground, $theme);
                }
            }

            foreach (['--bk-primary', '--bk-success', '--bk-warning', '--bk-danger', '--bk-info'] as $status) {
                $this->assertContrast(4.5, $colors, $status, '--bk-surface', $theme);
                $this->assertContrast(4.5, $colors, '--bk-on', $status, $theme);
            }

            $this->assertContrast(3.0, $colors, '--bk-control', '--bk-surface', $theme);
        }
    }

    /**
     * @param array<string, string> $colors
     *
     * @throws \Throwable
     */
    private function assertContrast(float $minimum, array $colors, string $front, string $back, string $theme): void
    {
        $first = $this->luminance($colors[$front] ?? '');
        $second = $this->luminance($colors[$back] ?? '');
        $ratio = (max($first, $second) + 0.05) / (min($first, $second) + 0.05);

        static::assertGreaterThanOrEqual($minimum, $ratio, "{$theme}: {$front} on {$back}");
    }

    /** WCAG 2 relative luminance of a "#rrggbb" color. */
    private function luminance(string $hex): float
    {
        $channel = static function (int $offset) use ($hex): float {
            $value = hexdec(substr($hex, $offset, length: 2)) / 255;

            return $value <= 0.040_45 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };

        return (0.2126 * $channel(1)) + (0.7152 * $channel(3)) + (0.0722 * $channel(5));
    }

    /**
     * The theme's own colors: the first rule of its file, without accent presets.
     *
     * @return array<string, string>
     *
     * @throws \Throwable
     */
    private function colors(string $theme): array
    {
        $css = $this->read("themes/{$theme}.css");
        $rule = $this->captures('/\[data-bk-theme="'.$theme.'"\]\s*\{([^}]*)\}/', $css)[0] ?? '';
        $colors = [];

        foreach (explode(';', $rule) as $declaration) {
            $parts = explode(':', trim($declaration), limit: 2);
            $name = $parts[0];

            if (str_starts_with($name, '--bk-')) {
                $colors[$name] = trim($parts[1] ?? '');
            }
        }

        static::assertNotSame([], $colors, $theme);

        return $colors;
    }

    /** @throws \Throwable */
    private function read(string $file): string
    {
        $css = file_get_contents(self::STYLES.'/'.$file);
        static::assertIsString($css, $file);

        return $css;
    }
}
