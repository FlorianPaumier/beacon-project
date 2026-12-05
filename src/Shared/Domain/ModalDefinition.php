<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * A dialog or slide-over. The label is the text of the button that opens it.
 * Values that are closures are evaluated at render time. With an ability, the
 * modal is shown and opened only when the Authorizer grants it for the subject.
 *
 * @api
 */
final readonly class ModalDefinition
{
    /** @param array<string, bool|float|int|string|null> $templateContext scalar values given to the template */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public string $name,
        public ?ComponentKey $key,
        public Label|\Closure|null $heading,
        public Label|\Closure|null $label,
        public bool|\Closure $slideOver,
        public ?string $template,
        public array $templateContext,
        public ?Ability $ability = null,
        public ?string $subject = null,
        public Label|\Closure|null $description = null,
        public Width|\Closure|null $width = null,
        public bool|\Closure $alert = false,
        public bool|\Closure $closeButton = true,
        public bool|\Closure $closeByClickingAway = true,
        public bool|\Closure $closeByEscaping = true,
    ) {
    }
}
