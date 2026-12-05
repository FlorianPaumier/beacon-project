<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * What a schema is shown for: creating, editing or viewing a record, or a name of the host's own.
 *
 * @api
 */
final readonly class Operation
{
    private function __construct(
        public string $value,
    ) {
    }

    public static function create(): self
    {
        return new self('create');
    }

    public static function edit(): self
    {
        return new self('edit');
    }

    public static function view(): self
    {
        return new self('view');
    }

    /** @throws \InvalidArgumentException */
    public static function of(string $value): self
    {
        if (1 !== preg_match('/^[a-z][a-z0-9_-]*$/', $value)) {
            throw new \InvalidArgumentException(\sprintf('An operation is a lowercase name of letters, digits, "_" and "-", "%s" given.', $value));
        }

        return new self($value);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /** @param list<self> $operations */
    public function isAmong(array $operations): bool
    {
        return array_any($operations, $this->equals(...));
    }
}
