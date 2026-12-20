<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * Semantic heading depth. Beyond 6 a paragraph is used.
 *
 * @api
 */
final readonly class HeadingLevel
{
    private const int FIRST = 2;

    private const int LAST = 6;

    private function __construct(
        public int $value
    ) {
    }

    public static function default(): self
    {
        return new self(self::FIRST);
    }

    /** @throws \InvalidArgumentException */
    public static function of(int $level): self
    {
        if ($level < self::FIRST) {
            throw new \InvalidArgumentException(\sprintf(
                'Invalid heading level %d: it starts at %d.',
                $level,
                self::FIRST
            ));
        }

        return new self($level);
    }

    public function deeper(): self
    {
        // Stops one past the last heading: a deeper level carries no more meaning.
        return new self(min($this->value + 1, self::LAST + 1));
    }

    public function isParagraph(): bool
    {
        return $this->value > self::LAST;
    }

    /** The HTML tag name: h2 to h6, then p. */
    public function tag(): string
    {
        return $this->isParagraph() ? 'p' : 'h'.$this->value;
    }
}
