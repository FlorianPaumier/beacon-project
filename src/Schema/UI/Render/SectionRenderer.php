<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\SectionDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Twig\Environment;

/** @api */
final readonly class SectionRenderer implements DefinitionRenderer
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
        return $definition instanceof SectionDefinition;
    }

    /** @throws \Throwable */
    #[\Override]
    public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof SectionDefinition) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', self::class, $definition::class));
        }

        $path = $this->rendering->path($definition);
        $subject = \sprintf('Section "%s"', $path->value);

        if ($this->rendering->isHidden($definition, $subject, $context)) {
            return '';
        }

        $scope = $this->values->scope($subject, $context);
        $heading = $scope->label('heading', $definition->heading);
        $hasHeading = null !== $heading && '' !== $heading;
        $level = $this->rendering->level();
        // Only a section that shows a heading moves its children down.
        $below = $hasHeading ? $level->deeper() : $level;
        $slots = $definition->slots();

        return $this->twig->render('@BeaconAdmin/render/section.html.twig', [
            'id' => $path->htmlId(),
            'heading' => $hasHeading ? $heading : null,
            'headingTag' => $level->tag(),
            'description' => $scope->label('description', $definition->description),
            'columns' => $definition->columns,
            'header' => $this->rendering->children($slots->header, $path, $below, $context),
            'body' => $this->rendering->children($slots->default, $path, $below, $context),
            'footer' => $this->rendering->children($slots->footer, $path, $below, $context),
        ]);
    }
}
