<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Schema;

use Devgeek\BeaconAdmin\Schema\UI\Builder\Text;
use Devgeek\BeaconAdmin\Shared\Domain\Label;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Devgeek\BeaconAdmin\Tests\Support\DefinitionTestCase;

final class TextExtrasTest extends DefinitionTestCase
{
    /** @throws \Throwable */
    public function testCopyableTextCarriesTheControllerAndEscapesTheValue(): void
    {
        $html = $this->render(Text::make('"><script>alert(1)</script>')->key('t')->copyable()->toDefinition());

        static::assertStringContainsString('data-controller="devgeek--beacon-admin--copy"', $html);
        static::assertStringContainsString(
            'data-devgeek--beacon-admin--copy-text-value="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"',
            $html
        );
        static::assertStringContainsString('data-devgeek--beacon-admin--copy-copied-label-value="Copied"', $html);
        static::assertStringContainsString('click->devgeek--beacon-admin--copy#copy', $html);
        static::assertStringContainsString('role="status"', $html);
        static::assertStringContainsString('>Copy</button>', $html);
        static::assertStringNotContainsString('<script>', $html);
        static::assertStringContainsString('id="bk-t"', $html);
    }

    /** @throws \Throwable */
    public function testCopyOptionsAreEvaluated(): void
    {
        $html = $this->render(
            Text::make('Shown')
                ->key('t')
                ->copyable()
                ->copyableState(static fn (): int => 42)
                ->copyMessage(Label::literal('Done!'))
                ->copyMessageDuration(500)
                ->toDefinition()
        );

        static::assertStringContainsString('copy-text-value="42"', $html);
        static::assertStringContainsString('copy-copied-label-value="Done!"', $html);
        static::assertStringContainsString('copy-duration-value="500"', $html);
        static::assertStringNotContainsString(
            'data-controller',
            $this->render(Text::make('x')->key('t')->copyable(false)->toDefinition())
        );
        $this->assertRenderFails(
            Text::make('x')
                ->key('t')
                ->copyable()
                ->copyableState(static fn (): \stdClass => new \stdClass())
                ->toDefinition(),
            InvalidDefinitionValue::class,
            'Text "t": "copyableState"'
        );
        $this->assertRenderFails(
            Text::make('x')
                ->key('t')
                ->copyable()
                ->copyMessageDuration(static fn (): int => 0)
                ->toDefinition(),
            InvalidDefinitionValue::class,
            'Text "t": "copyMessageDuration"'
        );
    }

    /** @throws \Throwable */
    public function testEmptyTextIsNotCopyable(): void
    {
        static::assertStringNotContainsString(
            'bk-copy-btn',
            $this->render(Text::make('')->key('t')->copyable()->toDefinition())
        );
    }

    /** @throws \Throwable */
    public function testTheTooltipDescribesTheTextAndIsEscaped(): void
    {
        $html = $this->render(Text::make('SKU')->key('t')->tooltip('<b>Hint</b>')->toDefinition());

        static::assertStringContainsString('bk-has-tooltip', $html);
        static::assertStringContainsString('tabindex="0" aria-describedby="bk-t-tooltip"', $html);
        static::assertMatchesRegularExpression(
            '#id="bk-t-tooltip"[^>]*role="tooltip"|role="tooltip"[^>]*id="bk-t-tooltip"#',
            $html
        );
        static::assertStringContainsString('&lt;b&gt;Hint&lt;/b&gt;', $html);
        static::assertStringNotContainsString('<b>Hint', $html);
        static::assertStringNotContainsString(
            'bk-has-tooltip',
            $this->render(Text::make('x')->key('t')->tooltip('')->toDefinition())
        );
    }

    /** @throws \Throwable */
    public function testTooltipAndCopyWorkOnBadges(): void
    {
        $html = $this->render(
            Text::make('AB')
                ->key('t')
                ->badge()
                ->tooltip('Hint')
                ->copyable()
                ->toDefinition()
        );

        static::assertStringContainsString('bk-badge', $html);
        static::assertStringContainsString('bk-tooltip', $html);
        static::assertStringContainsString('bk-copy-btn', $html);
    }
}
