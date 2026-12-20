<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\FieldsetDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Twig\Environment;

/** @api */
final readonly class FieldsetRenderer implements DefinitionRenderer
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
        return $definition instanceof FieldsetDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof FieldsetDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);
        $subject = \sprintf('Fieldset "%s"', $path->value);

        if ($this->rendering->isHidden($definition, $subject, $context)) {
            return '';
        }

        $scope = $this->values->scope($subject, $context);
        $label = $scope->label('label', $definition->label);
        $slots = $definition->slots();
        $columns = $definition->resolvedColumns();

        return $this->twig->render('@BeaconAdmin/render/fieldset.html.twig', [
            'id' => $path->htmlId(),
            'label' => '' === $label ? null : $label,
            'required' => $scope->bool('required', $definition->required),
            'bordered' => $definition->bordered,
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
