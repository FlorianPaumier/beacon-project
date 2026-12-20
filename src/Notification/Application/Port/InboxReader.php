<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Notification\Application\Port;

/** @api */
interface InboxReader
{
    public function unread(): int;

    /** @return list<array{event:string,body:string,seen:int}> */
    public function latest(): array;

    public function read(string $event): void;
}
