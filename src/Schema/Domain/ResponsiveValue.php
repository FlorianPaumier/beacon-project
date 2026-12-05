<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * Whole numbers by breakpoint, such as a column count. Each breakpoint holds from its
 * width up until a larger one sets another value.
 *
 * @api
 */
final readonly class ResponsiveValue
{
    /** @var array<string, int> by breakpoint value, narrowest first */
    public array $values;

    /**
     * @param array<array-key, int> $values keyed by breakpoint value ("default", "sm", "md", "lg", "xl", "2xl")
     *
     * @throws \InvalidArgumentException on an unknown breakpoint or a value below the minimum
     */
    public function __construct(array $values = [], int $minimum = 1)
    {
        $sorted = [];

        foreach (Breakpoint::cases() as $breakpoint) {
            if (!\array_key_exists($breakpoint->value, $values)) {
                continue;
            }

            $value = $values[$breakpoint->value];

            if ($value < $minimum) {
                throw new \InvalidArgumentException(\sprintf('The value for "%s" must be at least %d, %d given.', $breakpoint->value, $minimum, $value));
            }

            $sorted[$breakpoint->value] = $value;
        }

        foreach (array_keys($values) as $name) {
            if (!\array_key_exists((string) $name, $sorted)) {
                throw new \InvalidArgumentException(\sprintf('Unknown breakpoint "%s": use default, sm, md, lg, xl or 2xl.', (string) $name));
            }
        }

        $this->values = $sorted;
    }

    /**
     * A plain number applies from the default breakpoint; an array sets each breakpoint.
     *
     * @param int|array<array-key, int> $value
     *
     * @throws \InvalidArgumentException
     */
    public static function of(int|array $value, int $minimum = 1): self
    {
        return new self(\is_int($value) ? [Breakpoint::Default->value => $value] : $value, $minimum);
    }

    /**
     * Column counts: a plain number means one column below `lg` and that many from `lg` up.
     *
     * @param int|array<array-key, int> $value
     *
     * @throws \InvalidArgumentException
     */
    public static function columns(int|array $value): self
    {
        if (\is_array($value)) {
            return new self($value);
        }

        return new self(1 === $value ? [Breakpoint::Default->value => 1] : [Breakpoint::Default->value => 1, Breakpoint::Large->value => $value]);
    }

    public function isEmpty(): bool
    {
        return [] === $this->values;
    }

    public function for(Breakpoint $breakpoint): ?int
    {
        return $this->values[$breakpoint->value] ?? null;
    }

    /** The value in force at a breakpoint: its own, or the nearest narrower one. */
    public function at(Breakpoint $breakpoint): ?int
    {
        $found = null;

        foreach (Breakpoint::cases() as $case) {
            if ($case->minWidth() > $breakpoint->minWidth()) {
                break;
            }

            $found = $this->values[$case->value] ?? $found;
        }

        return $found;
    }
}
