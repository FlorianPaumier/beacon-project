<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Notification\Application\Port;

use Devgeek\BeaconAdmin\Notification\Domain\NotificationMessage;

/** @internal */
interface FlashQueue
{
    /** @return list<NotificationMessage> */
    public function pull(): array;
}
