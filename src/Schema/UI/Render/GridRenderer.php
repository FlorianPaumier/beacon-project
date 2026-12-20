<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\GridDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Twig\Environment;

/** @api */
final readonly class GridRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private ComponentRendering $rendering
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof GridDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof GridDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);

        if ($this->rendering->isHidden($definition, \sprintf('Grid "%s"', $path->value), $context)) {
            return '';
        }

        return $this->twig->render('@BeaconAdmin/render/grid.html.twig', [
            'id' => $path->htmlId(),
            'style' => PlacementStyle::responsive('columns', $definition->columns),
            'container' => [] !== $definition->columns->container,
            'body' => $this->rendering->children(
                [...$definition->slots()->header, ...$definition->slots()->default, ...$definition->slots()->footer],
                $path,
                $this->rendering->level(),
                $context,
                columns: $definition->columns
            ),
        ]);
    }
}
