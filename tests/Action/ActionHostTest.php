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

    /** @throws \Throwable */
    public function testConfirmationRendersAndRunsOnlyOnSubmit(): void
    {
        PersistentTokenStorage::signIn('admin');

        $page = $this->createLiveComponent('ActionPage');
        static::assertStringContainsString('Archive', $page->render()->toString());

        $page->call('openAction', ['name' => 'archive']);
        $html = $page->render()->toString();

        static::assertStringContainsString('Archive entry', $html);
        static::assertStringContainsString('submit->live#action:prevent', $html);
        static::assertStringNotContainsString('Entry archived', $html);

        $page->call('submitAction');
        $html = $page->render()->toString();

        static::assertStringContainsString('Entry archived', $html);
        static::assertStringNotContainsString('<dialog', $html);
    }

    public function testModalInitialDataRequiresFieldNames(): void
    {
        PersistentTokenStorage::signIn('admin');
        $page = $this->createLiveComponent('ActionPage');
        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessageIsOrContains('Action fillForm() must return data keyed by field name.');
        $page->call('openAction', ['name' => 'positionalEmail']);
    }

    /** @throws \Throwable */
    public function testCompiledActionFormRetainsInputOnValidationFailure(): void
    {
        PersistentTokenStorage::signIn('admin');
        $page = $this->createLiveComponent('ActionPage');
        $page->call('openAction', ['name' => 'editEmail']);
        $html = $page->render()->toString();
        static::assertStringContainsString('name="actionData[email]"', $html);
        static::assertStringContainsString('value="original@example.test"', $html);
        static::assertStringContainsString('name="actionData[_token]"', $html);

        $page->set('actionData.email', 'invalid');
        $page->call('submitAction');
        $html = $page->render()->toString();
        static::assertStringContainsString('value="invalid"', $html);
        static::assertStringContainsString('This value is not a valid email address.', $html);

        $page->set('actionData.email', 'changed@example.test');
        $page->call('submitAction');
        static::assertStringContainsString('Archived row changed@example.test', $page->render()->toString());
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

    /** @throws \Throwable */
    public function testForbiddenTriggerAndOpenAreRefused(): void
    {
        PersistentTokenStorage::signIn('visitor');
        $page = $this->createLiveComponent('ActionPage');

        static::assertStringNotContainsString('Archive', $page->render()->toString());
        $this->expectException(AccessDeniedHttpException::class);
        $page->call('openAction', ['name' => 'archive']);
    }

    /** @throws \Throwable */
    public function testModalUsesTheSameRecordAfterRowsAreReordered(): void
    {
        PersistentTokenStorage::signIn('admin');

        $page = $this->createLiveComponent('ActionPage');
        $page->call('openAction', ['name' => 'archiveRow', 'recordKey' => 'second']);
        static::assertStringContainsString('Archive second', $page->render()->toString());

        $page->call('reorder');
        static::assertStringContainsString('Archive second', $page->render()->toString());

        $page->call('submitAction');
        static::assertStringContainsString('Archived row second', $page->render()->toString());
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
