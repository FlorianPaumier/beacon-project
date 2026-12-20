<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Shared;

use Devgeek\BeaconAdmin\Tests\Support\ModalSecurityTestCase;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class ModalAuthorizationTest extends ModalSecurityTestCase
{
    /** @throws \Throwable */
    public function testGrantedUserSeesTheButtonAndOpensTheModal(): void
    {
        $this->signIn('admin');
        $modal = $this->modal();

        static::assertStringContainsString('Open</button>', (string) $modal->render());
        static::assertStringContainsString('Panel for Ada', (string) $modal->call('show')->render());
        static::assertStringContainsString(
            '<dialog',
            (string) $modal->call('close')->emit('beacon:modal:open', ['name' => 'edit'])->render()
        );
    }

    /** @throws \Throwable */
    public function testSubjectIsPassedToTheAuthorizer(): void
    {
        $this->signIn('admin');

        static::assertStringContainsString(
            '<dialog',
            (string) $this->modal(['subject' => 'allowed'])->call('show')->render()
        );
    }

    /** @throws \Throwable */
    public function testRefusedSubjectShowsNothingAndShowIsForbidden(): void
    {
        $this->signIn('admin');
        $modal = $this->modal(['subject' => 'other']);

        static::assertStringNotContainsString('Open</button>', (string) $modal->render());

        $this->expectException(AccessDeniedHttpException::class);
        $modal->call('show');
    }

    /** @throws \Throwable */
    public function testNoTokenShowsNothingAndShowIsForbidden(): void
    {
        $modal = $this->modal();

        static::assertStringNotContainsString('Open</button>', (string) $modal->render());

        $this->expectException(AccessDeniedHttpException::class);
        $modal->call('show');
    }

    public function testTheOpenEventIsForbiddenWithoutPermission(): void
    {
        $this->signIn('guest');

        $this->expectException(AccessDeniedHttpException::class);
        $this->modal()->emit('beacon:modal:open', ['name' => 'edit']);
    }

    /** @throws \Throwable */
    public function testAnEventForAnotherModalNeverChecksOrOpens(): void
    {
        $this->signIn('guest');

        static::assertStringNotContainsString(
            '<dialog',
            (string) $this->modal()->emit('beacon:modal:open', ['name' => 'other'])->render()
        );
    }
}
