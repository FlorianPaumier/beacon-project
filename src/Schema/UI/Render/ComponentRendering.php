<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\HeadingLevel;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Devgeek\BeaconAdmin\Shared\UI\Twig\DefinitionExtension;
use Twig\Markup;

/**
 * What the layout renderers share: visibility, absolute keys and the recursion through bk_render().
 * Renderers of other contexts may use it for their own components.
 *
 * @api
 */
final readonly class ComponentRendering
{
    public function __construct(
        private DefinitionValues $values,
        private DefinitionExtension $registry,
        private RenderTrail $trail,
    ) {
    }

    /**
     * Hidden if "hidden" is true or "visible" is false. "visible" is not evaluated once "hidden" decides.
     *
     * @throws \Throwable
     */
    public function isHidden(ComponentDefinition $definition, string $subject, EvaluationContext $context): bool
    {
        $scope = $this->values->scope($subject, $context);
        $visibility = $definition->visibility();

        return $scope->bool('hidden', $visibility->hidden) || !$scope->bool('visible', $visibility->visible);
    }

    /** The absolute key of a component rendered at the current position. */
    public function path(ComponentDefinition $definition): ComponentPath
    {
        return $this->trail->parent()->child($definition->key());
    }

    /** The heading level of the current position. */
    public function level(): HeadingLevel
    {
        return $this->trail->level();
    }

    /** Rendered children as safe markup for a template, or null when there are none. */
    public function fragment(string $html): ?Markup
    {
        return '' === $html ? null : new Markup($html, 'UTF-8');
    }

    /**
     * Renders children, in the given order, through the same registry as bk_render().
     *
     * @param list<object> $children
     *
     * @throws \Throwable
     */
    public function children(array $children, ComponentPath $parent, HeadingLevel $level, EvaluationContext $context): string
    {
        $previous = $this->trail->enter($parent, $level);
        $html = '';

        try {
            foreach ($children as $child) {
                $html .= $this->registry->render($child, $context);
            }
        } finally {
            $this->trail->leave($previous);
        }

        return $html;
    }
}
