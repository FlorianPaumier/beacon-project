<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\Domain;

final readonly class UploadTarget
{
    /** @throws \InvalidArgumentException */
    public function __construct(
        public string $route,
        public string $scope,
        public int $limit = 1
    ) {
        if ('' === trim($route) || '' === trim($scope) || $limit < 1 || $limit > 20) {
            throw new \InvalidArgumentException('Configure a protected upload route, scope and 1 to 20 files.');
        }
    }

    public function validate(mixed $input): ?string
    {
        if (null === $input || '' === $input) {
            return null;
        }
        if (!is_string($input) || strlen($input) > (49 * $this->limit)) {
            return 'Invalid upload references.';
        }
        $references = explode(',', $input);
        if (
            count($references) > $this->limit
            || array_unique($references) !== $references
            || !array_all($references, static fn (string $ref): bool => 1 === preg_match('/^[a-f0-9]{48}\z/', $ref))
        ) {
            return 'Invalid upload references.';
        }

        return null;
    }
}
