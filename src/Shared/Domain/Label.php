<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * Text shown to the user: printed as given, or translated at render time.
 *
 * @api
 */
final readonly class Label
{
    /** @param array<string, bool|float|int|string> $parameters */
    private function __construct(
        public string $text,
        public bool $isTranslatable,
        public array $parameters = [],
        public ?string $domain = null,
    ) {
    }

    public static function literal(string $text): self
    {
        return new self($text, isTranslatable: false);
    }

    /** @param array<string, bool|float|int|string> $parameters */
    public static function trans(string $key, array $parameters = [], ?string $domain = null): self
    {
        return new self($key, isTranslatable: true, parameters: $parameters, domain: $domain);
    }
}
