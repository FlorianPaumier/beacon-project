<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Application;

use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentPath;
use Devgeek\BeaconAdmin\Schema\Domain\Disableable;
use Devgeek\BeaconAdmin\Schema\Domain\Disablement;
use Devgeek\BeaconAdmin\Schema\Domain\HoldsState;
use Devgeek\BeaconAdmin\Schema\Domain\Operation;
use Devgeek\BeaconAdmin\Schema\Domain\SchemaDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\StateReader;
use Devgeek\BeaconAdmin\Schema\Domain\Visibility;
use Devgeek\BeaconAdmin\Schema\Domain\VisibilityPass;
use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\EvaluationContext;

/**
 * Decides what is hidden and disabled. The operation is the context's Operation and state is read
 * through its StateReader. Hiding and disabling are not authorization: check an Authorizer too.
 *
 * resolve() walks a schema once and combines parents: a hidden parent hides its descendants without
 * evaluating them, a disabled parent disables them. A layout with hiddenWhenAllChildrenHidden is hidden
 * when it has no visible child, none at all included. isHiddenWithin() and isDisabledWithin() apply the
 * same rules to one component and its ancestors, for a host that looks up a single component.
 *
 * @api
 */
// @mago-expect lint:cyclomatic-complexity,too-many-methods,kan-defect
final readonly class ResolveVisibility
{
    public function __construct(
        private ValueEvaluator $evaluator
    ) {
    }

    /**
     * Hidden by its own conditions or, when it asks for it, because no child is shown. Parents are not looked at.
     *
     * @throws \Throwable
     */
    public function isHidden(ComponentDefinition $definition, EvaluationContext $context): bool
    {
        $visibility = $definition->visibility();

        return
            $this->isHiddenByValues($visibility, $context)
            || $this->isHiddenByRules($visibility, $context)
            || $this->isHiddenByChildren($definition, $context)
        ;
    }

    /**
     * Whether "hidden" is true or "visible" is false, as a closure answers.
     *
     * @throws \Throwable
     */
    public function isHiddenByValues(Visibility $visibility, EvaluationContext $context): bool
    {
        return
            $this->flag('hidden', $visibility->hidden, $context)
            || !$this->flag('visible', $visibility->visible, $context)
        ;
    }

    /**
     * The conditions that are data: operations and state paths. A visibleOn filter hides the component
     * when the context has no Operation.
     *
     * @throws \LogicException           when a state path is declared and the context has no StateReader
     * @throws \InvalidArgumentException when a state path is malformed
     */
    public function isHiddenByRules(Visibility $visibility, EvaluationContext $context): bool
    {
        $operation = $context->typed(Operation::class);
        $operation = $operation instanceof Operation ? $operation : null;

        if (null !== $operation && $operation->isAmong($visibility->hiddenOn)) {
            return true;
        }

        if ([] !== $visibility->visibleOn && !($operation?->isAmong($visibility->visibleOn) ?? false)) {
            return true;
        }

        if ([] === $visibility->whenTruthy && [] === $visibility->whenFalsy) {
            return false;
        }

        $state = $this->reader($context);

        foreach ($visibility->whenTruthy as $path) {
            if (!$this->truthy($state, $path)) {
                return true;
            }
        }

        foreach ($visibility->whenFalsy as $path) {
            if ($this->truthy($state, $path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the component asks to hide when it has no visible child, and has none.
     *
     * @throws \Throwable
     */
    public function isHiddenByChildren(ComponentDefinition $definition, EvaluationContext $context): bool
    {
        if (!$definition->visibility()->hiddenWhenAllChildrenHidden) {
            return false;
        }

        foreach ($definition->slots()->all() as $child) {
            if (!$this->isHidden($child, $context)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the component or one of its ancestors is hidden, parents first. It stops at the first hidden
     * one, so nothing under a hidden component is evaluated.
     *
     * @param list<ComponentDefinition> $ancestors parents first
     *
     * @throws \Throwable
     */
    public function isHiddenWithin(array $ancestors, ComponentDefinition $definition, EvaluationContext $context): bool
    {
        foreach ([...$ancestors, $definition] as $component) {
            if ($this->isHidden($component, $context)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the component or one of its ancestors is disabled. Ask only about a component that is not
     * hidden (isHiddenWithin()): a hidden subtree is never evaluated.
     *
     * @param list<ComponentDefinition> $ancestors parents first
     *
     * @throws \Throwable
     */
    public function isDisabledWithin(
        array $ancestors,
        ComponentDefinition $definition,
        EvaluationContext $context
    ): bool {
        foreach ([...$ancestors, $definition] as $component) {
            if ($this->isDisabled($component, $context)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the component itself is disabled: its Disablement, or the disabled flag of the value it holds.
     * A disabled parent is the caller's to combine, see resolve() and isDisabledWithin().
     *
     * @throws \Throwable
     */
    public function isDisabled(ComponentDefinition $definition, EvaluationContext $context): bool
    {
        if (
            $definition instanceof HoldsState
            && $this->flag('disabled', $definition->statePolicy()->disabled, $context)
        ) {
            return true;
        }

        if (!$definition instanceof Disableable) {
            return false;
        }

        $disablement = $definition->disablement();

        return
            $this->flag('disabled', $disablement->disabled, $context)
            || $this->isDisabledByRules($disablement, $context)
        ;
    }

    /** The context the rules read: the state, the operation if any and the key of the component. */
    public static function context(
        StateReader $state,
        ?Operation $operation = null,
        ?ComponentKey $key = null
    ): EvaluationContext {
        $context = EvaluationContext::empty($key)->withTyped($state);

        return null === $operation ? $context : $context->withTyped($operation);
    }

    /** Whether the context's operation is one of the disabledOn operations. */
    public function isDisabledByRules(Disablement $disablement, EvaluationContext $context): bool
    {
        $operation = $context->typed(Operation::class);

        return $operation instanceof Operation && $operation->isAmong($disablement->disabledOn);
    }

    /**
     * One pass over the schema. Each closure runs at most once, and not at all under a hidden parent.
     *
     * @throws \Throwable
     */
    public function resolve(SchemaDefinition $schema, EvaluationContext $context): VisibilityPass
    {
        $hidden = [];
        $disabled = [];
        $known = [];
        $this->pass($schema->components, ComponentPath::root(), false, false, $context, $hidden, $disabled, $known);

        return new VisibilityPass($hidden, $disabled, $known);
    }

    /**
     * @param list<ComponentDefinition> $children
     * @param array<string, true>       $hidden
     * @param array<string, true>       $disabled
     * @param array<string, true>       $known
     *
     * @return bool whether every child is hidden
     *
     * @throws \Throwable
     */
    // @mago-expect lint:excessive-parameter-list
    private function pass(
        array $children,
        ComponentPath $parent,
        bool $hiddenAbove,
        bool $disabledAbove,
        EvaluationContext $context,
        array &$hidden,
        array &$disabled,
        array &$known
    ): bool {
        $allHidden = true;

        foreach ($children as $child) {
            $path = $parent->child($child->key());
            $isHidden =
                $hiddenAbove
                || $this->isHiddenByValues($child->visibility(), $context)
                || $this->isHiddenByRules($child->visibility(), $context);
            $isDisabled = $disabledAbove || (!$isHidden && $this->isDisabled($child, $context));
            $childrenHidden = $this->pass(
                $child->slots()->all(),
                $parent->base($child),
                $isHidden,
                $isDisabled,
                $context,
                $hidden,
                $disabled,
                $known
            );

            if (!$isHidden && $child->visibility()->hiddenWhenAllChildrenHidden && $childrenHidden) {
                $isHidden = true;
            }

            $allHidden = $allHidden && $isHidden;
            $known[$path->value] = true;

            if ($isHidden) {
                $hidden[$path->value] = true;
            }

            if ($isDisabled) {
                $disabled[$path->value] = true;
            }
        }

        return $allHidden;
    }

    /** @throws \Throwable */
    private function flag(string $property, bool|\Closure $value, EvaluationContext $context): bool
    {
        // @mago-expect analysis:mixed-assignment
        $result = $this->evaluator->evaluate($value, $context);

        return \is_bool($result)
            ? $result
            : throw new \UnexpectedValueException(\sprintf(
                '"%s" must be a bool, %s given.',
                $property,
                get_debug_type($result)
            ));
    }

    /** @throws \LogicException */
    private function reader(EvaluationContext $context): StateReader
    {
        $reader = $context->typed(StateReader::class);

        return $reader instanceof StateReader
            ? $reader
            : throw new \LogicException('A condition on state needs a StateReader in the evaluation context.');
    }

    /** @throws \InvalidArgumentException */
    private function truthy(StateReader $state, string $path): bool
    {
        // @mago-expect analysis:mixed-operand
        return (bool) $state->get($path);
    }
}
