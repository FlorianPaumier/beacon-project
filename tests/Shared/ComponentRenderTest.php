<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\TwigComponent\Test\InteractsWithTwigComponents;
use Twig\Environment;

final class ComponentRenderTest extends KernelTestCase
{
    use InteractsWithTwigComponents;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /** @return iterable<string, array{string, string}> Twig source and expected fragment */
    public static function components(): iterable
    {
        yield 'button' => [
            '<twig:BeaconAdmin:Button color="danger" size="sm">Go</twig:BeaconAdmin:Button>',
            'bk-btn bk-color-danger bk-size-sm',
        ];
        yield 'badge' => [
            '<twig:BeaconAdmin:Badge color="success">Ok</twig:BeaconAdmin:Badge>',
            'bk-badge bk-color-success',
        ];
        yield 'link' => ['<twig:BeaconAdmin:Link href="/a">A</twig:BeaconAdmin:Link>', 'href="/a"'];
        yield 'tabs item link' => [
            '<twig:BeaconAdmin:TabsItem href="/a" :active="true" badge="3" label="Posts" />',
            'aria-current="page"',
        ];
        yield 'tabs item button' => ['<twig:BeaconAdmin:TabsItem>Drafts</twig:BeaconAdmin:TabsItem>', 'type="button"'];
        yield 'tabs item unsafe href' => [
            '<twig:BeaconAdmin:TabsItem href="javascript:alert(1)" label="x" />',
            'href="#"',
        ];
        yield 'field' => [
            '<twig:BeaconAdmin:Field label="Mail" error="Required">x</twig:BeaconAdmin:Field>',
            'bk-error',
        ];
        yield 'input' => ['<twig:BeaconAdmin:Input prefix="@" name="u" :invalid="true" />', 'bk-input bk-invalid'];
        yield 'textarea' => ['<twig:BeaconAdmin:Textarea name="n">hi</twig:BeaconAdmin:Textarea>', '<textarea'];
        yield 'checkbox' => ['<twig:BeaconAdmin:Checkbox label="Yes" :checked="true" />', 'checked'];
        yield 'toggle' => ['<twig:BeaconAdmin:Toggle label="On" />', 'aria-checked="false"'];
        yield 'section' => ['<twig:BeaconAdmin:Section title="T">x</twig:BeaconAdmin:Section>', '<h2>T</h2>'];
        yield 'grid' => ['<twig:BeaconAdmin:Grid>x</twig:BeaconAdmin:Grid>', 'bk-grid'];
        yield 'callout' => [
            '<twig:BeaconAdmin:Callout color="info" title="T">x</twig:BeaconAdmin:Callout>',
            'bk-callout bk-color-info',
        ];
        yield 'menu' => [
            '<twig:BeaconAdmin:Menu><twig:BeaconAdmin:MenuItem color="danger">Del</twig:BeaconAdmin:MenuItem></twig:BeaconAdmin:Menu>',
            'bk-color-danger',
        ];
        yield 'table' => [
            '<twig:BeaconAdmin:Table><twig:block name="head"><th>N</th></twig:block><tr><td>1</td></tr></twig:BeaconAdmin:Table>',
            '<th>N</th>',
        ];
        yield 'empty state' => [
            '<twig:BeaconAdmin:EmptyState title="None">x</twig:BeaconAdmin:EmptyState>',
            'bk-empty',
        ];
        yield 'avatar' => ['<twig:BeaconAdmin:Avatar name="ada king lovelace" />', '>AK</span>'];
        yield 'spinner' => ['<twig:BeaconAdmin:Spinner />', 'role="status"'];
        yield 'skeleton' => ['<twig:BeaconAdmin:Skeleton :width="40" />', 'width:40%'];
        yield 'progress over' => ['<twig:BeaconAdmin:Progress :value="250" />', 'aria-valuenow="100"'];
        yield 'progress under' => ['<twig:BeaconAdmin:Progress :value="-5" />', 'aria-valuenow="0"'];
        yield 'stats' => [
            '<twig:BeaconAdmin:Stats><twig:BeaconAdmin:Stat label="Users" value="12" /></twig:BeaconAdmin:Stats>',
            'bk-stat',
        ];
        yield 'lamp' => ['<twig:BeaconAdmin:Lamp color="warning" label="Late" />', 'bk-lamp bk-color-warning'];
        yield 'collapse' => [
            '<twig:BeaconAdmin:Collapse title="More">x</twig:BeaconAdmin:Collapse>',
            '<summary>More</summary>',
        ];
        yield 'tooltip' => ['<twig:BeaconAdmin:Tooltip>x</twig:BeaconAdmin:Tooltip>', 'role="tooltip"'];
        yield 'popover' => [
            '<twig:BeaconAdmin:Popover id="p1" label="Open">x</twig:BeaconAdmin:Popover>',
            'popovertarget="p1"',
        ];
        yield 'shell' => [
            '<twig:BeaconAdmin:Shell><twig:block name="sidebar"><twig:BeaconAdmin:Sidebar><twig:BeaconAdmin:NavItem href="/h" :current="true">H</twig:BeaconAdmin:NavItem></twig:BeaconAdmin:Sidebar></twig:block>x</twig:BeaconAdmin:Shell>',
            'aria-current="page"',
        ];
        yield 'pagination beyond end' => [
            '<twig:BeaconAdmin:Pagination :page="99" :pages="3" />',
            'href="?page=3" aria-current="page"',
        ];
    }

    /** @throws \Throwable */
    #[DataProvider('components')]
    public function testRenders(string $source, string $expected): void
    {
        $html = $this->twig($source);

        static::assertStringContainsString($expected, $html);

        // Every hook class a component emits must be styled.
        $css = (string) file_get_contents(__DIR__.'/../../assets/styles/base.css');
        $classes = implode(' ', $this->captures('/class="([^"]*)"/', $html));

        foreach (array_unique($this->captures('/\b(bk-[a-z0-9-]+)/', $classes)) as $class) {
            static::assertStringContainsString('.'.$class, $css, $class);
        }
    }

    /** @throws \Throwable */
    public function testUnknownColorIsRefused(): void
    {
        try {
            $this->twig('<twig:BeaconAdmin:Badge color="pink">x</twig:BeaconAdmin:Badge>');
        } catch (\Throwable $exception) {
            static::assertStringContainsString('"pink" is not a valid backing value', $exception->getMessage());

            return;
        }

        static::fail('The color was accepted.');
    }

    /** @throws \Throwable */
    public function testDisabledLinkButtonHasNoTarget(): void
    {
        $html = $this->twig('<twig:BeaconAdmin:Button href="/danger" :disabled="true">x</twig:BeaconAdmin:Button>');

        static::assertStringNotContainsString('href=', $html);
        static::assertStringContainsString('aria-disabled="true"', $html);

        $css = (string) file_get_contents(__DIR__.'/../../assets/styles/base.css');
        static::assertStringContainsString('.bk-btn[aria-disabled="true"]', $css);
    }

    /** @throws \Throwable */
    public function testLoadingLinkButtonIsBusyAndHasNoTarget(): void
    {
        $html = $this->twig('<twig:BeaconAdmin:Button href="/slow" :loading="true">x</twig:BeaconAdmin:Button>');

        static::assertStringNotContainsString('href=', $html);
        static::assertStringContainsString('aria-disabled="true"', $html);
        static::assertStringContainsString('aria-busy="true"', $html);
    }

    /** @throws \Throwable */
    public function testPopoverWithoutIdIsRefused(): void
    {
        try {
            $this->twig('<twig:BeaconAdmin:Popover label="Open">x</twig:BeaconAdmin:Popover>');
        } catch (\Throwable $exception) {
            static::assertStringContainsString('needs an "id"', $exception->getMessage());

            return;
        }

        static::fail('The popover was accepted.');
    }

    /** @throws \Throwable */
    public function testLongPaginationHasGaps(): void
    {
        $html = $this->twig('<twig:BeaconAdmin:Pagination :page="10" :pages="20" />');

        static::assertSame(7, substr_count($html, needle: 'bk-page-btn'));
        static::assertSame(2, substr_count($html, needle: '…'));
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
    private function twig(string $source): string
    {
        /** @var Environment $twig */
        $twig = static::getContainer()->get('twig');

        return $twig->createTemplate($source)->render();
    }
}
