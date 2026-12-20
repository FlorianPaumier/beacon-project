<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Application;

use Devgeek\BeaconAdmin\Schema\Domain\StateDeclaration;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;

/**
 * Builds the data a caller receives from the state: a new tree with only the paths worth
 * keeping. A path is dropped when its component is hidden without dehydratedWhenHidden, is not
 * dehydrated, or is disabled. Hidden is asked first: nothing else is evaluated for a hidden component
 * but its own dehydrated flag when it is kept while hidden. When components share a path, it stays while one of them is kept.
 * Each kept value then goes through its dehydrateStateUsing transform.
 *
 * @api
 */
final readonly class DehydrateState
{
    public function __construct(
        private HookInvoker $invoke = new HookInvoker()
    ) {
    }

    /**
     * @param list<StateDeclaration>                  $declarations parents first
     * @param \Closure(StateDeclaration): bool        $isHidden     whether the component, or an ancestor, is hidden
     * @param (\Closure(StateDeclaration): bool)|null $isDisabled   whether the component, or an ancestor, is disabled; without it, only its own disabled flag is read
     *
     * @throws \InvalidArgumentException
     * @throws \Throwable                whatever a hook or a condition throws
     */
    public function __invoke(
        array $declarations,
        StateTree $state,
        \Closure $isHidden,
        ?\Closure $isDisabled = null
    ): StateTree {
        $reader = StateStore::from($state);
        $result = new StateTree();
        /** @var array<string, true> $written */
        $written = [];

        foreach ($declarations as $declaration) {
            $key = $declaration->path->value;

            // A later component on the same path does not override a value already written.
            if (
                \array_key_exists($key, $written)
                || !$this->isKept($declaration, $reader->within($declaration->path), $isHidden, $isDisabled)
            ) {
                continue;
            }

            // @mago-expect analysis:mixed-assignment
            $value = $state->get($declaration->path);
            $transform = $declaration->definition->dehydrateStateUsing();

            if (null !== $transform) {
                // @mago-expect analysis:mixed-assignment
                $value = ($this->invoke)($transform, $reader->within($declaration->path), [$value]);
            }

            $result = $result->with($declaration->path, $value);
            $written[$key] = true;
        }

        return $result;
    }

    /**
     * @param \Closure(StateDeclaration): bool        $isHidden
     * @param (\Closure(StateDeclaration): bool)|null $isDisabled
     */
    private function isKept(
        StateDeclaration $declaration,
        StateStore $reader,
        \Closure $isHidden,
        ?\Closure $isDisabled
    ): bool {
        $policy = $declaration->definition->statePolicy();

        if ($isHidden($declaration)) {
            return
                $policy->dehydratedWhenHidden
                && $this->flag($policy->dehydrated, $reader)
                && !$this->isDisabled($declaration, $reader, $isDisabled)
            ;
        }

        return $this->flag($policy->dehydrated, $reader) && !$this->isDisabled($declaration, $reader, $isDisabled);
    }

    /** @param (\Closure(StateDeclaration): bool)|null $isDisabled */
    private function isDisabled(StateDeclaration $declaration, StateStore $reader, ?\Closure $isDisabled): bool
    {
        return null === $isDisabled
            ? $this->flag($declaration->definition->statePolicy()->disabled, $reader)
            : $isDisabled($declaration);
    }

    private function flag(bool|\Closure $value, StateStore $reader): bool
    {
        // @mago-expect analysis:mixed-operand
        return \is_bool($value) ? $value : (bool) ($this->invoke)($value, $reader, [$reader]);
    }
}
