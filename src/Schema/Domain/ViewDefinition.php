<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;

/**
 * A template and its data, for one-off views. The template name comes from PHP code, never from user input.
 *
 * @api
 */
final readonly class ViewDefinition implements ComponentDefinition
{
    /**
     * @param array<string, mixed> $data values or closures, evaluated at render time
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private ComponentKey $key,
        public string $template,
        public array $data = [],
        private ChildSlots $slots = new ChildSlots(),
        private Visibility $visibility = new Visibility(),
    ) {
        if ('' === $template) {
            throw new \InvalidArgumentException('A view needs a template name.');
        }
    }

    #[\Override]
    public function key(): ComponentKey
    {
        return $this->key;
    }

    #[\Override]
    public function statePath(): ?StatePath
    {
        return null;
    }

    #[\Override]
    public function visibility(): Visibility
    {
        return $this->visibility;
    }

    #[\Override]
    public function slots(): ChildSlots
    {
        return $this->slots;
    }
}
