<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/**
 * Fluent base of every configurable component. Builders are not services.
 * Each concrete builder declares its own make(), which calls setUp().
 *
 * @api
 */
abstract class ComponentBuilder
{
    private ?ComponentKey $key = null;

    protected function __construct()
    {
    }

    /** @throws \InvalidArgumentException */
    public function key(string $key): static
    {
        $this->key = new ComponentKey($key);

        return $this;
    }

    public function getKey(): ?ComponentKey
    {
        return $this->key;
    }

    /** @param \Closure(static): mixed $callback */
    // @mago-expect lint:no-boolean-flag-parameter
    public function when(bool $condition, \Closure $callback): static
    {
        if ($condition) {
            $callback($this);
        }

        return $this;
    }

    /** Defaults of a builder. Subclasses override it. */
    protected function setUp(): void
    {
    }
}
