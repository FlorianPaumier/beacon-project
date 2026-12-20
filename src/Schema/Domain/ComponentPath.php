<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/**
 * Absolute key of a component: the keys of its ancestors and its own, joined with ".".
 *
 * @api
 */
final readonly class ComponentPath
{
    private function __construct(
        public string $value
    ) {
    }

    /** The path above every component. */
    public static function root(): self
    {
        return new self('');
    }

    /** @throws \InvalidArgumentException */
    public static function fromString(string $path): self
    {
        $result = self::root();

        foreach (explode('.', $path) as $segment) {
            $result = $result->child(new ComponentKey($segment));
        }

        return $result;
    }

    public function child(ComponentKey $key): self
    {
        return new self('' === $this->value ? $key->value : $this->value.'.'.$key->value);
    }

    /**
     * Where the keys of a component's children start, the component sitting under this path: at the
     * component's own key, or here when it does not pass its key on (KeyInheritance). The one rule for
     * walking, locating, resolving visibility and rendering.
     */
    public function base(ComponentDefinition $component): self
    {
        return $component instanceof KeyInheritance && !$component->inheritsKey()
            ? $this
            : $this->child($component->key());
    }

    /** The value of the HTML id: stable across requests. Twig escapes it. */
    public function htmlId(): string
    {
        return 'bk-'.$this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
