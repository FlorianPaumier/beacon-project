<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Notification\Infrastructure;

use Devgeek\BeaconAdmin\Notification\Application\Port\FlashQueue;
use Devgeek\BeaconAdmin\Notification\Application\Port\NotificationSender;
use Devgeek\BeaconAdmin\Notification\Domain\NotificationMessage;
use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

final readonly class SessionFlashSender implements FlashQueue, NotificationSender
{
    private const string KEY = 'beacon_admin.notifications';
    private const int MAX_PENDING = 50;

    public function __construct(
        private RequestStack $requests
    ) {
    }

    /**
     * @throws \Symfony\Component\HttpFoundation\Exception\SessionNotFoundException
     * @throws \LogicException
     */
    #[\Override]
    public function send(NotificationMessage $message): void
    {
        $bag = $this->flashBag($this->requests->getSession());
        $messages = $bag->peek(self::KEY);
        $messages[] = ['title' => $message->title, 'color' => $message->color->value];
        $bag->set(self::KEY, \array_slice($messages, offset: -self::MAX_PENDING));
    }

    /**
     * @throws \Symfony\Component\HttpFoundation\Exception\SessionNotFoundException
     * @throws \LogicException
     */
    #[\Override]
    public function pull(): array
    {
        $request = $this->requests->getCurrentRequest();
        if (null === $request || !$request->hasSession()) {
            return [];
        }

        $messages = [];
        // @mago-expect analysis:mixed-assignment
        foreach ($this->flashBag($request->getSession())->get(self::KEY) as $entry) {
            if (!(\is_array($entry) && \is_string($entry['title'] ?? null) && \is_string($entry['color'] ?? null))) {
                continue;
            }

            $messages[] = new NotificationMessage($entry['title'], Color::tryFrom($entry['color']) ?? Color::Info);
        }

        return $messages;
    }

    /** @throws \LogicException */
    private function flashBag(SessionInterface $session): FlashBagInterface
    {
        if (!$session instanceof FlashBagAwareSessionInterface) {
            throw new \LogicException('Beacon flash notifications require a session with a flash bag.');
        }

        return $session->getFlashBag();
    }
}
