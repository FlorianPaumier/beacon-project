<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * A definition that owns a value, such as a form field. Its statePath() says where.
 * Form and Infolist definitions implement it; layouts do not.
 *
 * @api
 */
interface HoldsState
{
    /** The value used when the source has none at the path. */
    public function defaultState(): mixed;

    public function statePolicy(): StatePolicy;

    /** Runs on the value after the whole tree is filled: receives the value and a writer, children first. */
    public function afterStateHydrated(): ?\Closure;

    /** Turns the value into what the caller receives: receives the value and returns the new one. */
    public function dehydrateStateUsing(): ?\Closure;
}
