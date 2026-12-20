<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\Domain;

final readonly class UploadPolicy
{
    /**
     * @param list<string> $mimeTypes
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public array $mimeTypes,
        public int $maxBytes
    ) {
        if ([] === $mimeTypes || $maxBytes < 1 || $maxBytes > (32 * 1024 * 1024)) {
            throw new \InvalidArgumentException(
                'An upload policy needs allowed MIME types and a limit of at most 32 MiB.'
            );
        }
    }
}
