<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * Immutable nested values, addressed by absolute state path.
 *
 * @api
 */
// @mago-expect lint:cyclomatic-complexity
final readonly class StateTree
{
    /** @param array<array-key, mixed> $data */
    public function __construct(
        private array $data = []
    ) {
    }

    /** @return array<array-key, mixed> */
    public function toArray(): array
    {
        return $this->data;
    }

    /** @throws \InvalidArgumentException when the path is not absolute */
    public function has(StatePath $path): bool
    {
        $node = $this->data;

        foreach (self::segments($path) as $segment) {
            if (!\is_array($node) || !\array_key_exists($segment, $node)) {
                return false;
            }

            // @mago-expect analysis:mixed-assignment
            $node = $node[$segment];
        }

        return true;
    }

    /**
     * The value at the path, or the default when nothing is set there. The root path gives the whole tree.
     *
     * @throws \InvalidArgumentException
     */
    public function get(StatePath $path, mixed $default = null): mixed
    {
        $node = $this->data;

        foreach (self::segments($path) as $segment) {
            if (!\is_array($node) || !\array_key_exists($segment, $node)) {
                return $default;
            }

            // @mago-expect analysis:mixed-assignment
            $node = $node[$segment];
        }

        return $node;
    }

    /**
     * A copy with the value set. Missing levels are created; a scalar in the way is replaced.
     *
     * @throws \InvalidArgumentException
     */
    public function with(StatePath $path, mixed $value): self
    {
        $segments = self::segments($path);

        if ([] === $segments) {
            return new self(
                \is_array($value)
                    ? $value
                    : throw new \InvalidArgumentException('The root of the state must be an array.')
            );
        }

        return new self(self::set($this->data, $segments, $value));
    }

    /**
     * A copy without the value. Parents are kept, even when they end up empty.
     *
     * @throws \InvalidArgumentException
     */
    public function without(StatePath $path): self
    {
        $segments = self::segments($path);

        return [] === $segments ? new self() : new self(self::unset($this->data, $segments));
    }

    /**
     * @return list<string>
     *
     * @throws \InvalidArgumentException
     */
    private static function segments(StatePath $path): array
    {
        return $path->isAbsolute
            ? $path->segments()
            : throw new \InvalidArgumentException(
                'A state tree needs an absolute path: resolve it against its container first.'
            );
    }

    /**
     * @param array<array-key, mixed> $node
     * @param list<string>            $segments
     *
     * @return array<array-key, mixed>
     */
    private static function set(array $node, array $segments, mixed $value): array
    {
        $head = (string) array_shift($segments);

        if ([] === $segments) {
            $node[$head] = $value;

            return $node;
        }

        // @mago-expect analysis:mixed-assignment
        $child = $node[$head] ?? null;
        $node[$head] = self::set(\is_array($child) ? $child : [], $segments, $value);

        return $node;
    }

    /**
     * @param array<array-key, mixed> $node
     * @param list<string>            $segments
     *
     * @return array<array-key, mixed>
     */
    // @mago-expect lint:halstead
    private static function unset(array $node, array $segments): array
    {
        $head = (string) array_shift($segments);

        if ([] === $segments) {
            unset($node[$head]);

            return $node;
        }

        if (\is_array($node[$head] ?? null)) {
            $node[$head] = self::unset($node[$head], $segments);
        }

        return $node;
    }
}
