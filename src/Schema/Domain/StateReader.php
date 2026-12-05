<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * What closures use to read state. Paths are absolute ("/data.price") or relative to the
 * component that asks ("price", "../subtotal"). A typed reader rejects a value of the wrong
 * shape instead of converting it; a missing value is null.
 *
 * @api
 */
interface StateReader
{
    /** @throws \InvalidArgumentException on a malformed path */
    public function get(string $path): mixed;

    /** @throws \InvalidArgumentException */
    public function has(string $path): bool;

    /**
     * @throws \InvalidArgumentException
     * @throws InvalidStateValue
     */
    public function string(string $path): ?string;

    /**
     * @throws \InvalidArgumentException
     * @throws InvalidStateValue
     */
    public function integer(string $path): ?int;

    /**
     * @throws \InvalidArgumentException
     * @throws InvalidStateValue
     */
    public function boolean(string $path): ?bool;

    /**
     * A date object, or a string the date parser accepts.
     *
     * @throws \InvalidArgumentException
     * @throws InvalidStateValue
     */
    public function date(string $path): ?\DateTimeImmutable;

    /**
     * An enum case, or the value of one.
     *
     * @template T of \BackedEnum
     *
     * @param class-string<T> $enum
     *
     * @return T|null
     *
     * @throws \InvalidArgumentException
     * @throws InvalidStateValue
     */
    public function enum(string $path, string $enum): ?\BackedEnum;

    /** Neither null, an empty string nor an empty array. Zero and false count as filled. */
    public function filled(string $path): bool;

    public function blank(string $path): bool;
}
