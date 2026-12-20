<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Live;

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Domain\AbilityReference;
use Devgeek\BeaconAdmin\Shared\Domain\Width;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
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
 * the template, the ability or its subject.
 *
 * With an ability, every render and every LiveAction asks the Authorizer again:
 * a refused action raises a 403 and nothing opens, and a refused render shows
 * neither the button nor the content. Without one, the template must check
 * permissions itself.
 *
 * @api
 */
#[AsLiveComponent('BeaconAdmin:Modal', template: '@BeaconAdmin/components/Modal.html.twig')]
// @mago-expect lint:too-many-properties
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

    /** Text under the heading. */
    #[LiveProp]
    public ?string $description = null;

    /** A Width value; null keeps the default size. */
    #[LiveProp]
    public ?string $width = null;

    #[LiveProp]
    public bool $alert = false;

    #[LiveProp]
    public bool $closeButton = true;

    #[LiveProp]
    public bool $closeByClickingAway = true;

    #[LiveProp]
    public bool $closeByEscaping = true;

    /** An ability as "Class::Case" (see AbilityReference). Anything that is not a case of an Ability enum refuses. */
    #[LiveProp]
    public ?string $ability = null;

    /** Identifier given to the Authorizer as subject. */
    #[LiveProp]
    public ?string $subject = null;

    public function __construct(
        private readonly Authorizer $authorizer
    ) {
    }

    /** The width as a known Width value, else null: the value reaches a CSS selector. */
    public function getWidthName(): ?string
    {
        return null === $this->width ? null : Width::tryFrom($this->width)?->value;
    }

    /** An identifier safe in an id attribute, from the modal name. */
    public function getDomId(): string
    {
        return 'bk-modal-'
        .trim(
            (string) preg_replace(pattern: '/[^A-Za-z0-9_-]+/', replacement: '-', subject: $this->name),
            characters: '-'
        );
    }

    /** True without an ability; false when the ability is unknown, forged or refused. */
    public function isPermitted(): bool
    {
        if (null === $this->ability) {
            return true;
        }

        $ability = AbilityReference::decode($this->ability);

        return null !== $ability && $this->authorizer->can($ability, $this->subject);
    }

    /** @throws AccessDeniedHttpException */
    #[LiveAction]
    public function show(): void
    {
        if (!$this->isPermitted()) {
            throw new AccessDeniedHttpException('This modal needs a permission you do not have.');
        }

        $this->open = true;
    }

    #[LiveAction]
    public function close(): void
    {
        $this->open = false;
    }

    /** @throws AccessDeniedHttpException */
    #[LiveListener('beacon:modal:open')]
    public function onOpen(#[LiveArg] string $name): void
    {
        if ($name === $this->name) {
            // show() checks the ability.
            $this->show();
        }
    }
}
