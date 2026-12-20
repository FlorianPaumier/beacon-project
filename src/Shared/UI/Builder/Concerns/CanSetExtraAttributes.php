<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI\Builder\Concerns;

use Devgeek\BeaconAdmin\Shared\UI\Builder\ExtraAttributes;

/** @api */
trait CanSetExtraAttributes
{
    /** @var array<string, string|true>|\Closure */
    private array|\Closure $extraAttributes = [];

    /**
     * Names are checked against an allowlist: class, id, role, title, tabindex, lang, dir, hidden, and any
     * data-* or aria-* name. Event handlers, style and URL attributes are refused. A closure is stored untouched;
     * print its result with ExtraAttributes::toHtml(), which checks it.
     *
     * @param array<array-key, mixed>|\Closure $attributes
     * @param bool                             $merge      keep the attributes already set; the classes are joined
     *
     * @throws \InvalidArgumentException on a forbidden name or a value that is not a scalar
     */
    // @mago-expect lint:no-boolean-flag-parameter
    public function extraAttributes(array|\Closure $attributes, bool $merge = false): static
    {
        if ($attributes instanceof \Closure) {
            $this->extraAttributes = $attributes;

            return $this;
        }

        $attributes = ExtraAttributes::validate($attributes);
        $current = $this->extraAttributes;
        $this->extraAttributes = $merge && \is_array($current)
            ? ExtraAttributes::merge($current, $attributes)
            : $attributes;

        return $this;
    }

    /** @return array<string, string|true>|\Closure */
    public function getExtraAttributes(): array|\Closure
    {
        return $this->extraAttributes;
    }
}
