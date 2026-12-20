<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlot;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Devgeek\BeaconAdmin\Shared\UI\Render\ValueScope;
use Twig\Environment;
use Twig\Markup;

/**
 * Base of the renderer of a custom component: a host extends it, says which definition and which
 * template it handles, and returns the values the template needs. Visibility, ids and the rendering
 * of child slots, fixed and free, are done here. The renderer is tagged "beacon_admin.definition_renderer"
 * automatically.
 *
 * The template receives "component" (the definition), "id" (stable, from the absolute key), "values"
 * (what values() returned) and "slots" (the rendered children, safe to print, by slot name; the
 * template can also call beacon_slot(component, 'name')).
 *
 * @api
 */
abstract class TemplateRenderer implements DefinitionRenderer
{
    public function __construct(
        protected readonly Environment $twig,
        protected readonly DefinitionValues $definitionValues,
        protected readonly ComponentRendering $rendering
    ) {
    }

    /** The Twig template to render, such as "@App/schema/chart.html.twig". It must never come from user input. */
    abstract protected function template(ComponentDefinition $definition): string;

    /** Name of the component in error messages, such as "Chart". */
    // @mago-expect analysis:unused-parameter
    protected function name(ComponentDefinition $definition): string
    {
        return 'Component';
    }

    /**
     * Evaluates the closures of the definition. Keep what the template needs, nothing more.
     *
     * @return array<string, mixed>
     */
    // @mago-expect analysis:unused-parameter
    protected function values(ComponentDefinition $definition, ValueScope $scope, EvaluationContext $context): array
    {
        return [];
    }

    /** @throws \Throwable */
    #[\Override]
    final public function render(object $definition, EvaluationContext $context): string
    {
        if (!$definition instanceof ComponentDefinition || !$this->supports($definition)) {
            throw new \InvalidArgumentException(\sprintf('%s cannot render %s.', static::class, $definition::class));
        }

        $path = $this->rendering->path($definition);
        $subject = \sprintf('%s "%s"', $this->name($definition), $path->value);

        if ($this->rendering->isHidden($definition, $subject, $context)) {
            return '';
        }

        $level = $this->rendering->level();
        $base = $this->rendering->base($definition);
        $slots = [];

        $names = [
            ...array_map(static fn (ChildSlot $slot): string => $slot->value, ChildSlot::cases()),
            ...$definition->slots()->names(),
        ];

        foreach ($names as $name) {
            $slots[$name] = new Markup(
                $this->rendering->children($definition->slots()->in($name), $base, $level, $context),
                'UTF-8'
            );
        }

        return $this->twig->render($this->template($definition), [
            'component' => $definition,
            'id' => $path->htmlId(),
            'values' => $this->values($definition, $this->definitionValues->scope($subject, $context), $context),
            'slots' => $slots,
        ]);
    }
}
