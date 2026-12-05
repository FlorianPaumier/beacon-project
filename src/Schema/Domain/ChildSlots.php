<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * The children of one component, by slot.
 *
 * @api
 */
final readonly class ChildSlots
{
    /**
     * @param list<ComponentDefinition> $default
     * @param list<ComponentDefinition> $header
     * @param list<ComponentDefinition> $footer
     */
    public function __construct(
        public array $default = [],
        public array $header = [],
        public array $footer = [],
    ) {
    }

    /** @return list<ComponentDefinition> */
    public function get(ChildSlot $slot): array
    {
        return match ($slot) {
            ChildSlot::Default => $this->default,
            ChildSlot::Header => $this->header,
            ChildSlot::Footer => $this->footer,
        };
    }

    /**
     * Every child, in slot order: default, header, footer.
     *
     * @return list<ComponentDefinition>
     */
    public function all(): array
    {
        return [...$this->default, ...$this->header, ...$this->footer];
    }
}
