<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * The visual variants of a section.
 *
 * @api
 */
final readonly class SectionStyle
{
    public function __construct(
        public bool $compact = false,
        public bool $contained = false,
        public bool $divided = false,
        public bool $secondary = false
    ) {
    }

    /** @return list<string> the modifiers, such as "compact" for "bk-section--compact" */
    public function modifiers(): array
    {
        return array_keys(array_filter([
            'compact' => $this->compact,
            'contained' => $this->contained,
            'divided' => $this->divided,
            'secondary' => $this->secondary,
        ]));
    }
}
