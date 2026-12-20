<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\UnresolvableParameter;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Badge;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Button;
use Devgeek\BeaconAdmin\Shared\UI\Builder\Modal;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class DefinitionRenderSecurityTest extends DefinitionTestCase
{
    /** @return iterable<string, array{string}> */
    public static function badUrls(): iterable
    {
        yield 'javascript' => ['javascript:alert(1)'];
        yield 'mixed case' => ['JaVaScRiPt:alert(1)'];
        yield 'leading spaces' => ['   javascript:alert(1)'];
        yield 'leading tab' => ["\tjavascript:alert(1)"];
        yield 'inner tab' => ["java\tscript:alert(1)"];
        yield 'leading control' => ["\x01javascript:alert(1)"];
        yield 'data' => ['data:text/html,<script>1</script>'];
        yield 'vbscript' => ['vbscript:x'];
        yield 'protocol relative' => ['//evil.com'];
        yield 'backslashes' => ['\\\\evil.com'];
    }

    /** @throws \Throwable */
    #[DataProvider('badUrls')]
    public function testDangerousUrlsAreRefused(string $url): void
    {
        $this->assertRenderFails(
            Button::make('go')->url($url)->toDefinition(),
            InvalidDefinitionValue::class,
            'Button "go": "url"'
        );
        $this->assertRenderFails(
            Button::make('go')->url(static fn (): string => $url)->toDefinition(),
            InvalidDefinitionValue::class,
            '"url"'
        );
    }

    /** @return iterable<string, array{string, string}> */
    public static function goodUrls(): iterable
    {
        yield 'absolute path' => ['/a/b', 'href="/a/b"'];
        yield 'anchor' => ['#top', 'href="#top"'];
        yield 'query' => ['?page=2', 'href="?page=2"'];
        yield 'relative' => ['a/b', 'href="a/b"'];
        yield 'https' => ['HTTPS://example.com/x', 'href="HTTPS://example.com/x"'];
        yield 'mailto' => ['mailto:a@b.c', 'href="mailto:a@b.c"'];
        yield 'tel' => ['tel:+33', 'href="tel:+33"'];
        yield 'trimmed' => ['  /x ', 'href="/x"'];
    }

    /** @throws \Throwable */
    #[DataProvider('goodUrls')]
    public function testSafeUrlsAreKept(string $url, string $expected): void
    {
        static::assertStringContainsString($expected, $this->render(Button::make('go')->url($url)->toDefinition()));
    }

    /** @throws \Throwable */
    public function testHostileInputIsEscapedEverywhere(): void
    {
        $hostile = '<script>alert(1)</script>';

        $button = $this->render(Button::make('x')->label($hostile)->toDefinition());
        static::assertStringNotContainsString('<script', $button);
        static::assertStringContainsString('&lt;script&gt;', $button);

        $badge = $this->render(Badge::make('x')->label($hostile)->toDefinition());
        static::assertStringNotContainsString('<script', $badge);
        static::assertStringContainsString('&lt;script&gt;', $badge);

        $modal = $this->render(Modal::make('x')->label('Open')->heading($hostile)->toDefinition());
        static::assertStringNotContainsString('<script', $modal);
        static::assertStringContainsString('&lt;script&gt;', $modal);
    }

    /** @throws \Throwable */
    public function testErrorWithoutContextNamesTheComponent(): void
    {
        $definition = Button::make('x')
            ->key('billing-save')
            ->label(static fn (int $missing): string => (string) $missing)
            ->toDefinition();

        $this->assertRenderFails($definition, UnresolvableParameter::class, 'of component "billing-save"');
    }
}
