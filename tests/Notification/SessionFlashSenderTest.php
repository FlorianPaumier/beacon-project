<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Notification;

use Devgeek\BeaconAdmin\Notification\Domain\NotificationMessage;
use Devgeek\BeaconAdmin\Notification\Infrastructure\SessionFlashSender;
use Devgeek\BeaconAdmin\Notification\UI\Builder\Notification;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use PHPUnit\Framework\TestCase;

final class SessionFlashSenderTest extends TestCase
{
    public function testMessagesCrossRequestsAndArePulledOnce(): void
    {
        $stack = new RequestStack();
        $first = new Request();
        $session = new Session(new MockArraySessionStorage());
        $first->setSession($session);
        $stack->push($first);
        $sender = new SessionFlashSender($stack);
        $sender->send(Notification::make()->title('Entry archived')->success()->toDefinition());

        $stack->pop();
        $second = new Request();
        $second->setSession($session);
        $stack->push($second);

        self::assertEquals([new NotificationMessage('Entry archived', Color::Success)], $sender->pull());
        self::assertSame([], $sender->pull());
    }

    public function testSendingWithoutASessionFailsExplicitly(): void
    {
        $sender = new SessionFlashSender(new RequestStack());
        self::assertSame([], $sender->pull());
        $this->expectException(SessionNotFoundException::class);
        $sender->send(new NotificationMessage('Entry archived'));
    }
}
