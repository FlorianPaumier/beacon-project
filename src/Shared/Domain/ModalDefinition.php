<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

/**
 * A dialog or slide-over. The label is the text of the button that opens it.
 * Values that are closures are evaluated at render time.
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
    ) {
    }
}
