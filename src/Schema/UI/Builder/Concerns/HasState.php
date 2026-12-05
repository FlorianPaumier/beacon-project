<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\StatePolicy;

/**
 * Declarations of a builder that owns a value: where it lives, its default, its hooks and
 * what happens to it on the way out. A field builder maps them to a HoldsState definition.
 *
 * @api
 */
trait HasState
{
    private ?string $statePath = null;

    private mixed $defaultState = null;

    private ?\Closure $afterStateHydrated = null;

    private ?\Closure $dehydrateStateUsing = null;

    private bool|\Closure $dehydrated = true;

    private bool $dehydratedWhenHidden = false;

    /** Absolute ("/data.price") or relative to the container. */
    public function statePath(?string $path): static
    {
        $this->statePath = $path;

        return $this;
    }

    /** The value used when the source has none at the path. It must survive JSON: it goes to the browser. */
    public function default(mixed $state): static
    {
        $this->defaultState = $state;

        return $this;
    }

    /** @param \Closure|null $callback runs once the whole tree is filled, children first: receives the value and a writer */
    public function afterStateHydrated(?\Closure $callback): static
    {
        $this->afterStateHydrated = $callback;

        return $this;
    }

    /** Turns the value into what the caller receives. */
    public function dehydrateStateUsing(?\Closure $callback): static
    {
        $this->dehydrateStateUsing = $callback;

        return $this;
    }

    /** False keeps the value out of the returned data. */
    public function dehydrated(bool|\Closure $condition = true): static
    {
        $this->dehydrated = $condition;

        return $this;
    }

    /** Keeps the value in the returned data although the component is hidden. */
    public function dehydratedWhenHidden(bool $condition = true): static
    {
        $this->dehydratedWhenHidden = $condition;

        return $this;
    }

    public function getStatePath(): ?string
    {
        return $this->statePath;
    }

    public function getDefaultState(): mixed
    {
        return $this->defaultState;
    }

    public function getAfterStateHydrated(): ?\Closure
    {
        return $this->afterStateHydrated;
    }

    public function getDehydrateStateUsing(): ?\Closure
    {
        return $this->dehydrateStateUsing;
    }

    /** @throws \InvalidArgumentException */
    protected function toStatePath(): ?StatePath
    {
        return null === $this->statePath ? null : StatePath::parse($this->statePath);
    }

    /** @param bool|\Closure $disabled whether the component is disabled, from the builder that knows */
    protected function toStatePolicy(bool|\Closure $disabled = false): StatePolicy
    {
        return new StatePolicy(
            dehydrated: $this->dehydrated,
            disabled: $disabled,
            dehydratedWhenHidden: $this->dehydratedWhenHidden,
        );
    }
}
