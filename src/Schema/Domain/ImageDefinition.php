<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\Label;

/** @api */
final readonly class ImageDefinition implements ComponentDefinition
{
    /** @throws \InvalidArgumentException */
    public function __construct(
        private ComponentKey $key,
        public string|\Closure $url,
        public Label|\Closure $alt,
        public ?string $size = null,
        private Visibility $visibility = new Visibility()
    ) {
        // The size ends up in a style attribute: only plain lengths pass.
        if (null !== $size && 1 !== preg_match('/^\d+(\.\d+)?(px|rem|em|%)\z/', $size)) {
            throw new \InvalidArgumentException(\sprintf(
                'Invalid image size "%s": use a number followed by px, rem, em or %%.',
                $size
            ));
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
        return new ChildSlots();
    }
}
