<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Shared\Infrastructure\SecurityAuthorizer;
use Devgeek\BeaconAdmin\Tests\Support\GrantingVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManager;
use Symfony\Component\Security\Core\Authorization\AuthorizationChecker;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class AuthorizerTest extends TestCase
{
    private TokenStorage $tokens;

    private SecurityAuthorizer $authorizer;

    #[\Override]
    protected function setUp(): void
    {
        $this->tokens = new TokenStorage();
        $this->authorizer = new SecurityAuthorizer(
            new AuthorizationChecker($this->tokens, new AccessDecisionManager([new GrantingVoter()])),
            $this->tokens
        );
    }

    private function signIn(string $name): void
    {
        $this->tokens->setToken(new UsernamePasswordToken(new InMemoryUser($name, null), 'main', ['ROLE_USER']));
    }

    /** @throws \Throwable */
    public function testGrantedWhenAVoterAgrees(): void
    {
        $this->signIn('admin');

        static::assertTrue($this->authorizer->can(RecordAbility::View, null));
        static::assertTrue($this->authorizer->can(RecordAbility::View, 'allowed'));
    }

    /** @throws \Throwable */
    public function testDeniedWhenTheVoterRefusesTheSubject(): void
    {
        $this->signIn('admin');

        static::assertFalse($this->authorizer->can(RecordAbility::View, 'other'));
    }

    /** @throws \Throwable */
    public function testDeniedForAnotherUser(): void
    {
        $this->signIn('guest');

        static::assertFalse($this->authorizer->can(RecordAbility::View, null));
    }

    /** @throws \Throwable */
    public function testDeniedByDefaultWhenNoVoterGrantsTheAbility(): void
    {
        $this->signIn('admin');

        static::assertFalse($this->authorizer->can(RecordAbility::Delete, null));
        static::assertFalse($this->authorizer->can(RecordAbility::Export, 'allowed'));
    }

    /** @throws \Throwable */
    public function testDeniedWithoutAToken(): void
    {
        static::assertFalse($this->authorizer->can(RecordAbility::View, null));
    }

    /** @throws \Throwable */
    public function testDeniedWhenSecurityIsNotInstalled(): void
    {
        static::assertFalse(new SecurityAuthorizer()->can(RecordAbility::View, null));
    }

    /** @throws \Throwable */
    public function testDeniedWithACheckerButNoTokenStorage(): void
    {
        $checker = new AuthorizationChecker($this->tokens, new AccessDecisionManager([new GrantingVoter()]));
        $this->signIn('admin');

        static::assertFalse(new SecurityAuthorizer($checker)->can(RecordAbility::View, null));
    }

    /** @throws \Throwable */
    public function testEveryRecordAbilityHasAUniqueAttribute(): void
    {
        $attributes = array_map(
            static fn (RecordAbility $ability): string => $ability->attribute(),
            RecordAbility::cases()
        );

        static::assertSame($attributes, array_values(array_unique($attributes)));
        static::assertSame('beacon.record.view_any', RecordAbility::ViewAny->attribute());
    }
}
