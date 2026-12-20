<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Testing\UI;

use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Assertions on the text a schema renders. Part of {@see AssertsSchemas}.
 *
 * @api
 *
 * @phpstan-require-extends KernelTestCase
 */
trait AssertsRenderedText
{
    use RendersDefinitions;

    /**
     * Fails unless a heading tag (h1 to h6, or the paragraph used past level six) holds exactly the text.
     *
     * @throws \Throwable
     */
    protected function assertHeadingShown(
        SchemaDefinition $schema,
        string $heading,
        ?EvaluationContext $context = null
    ): void {
        static::assertTrue(
            $this->hasHeading($this->renderDefinition($schema, $context), $heading),
            \sprintf('Heading "%s" is not shown.', $heading)
        );
    }

    /** @throws \Throwable */
    protected function assertHeadingNotShown(
        SchemaDefinition $schema,
        string $heading,
        ?EvaluationContext $context = null
    ): void {
        static::assertFalse(
            $this->hasHeading($this->renderDefinition($schema, $context), $heading),
            \sprintf('Heading "%s" is shown.', $heading)
        );
    }

    /**
     * Fails unless the text appears in the rendered schema, tags removed and entities decoded.
     *
     * @throws \Throwable
     */
    protected function assertTextShown(SchemaDefinition $schema, string $text, ?EvaluationContext $context = null): void
    {
        static::assertStringContainsString(
            $text,
            $this->visibleText($this->renderDefinition($schema, $context)),
            \sprintf('Text "%s" is not shown.', $text)
        );
    }

    /** @throws \Throwable */
    protected function assertTextNotShown(
        SchemaDefinition $schema,
        string $text,
        ?EvaluationContext $context = null
    ): void {
        static::assertStringNotContainsString(
            $text,
            $this->visibleText($this->renderDefinition($schema, $context)),
            \sprintf('Text "%s" is shown.', $text)
        );
    }

    private function hasHeading(string $html, string $heading): bool
    {
        $escaped = preg_quote(htmlspecialchars($heading, \ENT_QUOTES), delimiter: '#');

        return 1 === preg_match('#<(h[1-6]|p)(?:\s[^>]*)?>\s*'.$escaped.'\s*</\1>#', $html);
    }

    private function visibleText(string $html): string
    {
        return html_entity_decode(strip_tags($html), \ENT_QUOTES | \ENT_HTML5);
    }
}
