<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * A rule the browser applies without a round trip: show the component while the field at the path
 * matches. It is data, never code, and only cosmetic: the server does not read it, so it never removes
 * a field from validation or submission.
 *
 * @api
 */
final readonly class ClientCondition
{
    /** @param list<string|int|float|bool> $values */
    private function __construct(
        public string $path,
        public ClientComparison $comparison,
        public array $values = [],
    ) {
    }

    /** @throws \InvalidArgumentException */
    public static function equals(string $path, string|int|float|bool $value): self
    {
        return new self(self::validPath($path), ClientComparison::Equals, [$value]);
    }

    /**
     * @param list<string|int|float|bool> $values
     *
     * @throws \InvalidArgumentException
     */
    public static function in(string $path, array $values): self
    {
        if ([] === $values) {
            throw new \InvalidArgumentException('A browser condition "in" needs at least one value.');
        }

        return new self(self::validPath($path), ClientComparison::In, $values);
    }

    /** @throws \InvalidArgumentException */
    public static function truthy(string $path): self
    {
        return new self(self::validPath($path), ClientComparison::Truthy);
    }

    /** @throws \InvalidArgumentException */
    public static function falsy(string $path): self
    {
        return new self(self::validPath($path), ClientComparison::Falsy);
    }

    /**
     * The same rule with its path made absolute against the container the component sits in, so the
     * browser looks up exactly one field. The path is written without the leading "/".
     *
     * @throws \InvalidArgumentException when the path climbs above the root or names the root
     */
    public function resolve(StatePath $container): self
    {
        $absolute = StatePath::parse($this->path)->resolve($container)->value;

        return new self(self::validPath($absolute), $this->comparison, $this->values);
    }

    /**
     * What the template gives the controller, as JSON.
     *
     * @return array{path: string, comparison: string, values: list<string|int|float|bool>}
     */
    public function toArray(): array
    {
        return ['path' => $this->path, 'comparison' => $this->comparison->value, 'values' => $this->values];
    }

    /** @throws \InvalidArgumentException */
    private static function validPath(string $path): string
    {
        // Parsed as a state path, so the browser looks up only what the server could name.
        StatePath::parse($path);

        if ('' === $path || '.' === $path) {
            throw new \InvalidArgumentException('A browser condition needs the state path of a field.');
        }

        return $path;
    }
}
