<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Notification\Application\Port;

use Devgeek\BeaconAdmin\Notification\Domain\NotificationLink;

/** @api */
interface NotificationCenter extends InboxReader
{
    /** @return list<array{event:string,body:string,seen:int}> */
    public function page(int $page): array;

    public function readAll(): void;

    public function link(string $event): ?NotificationLink;
}
