<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * Identifies one component across requests.
 *
 * @api
 */
final readonly class ComponentKey
{
    /** @throws \InvalidArgumentException */
    public function __construct(
        public string $value
    ) {
        // "." is left out: it joins keys into a path.
        if (1 !== preg_match('/^[A-Za-z0-9_-]+\z/', $value)) {
            throw new \InvalidArgumentException(\sprintf(
                'Invalid component key "%s": use letters, digits, "-" or "_".',
                $value
            ));
        }
    }
}
