<?php

declare(strict_types=1);

namespace App;

use Devgeek\BeaconAdmin\Auth\Infrastructure\SqliteAccounts;

/** Only wired in the browser test environment. No external mail or login changes. */
final class TestAccounts
{
    public static function create(\PDO $db): SqliteAccounts
    {
        return new SqliteAccounts($db, static function (string $address, string $code): void {
            if ('profile@example.test' === $address) {
                file_put_contents(dirname(__DIR__).'/var/test-mail', $code, LOCK_EX);
            }
        });
    }
}
