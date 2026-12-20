<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Widget\UI\Widget;

final readonly class DashboardPage extends Page
{
    /**
     * @param list<Widget>         $widgets
     * @param array<string,string> $filters
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        string $key,
        string $label,
        Ability $ability,
        public array $widgets,
        public array $filters
    ) {
        parent::__construct($key, $label, '', $ability);
    }
}
