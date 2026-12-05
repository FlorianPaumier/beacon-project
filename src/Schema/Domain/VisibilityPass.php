<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Schema\Domain;

/**
 * What one evaluation of a whole schema decided, by absolute component path. It lives for one
 * request and is never stored. A component the pass does not know is shown and enabled.
 *
 * @api
 */
final readonly class VisibilityPass
{
    /**
     * @param array<string, true> $hidden   paths of hidden components, descendants of a hidden one included
     * @param array<string, true> $disabled paths of disabled components, descendants of a disabled one included
     */
    public function __construct(
        private array $hidden = [],
        private array $disabled = [],
    ) {
    }

    public function isHidden(ComponentPath $path): bool
    {
        return \array_key_exists($path->value, $this->hidden);
    }

    public function isDisabled(ComponentPath $path): bool
    {
        return \array_key_exists($path->value, $this->disabled);
    }
}
