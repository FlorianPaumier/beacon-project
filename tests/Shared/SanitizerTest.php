<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Infrastructure\SymfonyHtmlSanitizer;
use Devgeek\BeaconAdmin\Tests\Support\TestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

final class SanitizerTest extends KernelTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    /** @throws \Throwable */
    private function render(string $source, mixed $value): string
    {
        $twig = static::getContainer()->get('twig');
        static::assertInstanceOf(Environment::class, $twig);

        return $twig->createTemplate($source)->render(['value' => $value]);
    }

    /** @throws \Throwable */
    public function testScriptsAndEventHandlersAreStripped(): void
    {
        $html = new SymfonyHtmlSanitizer()->sanitize(
            '<p onclick="x()">Hi <b>there</b></p><script>alert(1)</script><img src="/a.png" onerror="x()">'
        );

        static::assertStringContainsString('<b>there</b>', $html);
        static::assertStringNotContainsString('<script', $html);
        static::assertStringNotContainsString('alert', $html);
        static::assertStringNotContainsString('onclick', $html);
        static::assertStringNotContainsString('onerror', $html);
    }

    /** @throws \Throwable */
    public function testStyleClassAndUnsafeSchemesAreStripped(): void
    {
        $html = new SymfonyHtmlSanitizer()->sanitize(
            '<p style="color:red" class="x">a</p><a href="javascript:alert(1)">b</a><a href="/ok">c</a><a href="https://example.com">d</a>'
        );

        static::assertStringNotContainsString('style', $html);
        static::assertStringNotContainsString('class', $html);
        static::assertStringNotContainsString('javascript', $html);
        static::assertStringContainsString('href="/ok"', $html);
        static::assertStringContainsString('href="https://example.com"', $html);
    }

    /** @throws \Throwable */
    public function testTheFilterSanitizesAndMarksTheResultSafe(): void
    {
        $html = $this->render('{{ value|bk_sanitize_html }}', '<i>ok</i><script>alert(1)</script>');

        static::assertSame('<i>ok</i>', $html);
    }

    /** @throws \Throwable */
    public function testTheFilterAcceptsNullAndEmpty(): void
    {
        static::assertSame('', $this->render('{{ value|bk_sanitize_html }}', null));
        static::assertSame('', $this->render('{{ value|bk_sanitize_html }}', ''));
    }

    /** @throws \Throwable */
    public function testOutputWithoutTheFilterStaysEscaped(): void
    {
        static::assertStringContainsString('&lt;script&gt;', $this->render('{{ value }}', '<script>x</script>'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function urls(): iterable
    {
        yield 'https' => ['https://example.com/a', 'https://example.com/a'];
        yield 'relative' => ['/admin?x=1', '/admin?x=1'];
        yield 'trimmed' => ['  /admin ', '/admin'];
        yield 'javascript' => ['javascript:alert(1)', '#'];
        yield 'data' => ['data:text/html;base64,AAAA', '#'];
        yield 'control character' => ["java\tscript:alert(1)", '#'];
        yield 'protocol relative' => ['//evil.example', '#'];
        yield 'blank' => ['   ', '#'];
    }

    /** @throws \Throwable */
    #[DataProvider('urls')]
    public function testSafeUrl(string $url, string $expected): void
    {
        static::assertSame($expected, $this->render('{{ value|bk_safe_url }}', $url));
    }

    /** @throws \Throwable */
    public function testSafeUrlOfNull(): void
    {
        static::assertSame('#', $this->render('{{ value|bk_safe_url }}', null));
    }
}
