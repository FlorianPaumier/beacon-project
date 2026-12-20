<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

/** Right-to-left layout, reduced motion and the modal's accessible markup. */
final class AccessibilityStylesTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /** @throws \Throwable */
    private static function css(): string
    {
        $css = file_get_contents(__DIR__.'/../../assets/styles/base.css');
        TestCase::assertIsString($css);

        return $css;
    }

    /**
     * Logical properties only, so the layout mirrors when the page is right to left.
     *
     * @throws \Throwable
     */
    public function testStylesheetUsesNoPhysicalDirections(): void
    {
        $physical = [
            '/(?:margin|padding|border)-(?:left|right)/',
            '/border-(?:top|bottom)-(?:left|right)-radius/',
            '/[;{\s](?:left|right)\s*:/',
            '/text-align\s*:\s*(?:left|right)/',
            '/float\s*:/',
        ];

        foreach ($physical as $pattern) {
            static::assertSame(
                0,
                preg_match($pattern, self::css(), $found),
                $pattern.' matched "'.($found[0] ?? '').'"'
            );
        }
    }

    /** @throws \Throwable */
    public function testReducedMotionStopsAnimationsAndTransitions(): void
    {
        $css = self::css();

        static::assertStringContainsString('@media (prefers-reduced-motion:reduce){.bk *', $css);
        static::assertStringContainsString('animation-duration:.01ms!important', $css);
        static::assertStringContainsString('transition-duration:.01ms!important', $css);
    }

    /** @throws \Throwable */
    public function testScreenReaderOnlyUtilityHidesVisuallyOnly(): void
    {
        static::assertMatchesRegularExpression(
            '/\.bk-sr-only\{position:absolute;width:1px;height:1px;[^}]*overflow:hidden/',
            self::css()
        );
    }

    /** @throws \Throwable */
    public function testOpenModalIsAModalDialogWithAName(): void
    {
        $modal = $this->createLiveComponent('BeaconAdmin:Modal', [
            'name' => 'edit',
            'title' => 'Edit invoice',
            'template' => 'panel.html.twig',
        ]);
        $html = (string) $modal->call('show')->render();

        static::assertStringContainsString('aria-modal="true"', $html);
        static::assertStringContainsString('aria-label="Edit invoice"', $html);
        static::assertStringContainsString('aria-label="Close"', $html);
    }
}
