<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * What a schema is used for: create, edit, view, or a custom name. Closures receive it to
 * adapt a component to the page.
 *
 * @api
 */
final readonly class Operation
{
    public const string CREATE = 'create';

    public const string EDIT = 'edit';

    public const string VIEW = 'view';

    /** @throws \InvalidArgumentException */
    public function __construct(
        public string $value,
    ) {
        if (1 !== preg_match('/^[a-z][a-z0-9_-]*\z/', $value)) {
            throw new \InvalidArgumentException(\sprintf('Invalid operation "%s": use lowercase letters, digits, "-" or "_", starting with a letter.', $value));
        }
    }

    // @mago-expect analysis:unhandled-thrown-type
    public static function create(): self
    {
        return new self(self::CREATE);
    }

    // @mago-expect analysis:unhandled-thrown-type
    public static function edit(): self
    {
        return new self(self::EDIT);
    }

    // @mago-expect analysis:unhandled-thrown-type
    public static function view(): self
    {
        return new self(self::VIEW);
    }

    public function isCreate(): bool
    {
        return self::CREATE === $this->value;
    }

    public function isEdit(): bool
    {
        return self::EDIT === $this->value;
    }

    public function isView(): bool
    {
        return self::VIEW === $this->value;
    }

    /** @throws \InvalidArgumentException */
    public static function of(string $value): self
    {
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
