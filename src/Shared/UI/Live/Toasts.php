<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Live;

use Devgeek\BeaconAdmin\Shared\Domain\Color;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * The stack of notifications of a page. Add one with the "beacon:toast" event.
 *
 * @api
 */
#[AsLiveComponent('BeaconAdmin:Toasts', template: '@BeaconAdmin/components/Toasts.html.twig')]
class Toasts
{
    use DefaultActionTrait;

    /** @var list<array{id: int, message: string, color: string}> */
    #[LiveProp]
    public array $messages = [];

    #[LiveProp]
    public int $lastId = 0;

    /** @param int $max visible toasts, set by "beacon_admin.toasts.max" */
    public function __construct(
        private readonly int $max = 3,
    ) {
    }

    /** @param list<array{message: string, color?: string}> $initial for example flash messages */
    public function mount(array $initial = []): void
    {
        foreach ($initial as $toast) {
            $this->push($toast['message'], $toast['color'] ?? Color::Info->value);
        }
    }

    /** The arguments may come from the browser: never trust them. */
    #[LiveListener('beacon:toast')]
    public function push(#[LiveArg] string $message, #[LiveArg] string $color = 'info'): void
    {
        $this->messages[] = [
            'id' => ++$this->lastId,
            'message' => $message,
            'color' => (Color::tryFrom($color) ?? Color::Info)->value,
        ];

        // The oldest ones drop first.
        $this->messages = \array_slice($this->messages, offset: -$this->max);
    }

    #[LiveAction]
    public function dismiss(#[LiveArg] int $id): void
    {
        $kept = [];

        foreach ($this->messages as $toast) {
            if ($toast['id'] === $id) {
                continue;
            }

            $kept[] = $toast;
        }

        $this->messages = $kept;
    }
}
