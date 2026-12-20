<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Notification\Application\Port;

use Devgeek\BeaconAdmin\Notification\Domain\NotificationMessage;

/** @api */
interface NotificationSender
{
    public function send(NotificationMessage $message): void;
}
