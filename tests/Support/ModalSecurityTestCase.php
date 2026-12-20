<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;

/** @internal A modal that needs RecordAbility::View, in a kernel with security and one voter. */
abstract class ModalSecurityTestCase extends KernelTestCase
{
    use InteractsWithLiveComponents;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return SecurityTestKernel::class;
    }

    #[\Override]
    protected function tearDown(): void
    {
        PersistentTokenStorage::signOut();
        parent::tearDown();
    }

    protected function signIn(string $name): void
    {
        PersistentTokenStorage::signIn($name);
    }

    /** @param array<string, mixed> $props */
    protected function modal(array $props = []): TestLiveComponent
    {
        return $this->createLiveComponent(
            'BeaconAdmin:Modal',
            $props
            + [
                'name' => 'edit',
                'title' => 'Edit',
                'label' => 'Open',
                'template' => 'panel.html.twig',
                'context' => ['name' => 'Ada'],
                'ability' => RecordAbility::class.'::View',
            ]
        );
    }
}
