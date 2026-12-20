<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Application\Port;

/** @api */
interface HtmlSanitizer
{
    /** Safe elements and attributes only: no script, no event handlers, no style. */
    public function sanitize(string $html): string;
}
