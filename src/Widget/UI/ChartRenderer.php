<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Widget\UI;

/** @api */
interface ChartRenderer
{
    /** Return the trusted Twig template for a chart. */
    public function template(): string;
}
