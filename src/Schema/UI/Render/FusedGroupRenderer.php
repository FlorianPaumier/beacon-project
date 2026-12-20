<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\FusedGroupDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Twig\Environment;

/** @api */
final readonly class FusedGroupRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private DefinitionValues $values,
        private ComponentRendering $rendering
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof FusedGroupDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof FusedGroupDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);
        $subject = \sprintf('FusedGroup "%s"', $path->value);

        if ($this->rendering->isHidden($definition, $subject, $context)) {
            return '';
        }

        $scope = $this->values->scope($subject, $context);
        $label = $scope->label('label', $definition->label);
        $help = $scope->label('helperText', $definition->helperText);
        $slots = $definition->slots();
        $columns = $definition->columns ?? ResponsiveValue::of(max(1, \count($slots->default)));

        return $this->twig->render('@BeaconAdmin/render/fused-group.html.twig', [
            'id' => $path->htmlId(),
            'label' => '' === $label ? null : $label,
            'help' => '' === $help ? null : $help,
            'style' => PlacementStyle::responsive('columns', $columns),
            'container' => [] !== $columns->container,
            'body' => $this->rendering->children(
                [...$slots->header, ...$slots->default, ...$slots->footer],
                $path,
                $this->rendering->level(),
                $context,
                columns: $columns
            ),
        ]);
    }
}
