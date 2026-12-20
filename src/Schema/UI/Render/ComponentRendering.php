<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Render;

use Devgeek\BeaconAdmin\Schema\Application\ResolveVisibility;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\Disableable;
use Devgeek\BeaconAdmin\Schema\Domain\HeadingLevel;
use Devgeek\BeaconAdmin\Schema\Domain\Placeable;
use Devgeek\BeaconAdmin\Schema\Domain\ResponsiveValue;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Shared\Domain\Alignment;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;
use Devgeek\BeaconAdmin\Shared\Domain\VerticalAlignment;
use Devgeek\BeaconAdmin\Shared\Domain\Width;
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
// @mago-expect lint:cyclomatic-complexity,too-many-methods
final readonly class ComponentRendering
{
    public function __construct(
        private DefinitionValues $values,
        private DefinitionExtension $registry,
        private RenderTrail $trail,
        private Environment $twig,
        private ResolveVisibility $visibility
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

        return
            $this->visibility->isHiddenByRules($visibility, $context)
            || $this->visibility->isHiddenByChildren($definition, $context)
        ;
    }

    /**
     * Whether the component itself is disabled, by its flag or an operation or state rule. A renderer that
     * lays out parts it renders itself, such as the panels of tabs, asks for each part.
     *
     * @throws \Throwable
     */
    public function isDisabled(Disableable $definition, string $subject, EvaluationContext $context): bool
    {
        $disablement = $definition->disablement();

        return
            $this->values->scope($subject, $context)->bool('disabled', $disablement->disabled)
            || $this->visibility->isDisabledByRules($disablement, $context)
        ;
    }

    /** The absolute key of a component rendered at the current position. */
    public function path(ComponentDefinition $definition): ComponentPath
    {
        return $this->trail->parent()->child($definition->key());
    }

    /**
     * Where the keys of the component's children start: its own path, or the current parent when its key is
     * not inherited. Pass it to children() so rendered keys and ids equal those the walker and locator use.
     */
    public function base(ComponentDefinition $definition): ComponentPath
    {
        return $this->trail->parent()->base($definition);
    }

    /**
     * Runs a render inside a state container, such as a schema's state path resolved against the current one.
     *
     * @template T
     *
     * @param \Closure(): T $render
     *
     * @return T
     *
     * @throws \Throwable whatever the render throws, or \InvalidArgumentException when the path climbs above the root
     */
    public function within(?StatePath $path, \Closure $render): mixed
    {
        $container = $this->trail->container();
        $previous = $this->trail->moveTo($path?->resolve($container) ?? $container);

        try {
            return $render();
        } finally {
            $this->trail->moveTo($previous);
        }
    }

    /** The heading level of the current position. */
    public function level(): HeadingLevel
    {
        return $this->trail->level();
    }

    /** The columns of the grid the component being rendered sits in, or null outside a multi-column grid. */
    public function columns(): ?ResponsiveValue
    {
        return $this->trail->columns();
    }

    /** Rendered children as safe markup for a template, or null when there are none. */
    public function fragment(string $html): ?Markup
    {
        return '' === $html ? null : new Markup($html, 'UTF-8');
    }

    /**
     * Renders children, in the given order, through the same registry as bk_render(). A child with a
     * placement is wrapped in a grid cell; in a flex row, each child is wrapped in a flex item.
     * $columns are those of the grid the children sit in: a child schema without its own inherits them.
     *
     * @param list<object> $children
     *
     * @throws \Throwable
     */
    // @mago-expect lint:excessive-parameter-list
    public function children(
        array $children,
        ComponentPath $parent,
        HeadingLevel $level,
        EvaluationContext $context,
        bool $flex = false,
        ?ResponsiveValue $columns = null
    ): string {
        $previous = $this->trail->enter(
            $parent,
            $level,
            null !== $columns && PlacementStyle::isMultiple($columns) ? $columns : null
        );
        $html = '';

        try {
            foreach ($children as $child) {
                // The descendants of a child with a state path sit in it, as in ComponentWalker.
                $rendered = $this->within(
                    $child instanceof ComponentDefinition ? $child->statePath() : null,
                    /** @throws \Throwable */
                    fn (): string => $this->registry->render($child, $context)
                );
                $html .= $this->wrap($child, $this->decorate($child, $rendered, $context), $flex, $context);
            }
        } finally {
            $this->trail->leave($previous);
        }

        return $html;
    }

    /**
     * Puts what the browser needs around a rendered child: a disabled state, which disables every control
     * inside, and the data of its browser rule, its path resolved to an absolute state path against the
     * container the child sits in. A child with neither is returned as it is. A hidden child is empty and
     * stays so.
     *
     * @throws \Throwable
     */
    private function decorate(object $child, string $html, EvaluationContext $context): string
    {
        if ('' === $html || !$child instanceof ComponentDefinition) {
            return $html;
        }

        $disabled =
            $child instanceof Disableable
            && $this->isDisabled($child, \sprintf('Component "%s"', $this->path($child)->value), $context);

        $browser = $child->visibility()->browser;

        if (!$disabled && null === $browser) {
            return $html;
        }

        return $this->twig->render('@BeaconAdmin/render/conditional.html.twig', [
            'body' => $html,
            'disabled' => $disabled,
            'rule' => $browser?->resolve($this->trail->container())->toArray(),
        ]);
    }

    /** @throws \Throwable */
    // @mago-expect lint:no-boolean-flag-parameter
    private function wrap(object $child, string $html, bool $flex, EvaluationContext $context): string
    {
        $placement = $child instanceof Placeable ? $child->placement() : null;

        if ('' === $html) {
            return '';
        }

        $modifiers = '';

        if (null !== $placement) {
            $scope = $this->values->scope(\sprintf('Placement in "%s"', $this->trail->parent()->value), $context);
            $modifiers = PlacementStyle::modifiers(
                null === $placement->alignment
                    ? null
                    : $scope->enum('alignment', Alignment::class, $placement->alignment),
                null === $placement->width ? null : $scope->enum('width', Width::class, $placement->width),
                null === $placement->verticalAlignment
                    ? null
                    : $scope->enum('verticalAlignment', VerticalAlignment::class, $placement->verticalAlignment)
            );
        }

        if ($flex) {
            return $this->twig->render('@BeaconAdmin/render/flex-item.html.twig', [
                'body' => $html,
                'grow' => $placement->grow ?? true,
                'modifiers' => $modifiers,
            ]);
        }

        if (null === $placement || !$placement->isPlaced()) {
            return $html;
        }

        return $this->twig->render('@BeaconAdmin/render/cell.html.twig', [
            'body' => $html,
            'full' => $placement->full,
            'style' => PlacementStyle::cell($placement),
            'modifiers' => $modifiers,
        ]);
    }
}
