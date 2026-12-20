<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Resource;

use Devgeek\BeaconAdmin\Resource\UI\ColumnPreferences;
use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class ColumnPreferencesTest extends TestCase
{
    /** @throws \Throwable */
    public function testRemovedColumnsCannotBeRestoredAndNewColumnsStartVisible(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $request = new Request();
        $request->setSession($session);
        $requests = new RequestStack();
        $requests->push($request);
        $preferences = new ColumnPreferences($requests);
        $table = Table::make('inventory')
            ->columns(new Column('name', 'Name'), new Column('price', 'Price'))
            ->manageColumns();
        $session->set('inventory', ['removed' => true, 'name' => false]);
        static::assertSame(
            ['name' => false, 'price' => true],
            $preferences->view('inventory', $table)['settings'] ?? null
        );
        $preferences->change('inventory', $table, 'price', 'toggle');
        static::assertSame(
            ['name' => false, 'price' => true],
            $preferences->view('inventory', $table)['settings'] ?? null
        );
        $session->set('other', ['removed' => true, 'price' => false, 'name' => false]);
        static::assertSame(['name' => true, 'price' => true], $preferences->view('other', $table)['settings'] ?? null);
        static::assertSame([], $preferences->view(null, $table));
    }

    /** @throws \Throwable */
    public function testPersistentPreferencesWithoutSession(): void
    {
        $store = new \Devgeek\BeaconAdmin\Shared\Infrastructure\SqlitePreferences(new \PDO('sqlite::memory:'));
        $tokens = new TokenStorage();
        $tokens->setToken(new UsernamePasswordToken(new InMemoryUser('alice', null), 'main'));
        $preferences = new ColumnPreferences(new RequestStack(), $tokens, $store);
        $table = Table::make('inventory')
            ->columns(new Column('name', 'Name'), new Column('price', 'Price'))
            ->manageColumns();
        $key = $preferences->key('north', 'inventory', $table) ?? throw new \LogicException('Missing preference key.');
        $preferences->change($key, $table, 'price', 'toggle');
        static::assertSame(['name' => true, 'price' => false], $store->read($key));

        $defaults = ['name' => true, 'price' => true];
        static::assertSame(
            $defaults,
            $preferences->view($preferences->key('south', 'inventory', $table), $table)['settings'] ?? null
        );
        static::assertSame(
            $defaults,
            $preferences->view($preferences->key('north', 'supplies', $table), $table)['settings'] ?? null
        );

        $tokens->setToken(new UsernamePasswordToken(new InMemoryUser('bob', null), 'main'));
        static::assertSame(
            $defaults,
            $preferences->view($preferences->key('north', 'inventory', $table), $table)['settings'] ?? null
        );
        $tokens->setToken(new UsernamePasswordToken(new InMemoryUser('alice', null), 'main'));
        static::assertSame($key, $preferences->key('north', 'inventory', $table));
        $preferences->change($key, $table, '', 'reset');
        static::assertSame([], $store->read($key));
    }
}
