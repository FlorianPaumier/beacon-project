<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Application;

/**
 * Calls a closure of a state declaration: a hook, a transform or a flag. By default the
 * arguments go in by position; a host passes its own caller, such as one that resolves
 * parameters through the ValueEvaluator.
 *
 * @api
 */
final readonly class HookInvoker
{
    /** @param (\Closure(\Closure, StateStore, list<mixed>): mixed)|null $caller */
    public function __construct(
        private ?\Closure $caller = null,
    ) {
    }

    /**
     * @param list<mixed> $arguments by position: the value and the store, the value, or the store
     */
    public function __invoke(\Closure $hook, StateStore $store, array $arguments = []): mixed
    {
        return null === $this->caller ? $hook(...$arguments) : ($this->caller)($hook, $store, $arguments);
    }
}
