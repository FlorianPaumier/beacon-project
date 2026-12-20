<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Notification\UI\Live;

use Devgeek\BeaconAdmin\Notification\Application\Port\InboxReader;
use Devgeek\BeaconAdmin\Notification\Application\Port\LinkedInbox;
use Devgeek\BeaconAdmin\Notification\Application\Port\NotificationCenter;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('BeaconAdmin:Bell', template: '@BeaconAdmin/components/Bell.html.twig')]
class Bell
{
    use DefaultActionTrait;

    public function __construct(
        public readonly ?InboxReader $inbox = null
    ) {
    }

    #[LiveAction]
    public function read(#[LiveArg] string $event): void
    {
        $this->inbox?->read($event);
    }

    #[LiveProp]
    public int $page = 1;

    public function linkedInbox(): ?LinkedInbox
    {
        return $this->inbox instanceof LinkedInbox ? $this->inbox : null;
    }

    public function center(): ?NotificationCenter
    {
        return $this->inbox instanceof NotificationCenter ? $this->inbox : null;
    }

    #[LiveAction]
    public function browse(#[LiveArg] int $page): void
    {
        $this->page = max(1, min(10_000, $page));
    }

    #[LiveAction]
    public function readAll(): void
    {
        $this->center()?->readAll();
    }

    /**
     * @throws AccessDeniedHttpException
     * @throws \InvalidArgumentException
     */
    #[LiveAction]
    public function follow(#[LiveArg] string $event): RedirectResponse
    {
        $link = $this->center()?->link($event) ?? throw new AccessDeniedHttpException();
        $this->read($event);

        return new RedirectResponse($link->path);
    }
}
