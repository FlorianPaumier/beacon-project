<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

// @mago-expect lint:cyclomatic-complexity
final readonly class SelectFilter
{
    /**
     * @param array<array-key, mixed> $options stored value to display label
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public string $key,
        public string $label,
        public array $options,
        public bool $multiple = false,
        public ?string $default = null
    ) {
        new ComponentKey($key);
        if (null !== $default && !array_key_exists($default, $options)) {
            throw new \InvalidArgumentException('Unknown default option.');
        }
        if (
            '' === trim($label)
            || [] === $options
            || \count($options) > 100
            || !array_all($options, static fn (mixed $label, mixed $value): bool => \is_string($label)
            && '' !== trim($label)
            && '' !== $value)
        ) {
            throw new \InvalidArgumentException(
                'A select filter needs a label and between 1 and 100 explicitly labeled options.'
            );
        }
    }

    /** @return string|list<string>|null */
    public function accept(mixed $choice): string|array|null
    {
        if (is_string($choice) && array_key_exists($choice, $this->options)) {
            return $choice;
        }
        if (!$this->multiple || !is_array($choice) || count($choice) > 100) {
            return null;
        }
        $values = [];
        // @mago-expect analysis:mixed-assignment
        foreach ($choice as $value) {
            if (!is_string($value) || !array_key_exists($value, $this->options)) {
                return null;
            }
            $values[] = $value;
        }

        return [] === $values ? null : $values;
    }
}
