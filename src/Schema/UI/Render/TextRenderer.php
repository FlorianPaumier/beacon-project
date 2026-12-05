<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\TextDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\TextSize;
use Devgeek\BeaconAdmin\Schema\Domain\TextWeight;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Twig\Environment;

/** @api */
final readonly class TextRenderer implements DefinitionRenderer
{
    public function __construct(
        private Environment $twig,
        private DefinitionValues $values,
        private ComponentRendering $rendering,
    ) {
    }

    #[\Override]
    public function supports(object $definition): bool
    {
        return $definition instanceof TextDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof TextDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);
        $subject = \sprintf('Text "%s"', $path->value);

        if ($this->rendering->isHidden($definition, $subject, $context)) {
            return '';
        }

        $scope = $this->values->scope($subject, $context);
        $color = null === $definition->color ? null : $scope->enum('color', Color::class, $definition->color);
        $weight = null === $definition->weight ? null : $scope->enum('weight', TextWeight::class, $definition->weight);
        $size = null === $definition->size ? null : $scope->enum('size', TextSize::class, $definition->size);
        $classes = ['bk-component', 'bk-text'];

        if (null !== $color) {
            $classes[] = 'bk-text-colored bk-color-'.$color->value;
        }

        if (null !== $weight) {
            $classes[] = 'bk-text-'.$weight->value;
        }

        if (null !== $size) {
            $classes[] = 'bk-text-'.$size->value;
        }

        $content = $scope->label('content', $definition->content);
        $tooltip = $scope->label('tooltip', $definition->tooltip);

        return $this->twig->render('@BeaconAdmin/render/text.html.twig', [
            'id' => $path->htmlId(),
            'classes' => implode(' ', $classes),
            'inner_classes' => implode(' ', array_slice($classes, offset: 1)),
            'content' => $content,
            'badge' => $definition->badge,
            'color' => $color ?? Color::Primary,
            'copyable' => $scope->bool('copyable', $definition->copyable) && '' !== $content,
            'tooltip' => '' === $tooltip ? null : $tooltip,
        ]);
    }
}
