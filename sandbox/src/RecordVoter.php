<?php

declare(strict_types=1);

namespace App;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class RecordVoter extends Voter
{
    public function __construct(private readonly AccessDecisionManagerInterface $decisions)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return str_starts_with($attribute, 'beacon.record.');
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $role = match ($attribute) {
            'beacon.record.view', 'beacon.record.view_any' => 'ROLE_READER',
            'beacon.record.create', 'beacon.record.update' => 'ROLE_EDITOR',
            'beacon.record.restore', 'beacon.record.force_delete', 'beacon.record.replicate',
            'beacon.record.delete', 'beacon.record.import', 'beacon.record.export' => 'ROLE_ADMIN',
            default => null,
        };

        return null !== $role && $this->decisions->decide($token, [$role]);
    }
}
