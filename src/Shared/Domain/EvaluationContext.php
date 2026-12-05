<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * What a caller offers to the closures it evaluates.
 *
 * @api
 */
final readonly class EvaluationContext
{
    /**
     * @param array<class-string, object> $typed
     * @param array<string, mixed>        $named
     * @param array<string, \Closure>     $lazy
     */
    private function __construct(
        public ?ComponentKey $key,
        private array $typed = [],
        private array $named = [],
        private array $lazy = [],
    ) {
    }

    public static function empty(?ComponentKey $key = null): self
    {
        return new self($key);
    }

    /** Matched by parameter type. One object per class: the last one wins. */
    public function withTyped(object $object): self
    {
        return new self($this->key, [...$this->typed, $object::class => $object], $this->named, $this->lazy);
    }

    /** Matched by parameter name. */
    public function withNamed(string $name, mixed $value): self
    {
        $lazy = $this->lazy;
        unset($lazy[$name]);

        return new self($this->key, $this->typed, [...$this->named, $name => $value], $lazy);
    }

    /** Matched by parameter name. The supplier only runs when a closure asks for the name. */
    public function withLazy(string $name, \Closure $supplier): self
    {
        $named = $this->named;
        unset($named[$name]);

        return new self($this->key, $this->typed, $named, [...$this->lazy, $name => $supplier]);
    }

    /** The object of exactly this class, else the only one that is an instance of it. */
    public function typed(string $class): ?object
    {
        if (\array_key_exists($class, $this->typed)) {
            return $this->typed[$class];
        }

        $matches = array_filter($this->typed, static fn (object $object): bool => $object instanceof $class);

        return 1 === \count($matches) ? array_values($matches)[0] : null;
    }

    /** More than one typed object is an instance of the class, and none is of exactly that class. */
    public function isAmbiguous(string $class): bool
    {
        if (\array_key_exists($class, $this->typed)) {
            return false;
        }

        return \count(array_filter($this->typed, static fn (object $object): bool => $object instanceof $class)) > 1;
    }

    public function has(string $name): bool
    {
        return \array_key_exists($name, $this->named) || \array_key_exists($name, $this->lazy);
    }

    public function named(string $name): mixed
    {
        // shortcut: suppliers run on every ask. Memoize when a costly supplier appears.
        return \array_key_exists($name, $this->lazy) ? ($this->lazy[$name])() : $this->named[$name] ?? null;
    }
}
