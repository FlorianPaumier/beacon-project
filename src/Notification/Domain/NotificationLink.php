<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Notification\Domain;

/** @api */
final readonly class NotificationLink
{
    /** @throws \InvalidArgumentException */
    public function __construct(
        public string $category,
        public string $label,
        public string $path
    ) {
        if (!preg_match('~^/(?!/)[a-zA-Z0-9_./-]+\z~', $path)) {
            throw new \InvalidArgumentException('Notification actions require a local application path.');
        }
    }
}
