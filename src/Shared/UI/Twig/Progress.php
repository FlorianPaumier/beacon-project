<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Twig;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** @api */
#[AsTwigComponent('BeaconAdmin:Progress', template: '@BeaconAdmin/components/Progress.html.twig')]
class Progress
{
    public int $value = 0;
    public string $label = 'Progress';

    public function getPercent(): int
    {
        return max(0, min(100, $this->value));
    }
}
