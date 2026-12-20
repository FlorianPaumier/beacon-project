<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Application;

use Devgeek\BeaconAdmin\Schema\Domain\InvalidStateValue;
use Devgeek\BeaconAdmin\Schema\Domain\StatePath;
use Devgeek\BeaconAdmin\Schema\Domain\StateReader;
use Devgeek\BeaconAdmin\Schema\Domain\StateTree;
use Devgeek\BeaconAdmin\Schema\Domain\StateWriter;

/**
 * The state of one request, shared by every view made with within(). Relative paths resolve
 * against the container of the view.
 *
 * @api
 */
// @mago-expect lint:cyclomatic-complexity,too-many-methods
final class StateStore implements StateReader, StateWriter
{
    private function __construct(
        private readonly \stdClass $box,
        private readonly StatePath $container
    ) {
    }

    public static function from(StateTree $tree): self
    {
        $box = new \stdClass();
        $box->tree = $tree;

        return new self($box, StatePath::root());
    }

    /** A view of the same state whose relative paths start at the container. */
    public function within(StatePath $container): self
    {
        return new self($this->box, $container);
    }

    public function tree(): StateTree
    {
        \assert($this->box->tree instanceof StateTree, description: 'the tree is filled before it is read');

        return $this->box->tree;
    }

    #[\Override]
    public function get(string $path): mixed
    {
        return $this->tree()->get($this->resolve($path));
    }

    #[\Override]
    public function has(string $path): bool
    {
        return $this->tree()->has($this->resolve($path));
    }

    #[\Override]
    public function set(string $path, mixed $value): void
    {
        $this->box->tree = $this->tree()->with($this->resolve($path), $value);
    }

    #[\Override]
    public function string(string $path): ?string
    {
        // @mago-expect analysis:mixed-assignment
        $value = $this->get($path);

        return null === $value || \is_string($value)
            ? $value
            : throw InvalidStateValue::at($path, 'a string or null', $value);
    }

    #[\Override]
    public function integer(string $path): ?int
    {
        // @mago-expect analysis:mixed-assignment
        $value = $this->get($path);

        return null === $value || \is_int($value)
            ? $value
            : throw InvalidStateValue::at($path, 'an integer or null', $value);
    }

    #[\Override]
    public function boolean(string $path): ?bool
    {
        // @mago-expect analysis:mixed-assignment
        $value = $this->get($path);

        return null === $value || \is_bool($value)
            ? $value
            : throw InvalidStateValue::at($path, 'a bool or null', $value);
    }

    #[\Override]
    public function date(string $path): ?\DateTimeImmutable
    {
        // @mago-expect analysis:mixed-assignment
        $value = $this->get($path);

        if (null === $value) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value);
        }

        if (\is_string($value)) {
            try {
                return new \DateTimeImmutable($value);
            } catch (\Exception) {
                throw InvalidStateValue::at($path, 'a date', $value);
            }
        }

        throw InvalidStateValue::at($path, 'a date, a date string or null', $value);
    }

    #[\Override]
    public function enum(string $path, string $enum): ?\BackedEnum
    {
        // @mago-expect analysis:mixed-assignment
        $value = $this->get($path);

        if (null === $value) {
            return null;
        }

        if ($value instanceof $enum) {
            return $value;
        }

        // @mago-expect analysis:possibly-static-access-on-interface
        $case = \is_string($value) || \is_int($value) ? $enum::tryFrom($value) : null;

        return $case ?? throw InvalidStateValue::at($path, 'a case or value of '.$enum, $value);
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function filled(string $path): bool
    {
        // @mago-expect analysis:mixed-assignment
        $value = $this->get($path);

        return null !== $value && '' !== $value && [] !== $value;
    }

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function blank(string $path): bool
    {
        return !$this->filled($path);
    }

    /** @throws \InvalidArgumentException */
    private function resolve(string $path): StatePath
    {
        return StatePath::parse($path)->resolve($this->container);
    }
}
