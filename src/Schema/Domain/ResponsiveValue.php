<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * Whole numbers by breakpoint, such as a column count. Each breakpoint holds from its
 * width up until a larger one sets another value.
 *
 * @api
 */
// @mago-expect lint:cyclomatic-complexity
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
    public function __construct(array $values = [], int $minimum = 1, bool $containers = false)
    {
        $sorted = self::pick($values, array_column(Breakpoint::cases(), column_key: 'value'), $minimum);
        $inContainer = $containers
            ? self::pick($values, array_column(ContainerBreakpoint::cases(), column_key: 'value'), $minimum)
            : [];
        $unknown = array_diff(
            array_map(strval(...), array_keys($values)),
            array_keys($sorted),
            array_keys($inContainer)
        );

        if ([] !== $unknown) {
            throw new \InvalidArgumentException(\sprintf(
                'Unknown breakpoint "%s": use default, sm, md, lg, xl or 2xl%s.',
                reset($unknown),
                $containers ? ', or @xs to @2xl for the container' : ''
            ));
        }

        // A container value replaces the viewport values: mixing them would leave the winner unclear.
        if ([] !== $inContainer && [] !== array_diff_key($sorted, [Breakpoint::Default->value => true])) {
            throw new \InvalidArgumentException(
                'Container breakpoints cannot be mixed with sm to 2xl: use "default" and the "@" breakpoints.'
            );
        }

        $this->values = $sorted;
        $this->container = $inContainer;
    }

    /**
     * The values of the named breakpoints, in the order given.
     *
     * @param array<array-key, int> $values
     * @param list<string>          $names
     *
     * @return array<string, int>
     *
     * @throws \InvalidArgumentException on a value below the minimum
     */
    private static function pick(array $values, array $names, int $minimum): array
    {
        $picked = [];

        foreach ($names as $name) {
            if (!\array_key_exists($name, $values)) {
                continue;
            }

            if ($values[$name] < $minimum) {
                throw new \InvalidArgumentException(\sprintf(
                    'The value for "%s" must be at least %d, %d given.',
                    $name,
                    $minimum,
                    $values[$name]
                ));
            }

            $picked[$name] = $values[$name];
        }

        return $picked;
    }

    /**
     * A plain number applies from the default breakpoint; an array sets each breakpoint.
     *
     * @param int|array<array-key, int> $value
     *
     * @throws \InvalidArgumentException
     */
    public static function of(int|array $value, int $minimum = 1, bool $containers = false): self
    {
        return new self(\is_int($value) ? [Breakpoint::Default->value => $value] : $value, $minimum, $containers);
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
    public static function columns(int|array $value, bool $containers = false): self
    {
        if (\is_array($value)) {
            return new self($value, containers: $containers);
        }

        return new self(
            1 === $value
                ? [Breakpoint::Default->value => 1]
                : [Breakpoint::Default->value => 1, Breakpoint::Large->value => $value]
        );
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
