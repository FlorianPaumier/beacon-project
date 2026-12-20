<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\CalloutDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\CalloutStatus;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Twig\Environment;

/** @api */
final readonly class CalloutRenderer implements DefinitionRenderer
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
        return $definition instanceof CalloutDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof CalloutDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);
        $subject = \sprintf('Callout "%s"', $path->value);

        if ($this->rendering->isHidden($definition, $subject, $context)) {
            return '';
        }

        $scope = $this->values->scope($subject, $context);
        $status = $scope->enum('status', CalloutStatus::class, $definition->status);
        $color = null === $definition->color
            ? $status->color()
            : $scope->enum('color', Color::class, $definition->color);
        $slots = $definition->slots();
        $level = $this->rendering->level();

        return $this->twig->render('@BeaconAdmin/render/callout.html.twig', [
            'id' => $path->htmlId(),
            'color' => $color,
            'status' => $status->value,
            'icon' => $definition->icon,
            'role' => $definition->role?->value,
            'heading' => $scope->label('heading', $definition->heading),
            'description' => $scope->label('description', $definition->description),
            'controls' => $this->rendering->fragment($this->rendering->children(
                $slots->header,
                $path,
                $level,
                $context
            )),
            'footer' => $this->rendering->fragment($this->rendering->children($slots->footer, $path, $level, $context)),
        ]);
    }
}
