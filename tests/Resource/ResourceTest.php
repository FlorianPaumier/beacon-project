<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Resource;

use Devgeek\BeaconAdmin\Resource\UI\ResourceEvent;
use Devgeek\BeaconAdmin\Testing\UI\AssertsAdmin;
use Devgeek\BeaconAdmin\Tests\Support\AdminKernel;
use Devgeek\BeaconAdmin\Tests\Support\PersistentTokenStorage;
use Devgeek\BeaconAdmin\Tests\Support\Product;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

final class ResourceTest extends WebTestCase
{
    use AssertsAdmin;
    use InteractsWithLiveComponents;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return AdminKernel::class;
    }

    #[\Override]
    protected function tearDown(): void
    {
        AdminKernel::$rows = [];
        PersistentTokenStorage::signOut();
        parent::tearDown();
    }

    /**
     * @throws \PHPUnit\Framework\ExpectationFailedException
     */
    public function testGeneratedResource(): void
    {
        PersistentTokenStorage::signIn('admin');
        $page = $this->createLiveComponent('BeaconAdmin:Resource', ['panelKey' => 'staff', 'pageKey' => 'products']);
        $this->submitAdminAction($page, 'create', ['name' => 'Pikachu']);
        $this->filterAdminTable($page, [], 'Pika');
        $this->assertAdminText($page, 'Pikachu');
        $this->filterAdminTable($page, []);
        $this->submitAdminAction($page, 'edit', ['name' => 'Raichu'], '1');
        $this->assertAdminText($page, 'Raichu');
        $this->submitAdminAction($page, 'delete', [], '1');
        static::assertSame([], AdminKernel::$rows);
    }

    /** @throws \Throwable */
    public function testResourceEventsSurroundOnlyAValidatedWrite(): void
    {
        PersistentTokenStorage::signIn('admin');
        AdminKernel::$rows = [1 => ['name' => 'Pikachu']];
        $client = static::createClient();
        $client->disableReboot();
        $page = $this->createLiveComponent(
            'BeaconAdmin:Resource',
            ['panelKey' => 'staff', 'pageKey' => 'products'],
            $client
        );
        $dispatcher = static::getContainer()->get('event_dispatcher');
        static::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        $events = new \SplQueue();
        $record = static function (ResourceEvent $event, string $name) use ($events): void {
            $recordName = $event->record instanceof Product ? $event->record->name : null;
            $events->enqueue([
                $name,
                $event->panel,
                $event->resource->key,
                $event->action,
                $recordName,
                AdminKernel::$rows[1]['name'] ?? null,
            ]);
        };
        $dispatcher->addListener(ResourceEvent::BEFORE, $record);
        $dispatcher->addListener(ResourceEvent::AFTER, $record);

        $this->submitAdminAction($page, 'edit', ['name' => ''], '1');
        static::assertCount(0, $events);
        $page->set('actionData.name', 'Raichu')->call('submitAction');

        static::assertSame(
            [
                [ResourceEvent::BEFORE, 'staff', 'products', 'edit', 'Pikachu', 'Pikachu'],
                [ResourceEvent::AFTER,  'staff', 'products', 'edit', 'Pikachu', 'Raichu'],
            ],
            iterator_to_array($events, preserve_keys: false)
        );
    }

    /** @throws \Throwable */
    public function testRoutesAndScopedSearch(): void
    {
        PersistentTokenStorage::signIn('admin');
        AdminKernel::$rows = [1 => ['name' => 'Pikachu'], 2 => ['name' => 'Hidden']];
        $client = static::createClient();
        $client->request('GET', '/staff?q=i');
        static::assertResponseIsSuccessful();
        static::assertSelectorExists('a[href="/staff/products/view/1"]');
        static::assertSelectorNotExists('a[href="/staff/products/view/2"]');
        $client->request('GET', '/staff/products/view/2');
        static::assertResponseStatusCodeSame(404);
        $client->request('GET', '/staff/products/edit');
        static::assertResponseStatusCodeSame(404);
        $client->request('GET', '/staff/products/create/1');
        static::assertResponseStatusCodeSame(404);
        $client->request('GET', '/reports?filter=recent');
        static::assertResponseIsSuccessful();
        static::assertSelectorExists('body[data-bk-theme="dark"]');
        static::assertSelectorCount(1, 'link[rel="stylesheet"][href*="/styles/themes/"]');
        static::assertSelectorExists('link[href*="/styles/themes/dark-"]');
        static::assertSelectorTextContains('nav[aria-label="Account"]', 'reports profile');
        static::assertSelectorTextContains('main', 'stats-recent');
        static::assertSelectorTextContains('main', 'chart-recent');
        static::assertSelectorTextContains('main', 'table-recent');
        static::assertSame('reports', AdminKernel::$bootedPanel);
        $client->request('GET', '/reports/profile');
        static::assertSelectorTextContains('main', 'Profile preferences');
        static::assertSelectorTextContains('h1', 'My profile');
        static::assertSelectorTextContains('main', 'Profile stats');
        static::assertSelectorTextContains('nav[aria-label="Page actions"]', 'View profile');
        static::assertSelectorExists('nav[aria-label="Related pages"] a[aria-current="page"]');
        PersistentTokenStorage::signIn('visitor');
        $client->request('GET', '/staff/products');
        static::assertResponseStatusCodeSame(403);
        $client->request('GET', '/reports');
        static::assertResponseIsSuccessful();
        static::assertSelectorNotExists('nav[aria-label="Account"] a');
    }

    /** @throws \Throwable */
    public function testConfiguredResource(): void
    {
        PersistentTokenStorage::signIn('admin');
        AdminKernel::$rows = [1 => ['name' => 'Alpha']];
        $client = static::createClient();
        $client->request('GET', '/staff/archive');
        static::assertResponseIsSuccessful();
        static::assertSelectorTextContains('nav', 'Catalog');
        static::assertSelectorTextContains('main', 'Remove entry');
        static::assertSelectorTextContains('main', 'First');
        static::assertSelectorTextContains('main', 'Select page');
        static::assertSelectorNotExists('a[href="/staff/archive/view/1"]');
        $client->request('GET', '/staff/archive/create');
        static::assertResponseStatusCodeSame(404);
        $client->request('GET', '/staff/archive/view/1');
        static::assertResponseStatusCodeSame(404);
        $page = $this->createLiveComponent('BeaconAdmin:Resource', ['panelKey' => 'staff', 'pageKey' => 'archive']);
        $this->submitAdminAction($page, 'delete', [], '1');
        static::assertNull(new AdminKernel('store', false)->find('1'));
        $this->expectException(AccessDeniedHttpException::class);
        $page->call('openAction', ['name' => 'create']);
    }

    public function testStaleModal(): void
    {
        PersistentTokenStorage::signIn('admin');
        AdminKernel::$rows = [1 => ['name' => 'Pikachu']];
        $page = $this->createLiveComponent('BeaconAdmin:Resource', ['panelKey' => 'staff', 'pageKey' => 'products']);
        $page->call('openAction', ['name' => 'delete', 'recordKey' => '1']);
        AdminKernel::$rows = [];
        $this->expectException(AccessDeniedHttpException::class);
        $page->call('submitAction');
    }

    /** @throws \Throwable */
    public function testDeniedRowsAreAbsentAndCannotBeOpened(): void
    {
        PersistentTokenStorage::signIn('admin');
        AdminKernel::$rows = [1 => ['name' => 'Hidden']];
        $page = $this->createLiveComponent('BeaconAdmin:Resource', ['panelKey' => 'staff', 'pageKey' => 'products']);
        static::assertStringNotContainsString('Hidden', $page->render()->toString());
        $this->expectException(AccessDeniedHttpException::class);
        $page->call('openAction', ['name' => 'delete', 'recordKey' => '1']);
    }

    /** @throws \Throwable */
    public function testRevokedAccessOnSubmit(): void
    {
        PersistentTokenStorage::signIn('admin');
        AdminKernel::$rows = [1 => ['name' => 'Pikachu']];
        $page = $this->createLiveComponent('BeaconAdmin:Resource', ['panelKey' => 'staff', 'pageKey' => 'products']);
        $page->call('openAction', ['name' => 'edit', 'recordKey' => '1']);
        $this->assertAdminField($page, 'name', 'Pikachu');
        PersistentTokenStorage::signIn('visitor');
        $this->expectException(AccessDeniedHttpException::class);
        $page->call('submitAction');
    }
}
