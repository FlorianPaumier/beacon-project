<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Auth;

use Devgeek\BeaconAdmin\Auth\Infrastructure\SqliteAccounts;
use PHPUnit\Framework\TestCase;

final class AccountsTest extends TestCase
{
    /**
     * @throws \Random\RandomException
     * @throws \PDOException
     * @throws \PHPUnit\Framework\ExpectationFailedException
     */
    public function testAccountRecoveryAndProfile(): void
    {
        $db = new \PDO('sqlite::memory:');
        $expected = bin2hex(random_bytes(32));
        $accounts = new SqliteAccounts(
            $db,
            /** @throws \PHPUnit\Framework\ExpectationFailedException */
            static function (
                string $email,
                string $code
            ) use ($expected): void {
                static::assertSame('user@example.test', $email);
                static::assertSame($expected, $code);
            }
        );
        $accounts->register('user@example.test', 'original password');
        $accounts->rename('user@example.test', 'Trainer');
        $digest = hash('sha256', $expected);
        $accounts->sendReset('user@example.test', $digest, token: $expected, expires: 100);
        static::assertFalse($accounts->changePassword($digest, 100, 'too late password'));
        $accounts->sendReset('user@example.test', $digest, token: $expected, expires: 200);
        static::assertTrue($accounts->changePassword($digest, 150, 'new secure password'));
        static::assertFalse($accounts->changePassword($digest, 151, 'reused password'));
        $query = $db->prepare('SELECT name FROM beacon_accounts');
        $query->execute();
        static::assertSame('Trainer', $query->fetchColumn());
        static::assertSame('Trainer', $accounts->profile('user@example.test')['name']);
        $accounts->sendReset('user@example.test', $digest, token: $expected, expires: 300);
        static::assertFalse($accounts->updatePassword('user@example.test', 'wrong password', 'another password'));
        static::assertTrue($accounts->updatePassword('user@example.test', 'new secure password', 'another password'));
        static::assertFalse($accounts->changePassword($digest, 250, 'stale reset token'));
    }
}
