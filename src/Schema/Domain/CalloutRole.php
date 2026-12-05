<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * How a callout that appears after the page loaded is announced to screen readers:
 * `status` politely, `alert` at once. A callout present at load needs neither.
 *
 * @api
 */
enum CalloutRole: string
{
    case Status = 'status';
    case Alert = 'alert';
}
