<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

/**
 * @internal The signed-in user outlives a kernel reboot, as a test signed in before the request needs.
 * Call signOut() when a test ends.
 */
final class PersistentTokenStorage extends TokenStorage
{
    private static ?TokenInterface $signedIn = null;

    public static function signIn(string $name): void
    {
        self::$signedIn = new UsernamePasswordToken(new InMemoryUser($name, null), 'main', ['ROLE_USER']);
    }

    public static function signOut(): void
    {
        self::$signedIn = null;
    }

    #[\Override]
    public function getToken(): ?TokenInterface
    {
        return self::$signedIn;
    }
}
