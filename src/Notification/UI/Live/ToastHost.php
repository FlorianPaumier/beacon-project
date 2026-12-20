<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Notification\UI\Live;

use Devgeek\BeaconAdmin\Notification\Application\Port\FlashQueue;
use Devgeek\BeaconAdmin\Shared\UI\Live\Toasts;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveListener;

/** @api */
#[AsLiveComponent('BeaconAdmin:Notification:ToastHost', template: '@BeaconAdmin/components/Toasts.html.twig')]
class ToastHost extends Toasts
{
    public function __construct(
        private readonly FlashQueue $queue,
        int $max = 3
    ) {
        parent::__construct($max);
    }

    /** @param list<array{message: string, color?: string}> $initial */
    #[\Override]
    public function mount(array $initial = []): void
    {
        parent::mount($initial);
        $this->pullNotifications();
    }

    #[LiveListener('beacon:notifications')]
    public function pullNotifications(): void
    {
        foreach ($this->queue->pull() as $message) {
            $this->push($message->title, $message->color->value);
        }
    }
}
