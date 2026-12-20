<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @internal
 *
 * @extends Voter<string, mixed>
 *
 * grants "beacon.record.view" to "admin" for a null or "allowed" subject, plus action test rows
 */
final class GrantingVoter extends Voter
{
    #[\Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        return str_starts_with($attribute, 'beacon.record.');
    }

    #[\Override]
    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        #[\SensitiveParameter]
        TokenInterface $token,
        ?Vote $vote = null
    ): bool {
        if ($subject instanceof \Devgeek\BeaconAdmin\Panel\UI\Panel) {
            return
                'beacon.record.view' === $attribute
                && ('admin' === $token->getUserIdentifier() || 'reports' === $subject->key)
            ;
        }
        if ($subject instanceof Product && 'Hidden' === $subject->name) {
            return false;
        }
        if ($subject instanceof \Devgeek\BeaconAdmin\Panel\UI\Page || $subject instanceof Product) {
            return 'admin' === $token->getUserIdentifier();
        }

        return
            'beacon.record.view' === $attribute
            && 'admin' === $token->getUserIdentifier()
            && (null === $subject || 'allowed' === $subject || $subject instanceof ActionRow)
        ;
    }
}
