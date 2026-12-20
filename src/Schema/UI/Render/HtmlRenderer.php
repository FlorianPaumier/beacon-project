<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\HtmlDefinition;
use Devgeek\BeaconAdmin\Shared\Application\Port\HtmlSanitizer;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Twig\Environment;

/**
 * The only way developer HTML reaches the page: the content (a string, or what a closure returns) is
 * sanitized by the HtmlSanitizer port, and only the result is printed unescaped.
 *
 * @api
 */
final readonly class HtmlRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private DefinitionValues $values,
        private ComponentRendering $rendering,
        private HtmlSanitizer $sanitizer
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof HtmlDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof HtmlDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);
        $subject = \sprintf('Html "%s"', $path->value);

        if ($this->rendering->isHidden($definition, $subject, $context)) {
            return '';
        }

        $html = $this->sanitizer->sanitize(
            $this->values->scope($subject, $context)->nullableString('content', $definition->content) ?? ''
        );

        if ('' === trim($html)) {
            return '';
        }

        return $this->twig->render('@BeaconAdmin/render/html.html.twig', [
            'id' => $path->htmlId(),
            'html' => $html,
        ]);
    }
}
