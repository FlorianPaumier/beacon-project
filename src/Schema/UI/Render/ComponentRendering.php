<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Application\ResolveVisibility;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\Disableable;
use Devgeek\BeaconAdmin\Schema\Domain\HeadingLevel;
use Devgeek\BeaconAdmin\Schema\Domain\Placeable;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionValues;
use Devgeek\BeaconAdmin\Shared\UI\Twig\DefinitionExtension;
use Twig\Environment;
use Twig\Markup;

/**
 * What the layout renderers share: visibility, absolute keys and the recursion through bk_render().
 * Renderers of other contexts may use it for their own components.
 *
 * @api
 */
// @mago-expect lint:cyclomatic-complexity
final readonly class ComponentRendering
{
    public function __construct(
        private DefinitionValues $values,
        private DefinitionExtension $registry,
        private RenderTrail $trail,
        private Environment $twig,
        private ResolveVisibility $visibility,
    ) {
    }

    /**
     * Hidden if "hidden" is true or "visible" is false ("visible" is not evaluated once "hidden" decides), if an
     * operation or state rule hides it, or if it hides when no child is shown and none is. A hidden component
     * renders nothing, so its children are never evaluated.
     *
     * @throws \Throwable
     */
    public function isHidden(ComponentDefinition $definition, string $subject, EvaluationContext $context): bool
    {
        $scope = $this->values->scope($subject, $context);
        $visibility = $definition->visibility();

        if ($scope->bool('hidden', $visibility->hidden) || !$scope->bool('visible', $visibility->visible)) {
            return true;
        }

        return $this->visibility->isHiddenByRules($visibility, $context) || $this->visibility->isHiddenByChildren($definition, $context);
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
     * Renders children, in the given order, through the same registry as bk_render(). A child with a
     * placement is wrapped in a grid cell; in a flex row, each child is wrapped in a flex item.
     *
     * @param list<object> $children
     *
     * @throws \Throwable
     */
    public function children(array $children, ComponentPath $parent, HeadingLevel $level, EvaluationContext $context, bool $flex = false): string
    {
        $previous = $this->trail->enter($parent, $level);
        $html = '';

        try {
            foreach ($children as $child) {
                $html .= $this->wrap($child, $this->decorate($child, $this->registry->render($child, $context), $context), $flex);
            }
        } finally {
            $this->trail->leave($previous);
        }

        return $html;
    }

    /**
     * Puts what the browser needs around a rendered child: a disabled state, which disables every control
     * inside, and the data of its browser rule. A child with neither is returned as it is. A hidden child
     * is empty and stays so.
     *
     * @throws \Throwable
     */
    private function decorate(object $child, string $html, EvaluationContext $context): string
    {
        if ('' === $html || !$child instanceof ComponentDefinition) {
            return $html;
        }

        $disabled = false;

        if ($child instanceof Disableable) {
            $disablement = $child->disablement();
            $scope = $this->values->scope(\sprintf('Component "%s"', $this->path($child)->value), $context);
            $disabled = $scope->bool('disabled', $disablement->disabled) || $this->visibility->isDisabledByRules($disablement, $context);
        }

        $browser = $child->visibility()->browser;

        if (!$disabled && null === $browser) {
            return $html;
        }

        return $this->twig->render('@BeaconAdmin/render/conditional.html.twig', ['body' => $html, 'disabled' => $disabled, 'rule' => $browser?->toArray()]);
    }

    /**
     * @throws \Twig\Error\LoaderError
     * @throws \Twig\Error\RuntimeError
     * @throws \Twig\Error\SyntaxError
     */
    // @mago-expect lint:no-boolean-flag-parameter
    private function wrap(object $child, string $html, bool $flex): string
    {
        $placement = $child instanceof Placeable ? $child->placement() : null;

        if ('' === $html) {
            return '';
        }

        if ($flex) {
            return $this->twig->render('@BeaconAdmin/render/flex-item.html.twig', ['body' => $html, 'grow' => $placement->grow ?? true]);
        }

        if (null === $placement || !$placement->isPlaced()) {
            return $html;
        }

        return $this->twig->render('@BeaconAdmin/render/cell.html.twig', ['body' => $html, 'full' => $placement->full, 'style' => PlacementStyle::cell($placement)]);
    }
}
