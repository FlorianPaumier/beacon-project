<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Schema\Domain\ChildSlots;
use Devgeek\BeaconAdmin\Schema\Domain\ComponentDefinition;
use Devgeek\BeaconAdmin\Schema\Domain\HoldsState;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\StatePolicy;
use Devgeek\BeaconAdmin\Schema\Domain\Visibility;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/** @internal a field with a state path, standing in for a Form definition */
final readonly class StateField implements ComponentDefinition, HoldsState
{
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        private string $key,
        private string $path,
        private mixed $default = null,
        private StatePolicy $policy = new StatePolicy(),
        private ?\Closure $afterHydrated = null,
        private ?\Closure $dehydrateUsing = null,
        private Visibility $visibility = new Visibility(),
    ) {
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function key(): ComponentKey
    {
        return new ComponentKey($this->key);
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function statePath(): StatePath
    {
        return StatePath::parse($this->path);
    }

    #[\Override]
    public function visibility(): Visibility
    {
        return $this->visibility;
    }

    #[\Override]
    public function slots(): ChildSlots
    {
        return new ChildSlots();
    }

    #[\Override]
    public function defaultState(): mixed
    {
        return $this->default;
    }

    #[\Override]
    public function statePolicy(): StatePolicy
    {
        return $this->policy;
    }

    #[\Override]
    public function afterStateHydrated(): ?\Closure
    {
        return $this->afterHydrated;
    }

    #[\Override]
    public function dehydrateStateUsing(): ?\Closure
    {
        return $this->dehydrateUsing;
    }
}
