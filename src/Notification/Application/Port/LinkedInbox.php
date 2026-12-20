<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Notification\Application\Port;

use Devgeek\BeaconAdmin\Notification\Domain\NotificationLink;

/** @api */
interface LinkedInbox extends NotificationCenter
{
    /** @return array{items:list<array{event:string,body:string,seen:int,link:?NotificationLink}>,more:bool} */
    public function linkedPage(int $page): array;
}
