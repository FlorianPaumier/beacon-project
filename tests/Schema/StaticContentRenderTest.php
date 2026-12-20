<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\Domain\TextSize;
use Devgeek\BeaconAdmin\Schema\Domain\TextWeight;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Callout;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Group;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Icon;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Image;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Schema;
use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Schema\UI\Builder\UnorderedList;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

final class StaticContentRenderTest extends DefinitionTestCase
{
    private const string XSS = '<script>alert(1)</script>';

    /** @throws \Throwable */
    public function testTextRendersEscapedWithClasses(): void
    {
        $html = $this->render(
            Text::make(self::XSS)
                ->key('t')
                ->color('danger')
                ->weight(TextWeight::Bold)
                ->size(TextSize::Small)
                ->toDefinition()
        );

        static::assertStringNotContainsString('<script>', $html);
        static::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        static::assertStringContainsString(
            'class="bk-component bk-text bk-text-colored bk-color-danger bk-text-bold bk-text-sm"',
            $html
        );
        static::assertStringContainsString('id="bk-t"', $html);
    }

    /** @throws \Throwable */
    public function testTextClosureAndBadge(): void
    {
        $html = $this->render(
            Text::make(static fn (string $sku): string => $sku)
                ->key('sku')
                ->badge()
                ->color('info')
                ->toDefinition(),
            EvaluationContext::empty()->withNamed('sku', 'AB-1')
        );

        static::assertStringContainsString('AB-1', $html);
        static::assertStringContainsString('bk-badge', $html);
        static::assertStringContainsString('bk-color-info', $html);
        static::assertSame('', $this->render(Text::make('x')->key('gone')->hidden()->toDefinition()));
        $this->assertRenderFails(
            Text::make('x')
                ->key('w')
                ->weight(static fn (): string => 'heavy')
                ->toDefinition(),
            InvalidDefinitionValue::class,
            'Text "w": "weight"'
        );
    }

    /** @throws \Throwable */
    public function testIconIsDecorativeUnlessLabelled(): void
    {
        $decorative = $this->render(Icon::make('heroicons:check')->key('ok')->toDefinition());
        $labelled = $this->render(Icon::make('heroicons:check')->key('ok')->label('"Done" <b>')->toDefinition());

        static::assertStringContainsString('aria-hidden="true"', $decorative);
        static::assertStringNotContainsString('aria-label', $decorative);
        static::assertStringContainsString('role="img"', $labelled);
        static::assertStringContainsString('aria-label="&quot;Done&quot; &lt;b&gt;"', $labelled);
        static::assertSame('', $this->render(Icon::make('x')->key('gone')->hidden()->toDefinition()));
    }

    /** @throws \Throwable */
    public function testImageRendersAnEscapedUrlAltAndSize(): void
    {
        $html = $this->render(
            Image::make('/img/a.png?x="1"&y=2', 'Logo "A" <b>')->key('logo')->size('4rem')->toDefinition()
        );

        static::assertStringContainsString('src="/img/a.png?x=&quot;1&quot;&amp;y=2"', $html);
        static::assertStringContainsString('alt="Logo &quot;A&quot; &lt;b&gt;"', $html);
        static::assertStringContainsString('style="width: 4rem; height: 4rem"', $html);
        static::assertStringContainsString('id="bk-logo"', $html);
        static::assertStringNotContainsString(
            'style=',
            $this->render(Image::make('https://example.com/a.png', 'A')->key('plain')->toDefinition())
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badUrls(): iterable
    {
        yield 'javascript' => ['javascript:alert(1)'];
        yield 'data' => ['data:text/html;base64,AAAA'];
        yield 'protocol relative' => ['//evil.example/a.png'];
        yield 'mailto' => ['mailto:a@example.com'];
        yield 'tel' => ['tel:+33100000000'];
        yield 'empty' => [''];
    }

    /** @throws \Throwable */
    #[\PHPUnit\Framework\Attributes\DataProvider('badUrls')]
    public function testImageRefusesUnsafeUrls(string $url): void
    {
        $this->assertRenderFails(
            Image::make($url, 'A')->key('i')->toDefinition(),
            InvalidDefinitionValue::class,
            'Image "i": "url"'
        );
    }

    /** @throws \Throwable */
    public function testImageRequiresAltText(): void
    {
        $this->assertRenderFails(
            Image::make('/a.png', '')->key('i')->toDefinition(),
            InvalidDefinitionValue::class,
            'Image "i": "alt"'
        );
        static::assertSame('', $this->render(Image::make('/a.png', 'A')->key('gone')->visible(false)->toDefinition()));
    }

    /** @throws \Throwable */
    public function testListRendersTextItemsAndComponentItemsEscaped(): void
    {
        $html = $this->render(
            UnorderedList::make(['One', self::XSS, static fn (): string => 'Three'])
                ->key('l')
                ->schema([
                    Text::make('Four')->key('four'),
                    Group::make()->key('hidden')->hidden(),
                ])
                ->toDefinition()
        );

        static::assertStringContainsString('<li>One</li>', $html);
        static::assertStringContainsString('<li>&lt;script&gt;alert(1)&lt;/script&gt;</li>', $html);
        static::assertStringContainsString('<li>Three</li>', $html);
        static::assertStringContainsString('id="bk-l.four"', $html);
        static::assertSame(4, substr_count($html, needle: '<li>'));
        static::assertStringNotContainsString('<script>', $html);
    }

    /** @throws \Throwable */
    public function testEmptyAndHiddenListsRenderNothing(): void
    {
        static::assertSame('', $this->render(UnorderedList::make()->key('l')->toDefinition()));
        static::assertSame('', $this->render(UnorderedList::make(['x'])->key('l')->hidden()->toDefinition()));
    }

    /** @throws \Throwable */
    public function testStaticContentInsideASchemaGetsAbsoluteIds(): void
    {
        $html = $this->render(
            Schema::make()
                ->components([
                    Group::make()->key('g')->schema([Callout::make('C')->key('c')]),
                ])
                ->toDefinition()
        );

        static::assertStringContainsString('id="bk-g.c"', $html);
    }
}
