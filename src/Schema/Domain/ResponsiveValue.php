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

    /** @var array<string, int> by container breakpoint value ("@md"), narrowest first */
    public array $container;

    /**
     * @param array<array-key, int> $values keyed by breakpoint value ("default", "sm", "md", "lg", "xl", "2xl"), and by
     *                                      container breakpoint ("@xs" to "@2xl") when $containers is true
     *
     * @throws \InvalidArgumentException on an unknown breakpoint or a value below the minimum
     */
    // @mago-expect lint:no-boolean-flag-parameter
    public function __construct(array $values = [], int $minimum = 1, bool $containers = false)
    {
        $sorted = [];
        $inContainer = [];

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

        foreach (ContainerBreakpoint::cases() as $breakpoint) {
            if (!$containers || !\array_key_exists($breakpoint->value, $values)) {
                continue;
            }

            $value = $values[$breakpoint->value];

            if ($value < $minimum) {
                throw new \InvalidArgumentException(\sprintf('The value for "%s" must be at least %d, %d given.', $breakpoint->value, $minimum, $value));
            }

            $inContainer[$breakpoint->value] = $value;
        }

        foreach (array_keys($values) as $name) {
            if (!\array_key_exists((string) $name, $sorted) && !\array_key_exists((string) $name, $inContainer)) {
                throw new \InvalidArgumentException(\sprintf('Unknown breakpoint "%s": use default, sm, md, lg, xl or 2xl%s.', (string) $name, $containers ? ', or @xs to @2xl for the container' : ''));
            }
        }

        // A container value replaces the viewport values: mixing them would leave the winner unclear.
        if ([] !== $inContainer && [] !== array_diff_key($sorted, [Breakpoint::Default->value => true])) {
            throw new \InvalidArgumentException('Container breakpoints cannot be mixed with sm to 2xl: use "default" and the "@" breakpoints.');
        }

        $this->values = $sorted;
        $this->container = $inContainer;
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
     * An array may use container breakpoints (`['default' => 1, '@md' => 2]`) when $containers is true.
     *
     * @param int|array<array-key, int> $value
     *
     * @throws \InvalidArgumentException
     */
    // @mago-expect lint:no-boolean-flag-parameter
    public static function columns(int|array $value, bool $containers = false): self
    {
        if (\is_array($value)) {
            return new self($value, containers: $containers);
        }

        return new self(1 === $value ? [Breakpoint::Default->value => 1] : [Breakpoint::Default->value => 1, Breakpoint::Large->value => $value]);
    }

    public function isEmpty(): bool
    {
        return [] === $this->values && [] === $this->container;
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
