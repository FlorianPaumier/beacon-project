<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Auth\Application;

/** Host owns password hashing, account policy, transactional token consumption and mail. */
/** @api */
interface Accounts
{
    public function register(string $email, #[\SensitiveParameter] string $password): void;

    public function sendReset(string $email, string $digest, #[\SensitiveParameter] string $token, int $expires): void;

    public function changePassword(string $digest, int $now, #[\SensitiveParameter] string $password): bool;

    public function rename(string $identifier, string $name): void;
}
