<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\GroupDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Twig\Environment;

/** @api */
final readonly class GroupRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private ComponentRendering $rendering
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof GroupDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof GroupDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);

        if ($this->rendering->isHidden($definition, \sprintf('Group "%s"', $path->value), $context)) {
            return '';
        }

        $columns = $definition->columns ?? $this->rendering->columns();
        $multiple = null !== $columns && PlacementStyle::isMultiple($columns);

        return $this->twig->render('@BeaconAdmin/render/group.html.twig', [
            'id' => $path->htmlId(),
            'style' => $multiple ? PlacementStyle::responsive('columns', $columns) : null,
            'container' => null !== $columns && $multiple && [] !== $columns->container,
            'body' => $this->rendering->children(
                [...$definition->slots()->header, ...$definition->slots()->default, ...$definition->slots()->footer],
                $this->rendering->base($definition),
                $this->rendering->level(),
                $context,
                columns: $columns
            ),
        ]);
    }
}
