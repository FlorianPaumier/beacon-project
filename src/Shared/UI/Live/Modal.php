<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Live;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A dialog or slide-over opened on the server.
 *
 * The content comes from a template, because a live re-render does not keep
 * blocks passed by the parent. No prop is writable: the browser cannot choose
 * the template. The template must check permissions itself.
 *
 * @api
 */
#[AsLiveComponent('BeaconAdmin:Modal', template: '@BeaconAdmin/components/Modal.html.twig')]
class Modal
{
    use DefaultActionTrait;

    /** Identifies this modal in "beacon:modal:open" events. */
    #[LiveProp]
    public string $name = '';

    #[LiveProp]
    public bool $open = false;

    #[LiveProp]
    public string $title = '';

    /** Text of the button that opens the modal; no button without it. */
    #[LiveProp]
    public ?string $label = null;

    #[LiveProp]
    public ?string $template = null;

    /** @var array<string, mixed> scalar values given to the template */
    #[LiveProp]
    public array $context = [];

    #[LiveProp]
    public bool $slideover = false;

    #[LiveAction]
    public function show(): void
    {
        $this->open = true;
    }

    #[LiveAction]
    public function close(): void
    {
        $this->open = false;
    }

    #[LiveListener('beacon:modal:open')]
    public function onOpen(#[LiveArg] string $name): void
    {
        if ($name === $this->name) {
            $this->show();
        }
    }
}
