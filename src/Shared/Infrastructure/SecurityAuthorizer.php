<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Infrastructure;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationCredentialsNotFoundException;

/**
 * Asks Symfony's authorization checker, with the ability's attribute and the subject.
 * Refuses when security is not installed, when no token exists, and when no voter grants.
 *
 * @api
 */
class SecurityAuthorizer implements Authorizer
{
    public function __construct(
        private readonly ?AuthorizationCheckerInterface $checker = null,
        private readonly ?TokenStorageInterface $tokens = null,
    ) {
    }

    #[\Override]
    public function can(Ability $ability, mixed $subject): bool
    {
        if (null === $this->checker || null === $this->tokens?->getToken()) {
            return false;
        }

        try {
            return $this->checker->isGranted($ability->attribute(), $subject);
        } catch (AuthenticationCredentialsNotFoundException) {
            return false;
        }
    }
}
