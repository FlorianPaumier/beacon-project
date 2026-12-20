<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Widget\UI;

/** @api */
final readonly class WidgetLayout
{
    /**
     * @param array<string,string> $actions
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public int $span = 6,
        public int $order = 0,
        public ?string $section = null,
        public array $actions = []
    ) {
        if ($span < 1 || $span > 12) {
            throw new \InvalidArgumentException('Widget spans must be between 1 and 12.');
        }
    }
}
