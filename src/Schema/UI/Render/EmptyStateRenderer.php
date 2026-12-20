<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\EmptyStateDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Devgeek\BeaconAdmin\Shared\UI\Render\InvalidDefinitionValue;
use Twig\Environment;

/** @api */
final readonly class EmptyStateRenderer implements DefinitionRenderer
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
        return $definition instanceof EmptyStateDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof EmptyStateDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);
        $subject = \sprintf('Empty state "%s"', $path->value);

        if ($this->rendering->isHidden($definition, $subject, $context)) {
            return '';
        }

        $scope = $this->values->scope($subject, $context);
        $heading = $scope->label('heading', $definition->heading);

        if (null === $heading || '' === $heading) {
            throw InvalidDefinitionValue::returned($subject, 'heading', 'a non-empty string', $heading);
        }

        return $this->twig->render('@BeaconAdmin/render/empty-state.html.twig', [
            'id' => $path->htmlId(),
            'classes' => trim(
                'bk-component'
                .($definition->compact ? ' bk-empty-compact' : '')
                .($definition->contained ? '' : ' bk-empty-plain')
            ),
            'icon' => $definition->icon,
            'heading' => $heading,
            'description' => $scope->label('description', $definition->description),
            'footer' => $this->rendering->fragment($this->rendering->children(
                $definition->slots()->footer,
                $path,
                $this->rendering->level(),
                $context
            )),
        ]);
    }
}
