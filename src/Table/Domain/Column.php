<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

final readonly class Column
{
    public string $alignment;
    public ?int $width;

    /**
     * @param array<string, string|int|bool|Color|\Closure> $options
     *
     * @throws \InvalidArgumentException
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public string $key,
        public string $label,
        public bool $searchable = false,
        public bool $sortable = false,
        public string $kind = 'text',
        private array $options = []
    ) {
        new ComponentKey($key);
        $alignment = $options['alignment'] ?? 'start';
        if (!in_array($alignment, ['start', 'center', 'end'], strict: true)) {
            throw new \InvalidArgumentException('Use start, center or end for column alignment.');
        }
        $width = $options['width'] ?? null;
        if (null !== $width && (!is_int($width) || $width < 1)) {
            throw new \InvalidArgumentException('Column width must be positive.');
        }
        $this->width = $width;
        $this->alignment = $alignment;
        if ('' === trim($label)) {
            throw new \InvalidArgumentException('A table column requires a label.');
        }
    }

    /** @return array<string,mixed> */
    public function cell(string|int|float|bool|null $value, string $locale): array
    {
        $options = $this->options;
        if (null === $value || '' === $value) {
            return ['empty' => true, 'fallback' => $options['fallback'] ?? '', 'avatar' => $options['avatar'] ?? false];
        }
        foreach ($options as $key => $option) {
            if (!$option instanceof \Closure) {
                continue;
            }
            $options[$key] = $option($value, $locale);
        }

        return ['empty' => false, 'text' => $options['format'] ?? $value, ...$options];
    }
}
