<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\HeadingLevel;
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
        private ComponentRendering $rendering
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
        // The heading is the toggle: no heading, nothing to click. An aside section never collapses.
        $collapsible = $hasHeading && !$definition->aside && $scope->bool('collapsible', $definition->collapsible);
        $id = $path->htmlId();
        $multiple = PlacementStyle::isMultiple($definition->columns);

        return $this->twig->render('@BeaconAdmin/render/section.html.twig', [
            'id' => $id,
            'headingId' => $id.'-heading',
            'contentId' => $id.'-content',
            'heading' => $hasHeading ? $heading : null,
            'headingTag' => $level->tag(),
            'description' => $scope->label('description', $definition->description),
            'collapsible' => $collapsible,
            'collapsed' => $collapsible && $scope->bool('collapsed', $definition->collapsed),
            'storageKey' => $collapsible && $definition->persistCollapsed ? 'beacon:section:'.$id : null,
            'modifiers' => $this->modifiers($definition),
            'columns_container' => [] !== $definition->columns->container,
            'columns_style' => $multiple ? PlacementStyle::responsive('columns', $definition->columns) : null,
            'icon' => $hasHeading ? $definition->icon : null,
            ...$this->outerSlots($definition, $path, $below, $context),
            'header' => $this->rendering->children($slots->header, $path, $below, $context),
            'body' => $this->rendering->children(
                $slots->default,
                $path,
                $below,
                $context,
                columns: $multiple ? $definition->columns : null
            ),
            'footer' => $this->rendering->children($slots->footer, $path, $below, $context),
        ]);
    }

    /**
     * The rendered slots around the heading and the content.
     *
     * @return array<string, string>
     *
     * @throws \Throwable
     */
    private function outerSlots(
        SectionDefinition $definition,
        ComponentPath $path,
        HeadingLevel $level,
        EvaluationContext $context
    ): array {
        $slots = $definition->slots();

        return [
            'before_label' => $this->rendering->children(
                $slots->in(SectionDefinition::BEFORE_LABEL),
                $path,
                $level,
                $context
            ),
            'after_label' => $this->rendering->children(
                $slots->in(SectionDefinition::AFTER_LABEL),
                $path,
                $level,
                $context
            ),
            'above_content' => $this->rendering->children(
                $slots->in(SectionDefinition::ABOVE_CONTENT),
                $path,
                $level,
                $context
            ),
            'below_content' => $this->rendering->children(
                $slots->in(SectionDefinition::BELOW_CONTENT),
                $path,
                $level,
                $context
            ),
        ];
    }

    /** Class modifiers from a closed list, each with a leading space. */
    private function modifiers(SectionDefinition $definition): string
    {
        $modifiers = $definition->aside
            ? ['aside', ...$definition->style->modifiers()]
            : $definition->style->modifiers();

        return implode('', array_map(static fn (string $modifier): string => ' bk-section--'.$modifier, $modifiers));
    }
}
