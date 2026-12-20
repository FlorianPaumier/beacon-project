<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

// @mago-expect lint:cyclomatic-complexity
final readonly class RangeFilter
{
    /** @throws \InvalidArgumentException */
    public function __construct(
        public string $key,
        public string $label,
        public string $type = 'number'
    ) {
        new ComponentKey($key);
        if (!in_array($type, ['number', 'date'], strict: true) || '' === trim($label)) {
            throw new \InvalidArgumentException('Ranges need a label and a numeric or date type.');
        }
    }

    public function accept(mixed $input): ?RangeValue
    {
        if (!is_array($input)) {
            return null;
        }
        $min = $this->bound($input['min'] ?? null);
        $max = $this->bound($input['max'] ?? null);
        if (null === ($min ?? $max) || (null !== $min && null !== $max && $min > $max)) {
            return null;
        }

        return new RangeValue($min, $max);
    }

    private function bound(mixed $value): ?string
    {
        if (!is_string($value) || str_contains($value, "\0") || strlen($value) > 40) {
            return null;
        }
        if ('number' === $this->type) {
            return is_numeric($value) && is_finite((float) $value) ? $value : null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return false !== $date && $date->format('Y-m-d') === $value ? $value : null;
    }
}
