<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

/** A definition of another context, to prove that renderers can be added from outside Shared. */
final readonly class Note
{
    public function __construct(
        public string $text,
    ) {
    }
}
