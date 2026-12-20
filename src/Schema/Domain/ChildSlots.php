<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/**
 * The children of one component, by slot: the three fixed ones, and any number of slots with a free
 * name. A free name follows the rule of component keys, so it is safe in ids and template lookups.
 *
 * @api
 */
final readonly class ChildSlots
{
    /**
     * @param list<ComponentDefinition>                   $default
     * @param list<ComponentDefinition>                   $header
     * @param list<ComponentDefinition>                   $footer
     * @param array<array-key, list<ComponentDefinition>> $named   by slot name; use with() to add one, it checks the name
     */
    public function __construct(
        public array $default = [],
        public array $header = [],
        public array $footer = [],
        public array $named = []
    ) {
    }

    /**
     * A slot name must follow the rule of component keys and must not take one of the fixed names.
     *
     * @throws \InvalidArgumentException
     */
    public static function assertName(string $name): void
    {
        $fixed = ChildSlot::tryFrom($name);

        if (null !== $fixed) {
            throw new \InvalidArgumentException(\sprintf(
                '"%s" is a fixed slot: use ChildSlot::%s.',
                $name,
                $fixed->name
            ));
        }

        try {
            new ComponentKey($name);
        } catch (\InvalidArgumentException $exception) {
            throw new \InvalidArgumentException(
                \sprintf('Invalid slot name "%s": use letters, digits, "-" or "_".', $name),
                previous: $exception
            );
        }
    }

    /**
     * The same slots with one more, or one replaced, under a free name.
     *
     * @param list<ComponentDefinition> $components
     *
     * @throws \InvalidArgumentException on a name that is not valid or is a fixed slot
     */
    public function with(string $name, array $components): self
    {
        self::assertName($name);

        return new self($this->default, $this->header, $this->footer, array_replace($this->named, [
            $name => $components,
        ]));
    }

    /** @return list<ComponentDefinition> */
    public function get(ChildSlot $slot): array
    {
        return match ($slot) {
            ChildSlot::Default => $this->default,
            ChildSlot::Header => $this->header,
            ChildSlot::Footer => $this->footer
        };
    }

    /**
     * The children of a slot by name, fixed or free. An unknown name has none.
     *
     * @return list<ComponentDefinition>
     */
    public function in(string $name): array
    {
        $slot = ChildSlot::tryFrom($name);

        return null === $slot ? $this->named[$name] ?? [] : $this->get($slot);
    }

    /**
     * The names of the free slots, in the order they were added.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return array_map(static fn (int|string $name): string => (string) $name, array_keys($this->named));
    }

    /**
     * Every child, in slot order: default, header, footer, then the free slots.
     *
     * @return list<ComponentDefinition>
     */
    public function all(): array
    {
        return [
            ...$this->default,
            ...$this->header,
            ...$this->footer,
            ...array_merge([], ...array_values($this->named)),
        ];
    }
}
