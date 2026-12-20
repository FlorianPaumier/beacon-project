<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

final readonly class CustomFilter
{
    /**
     * @param \Closure(mixed):?string $validate
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $template,
        private \Closure $validate
    ) {
        new ComponentKey($key);
    }

    public function accept(mixed $input): ?string
    {
        return ($this->validate)($input);
    }
}
