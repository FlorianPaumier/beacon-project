<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\EmbeddedSchemaDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Twig\Environment;

/**
 * Renders the components of an embedded schema in an invisible wrapper, in the columns of the grid it
 * sits in unless it has its own.
 *
 * @api
 */
final readonly class EmbeddedSchemaRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private ComponentRendering $rendering
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof EmbeddedSchemaDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof EmbeddedSchemaDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);

        if ($this->rendering->isHidden($definition, \sprintf('Embedded schema "%s"', $path->value), $context)) {
            return '';
        }

        $columns = $definition->columns ?? $this->rendering->columns();
        $multiple = null !== $columns && PlacementStyle::isMultiple($columns);

        return $this->twig->render('@BeaconAdmin/render/group.html.twig', [
            'id' => $path->htmlId(),
            'style' => $multiple ? PlacementStyle::responsive('columns', $columns) : null,
            'container' => null !== $columns && $multiple && [] !== $columns->container,
            'body' => $this->rendering->children(
                $definition->slots()->default,
                $path,
                $this->rendering->level(),
                $context,
                columns: $columns
            ),
        ]);
    }
}
