<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

/** @api */
final readonly class SearchHit
{
    public function __construct(
        public string $title,
        public ?string $description = null
    ) {
    }
}
