<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * What one evaluation of a whole schema decided, by absolute component path. It lives for one
 * request and is never stored. Asking about a component the pass does not know throws: an unknown
 * path is never taken as shown and enabled.
 *
 * @api
 */
final readonly class VisibilityPass
{
    /** @var array<string, true> */
    private array $known;

    /**
     * @param array<string, true> $hidden   paths of hidden components, descendants of a hidden one included
     * @param array<string, true> $disabled paths of disabled components, descendants of a disabled one included
     * @param array<string, true> $known    paths of every component the pass looked at
     */
    public function __construct(
        private array $hidden = [],
        private array $disabled = [],
        array $known = []
    ) {
        $this->known = $known + $hidden + $disabled;
    }

    /** @throws \OutOfBoundsException when the pass does not know the path */
    public function isHidden(ComponentPath $path): bool
    {
        return \array_key_exists($this->known($path), $this->hidden);
    }

    /** @throws \OutOfBoundsException when the pass does not know the path */
    public function isDisabled(ComponentPath $path): bool
    {
        return \array_key_exists($this->known($path), $this->disabled);
    }

    /** @throws \OutOfBoundsException */
    private function known(ComponentPath $path): string
    {
        return \array_key_exists($path->value, $this->known)
            ? $path->value
            : throw new \OutOfBoundsException(\sprintf('No component "%s" in this visibility pass.', $path->value));
    }
}
