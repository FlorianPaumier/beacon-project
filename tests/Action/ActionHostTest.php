<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Action;

use Devgeek\BeaconAdmin\Tests\Support\ActionTestKernel;
use Devgeek\BeaconAdmin\Tests\Support\PersistentTokenStorage;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class ActionHostTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return ActionTestKernel::class;
    }

    #[\Override]
    protected function tearDown(): void
    {
        PersistentTokenStorage::signOut();
        parent::tearDown();
    }

    public function testConfirmationRendersAndRunsOnlyOnSubmit(): void
    {
        PersistentTokenStorage::signIn('admin');

        $page = $this->createLiveComponent('ActionPage');
        self::assertStringContainsString('Archive', $page->render()->toString());

        $page->call('openAction', ['name' => 'archive']);
        $html = $page->render()->toString();

        self::assertStringContainsString('Archive entry', $html);
        self::assertStringContainsString('submit->live#action:prevent', $html);
        self::assertStringNotContainsString('Entry archived', $html);

        $page->call('submitAction');
        $html = $page->render()->toString();

        self::assertStringContainsString('Entry archived', $html);
        self::assertStringNotContainsString('<dialog', $html);
    }

    public function testAuthorizationIsRecheckedAtSubmit(): void
    {
        PersistentTokenStorage::signIn('admin');
        $page = $this->createLiveComponent('ActionPage');
        $page->call('openAction', ['name' => 'archive']);

        PersistentTokenStorage::signIn('visitor');
        $this->expectException(AccessDeniedHttpException::class);
        $page->call('submitAction');
    }

    public function testForbiddenTriggerAndOpenAreRefused(): void
    {
        PersistentTokenStorage::signIn('visitor');
        $page = $this->createLiveComponent('ActionPage');

        self::assertStringNotContainsString('Archive', $page->render()->toString());
        $this->expectException(AccessDeniedHttpException::class);
        $page->call('openAction', ['name' => 'archive']);
    }

    public function testModalUsesTheSameRecordAfterRowsAreReordered(): void
    {
        PersistentTokenStorage::signIn('admin');

        $page = $this->createLiveComponent('ActionPage');
        $page->call('openAction', ['name' => 'archiveRow', 'recordKey' => 'second']);
        self::assertStringContainsString('Archive second', $page->render()->toString());

        $page->call('reorder');
        self::assertStringContainsString('Archive second', $page->render()->toString());

        $page->call('submitAction');
        self::assertStringContainsString('Archived row second', $page->render()->toString());
    }

    public function testARecordActionRequiresARecordKey(): void
    {
        PersistentTokenStorage::signIn('admin');
        $page = $this->createLiveComponent('ActionPage');

        $this->expectException(AccessDeniedHttpException::class);
        $page->call('openAction', ['name' => 'archiveRow']);
    }

    public function testUnresolvedRecordIsRefused(): void
    {
        PersistentTokenStorage::signIn('admin');
        $page = $this->createLiveComponent('ActionPage');
        $this->expectException(AccessDeniedHttpException::class);
        $page->call('openAction', ['name' => 'archive', 'recordKey' => 'out-of-scope']);
    }
}
