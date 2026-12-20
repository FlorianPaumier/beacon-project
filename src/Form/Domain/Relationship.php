<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\Domain;

/** @api */
final readonly class Relationship
{
    /**
     * @param \Closure(string,?string):?string $label
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public string $url,
        private \Closure $label,
        public ?string $dependsOn = null,
        public ?string $createScope = null
    ) {
        if (!preg_match('#^/[a-zA-Z0-9_/-]+$#D', $url) || str_starts_with($url, '//')) {
            throw new \InvalidArgumentException('Expected a local relationship search path.');
        }
    }

    /** @return array<string,string> */
    public function choices(mixed $selected, mixed $parent = null): array
    {
        if (null !== $this->dependsOn && !is_string($parent) && !is_int($parent)) {
            return [];
        }
        $ids = is_array($selected) ? $selected : [$selected];
        if (count($ids) > 50) {
            return [];
        }
        $choices = [];
        // @mago-expect analysis:mixed-assignment
        foreach ($ids as $id) {
            if (!is_string($id) && !is_int($id)) {
                continue;
            }
            $key = (string) $id;
            if ('' === $key || strlen($key) > 128) {
                continue;
            }
            $label = ($this->label)($key, is_scalar($parent) ? (string) $parent : null);
            if (null !== $label) {
                $choices[$label.' (#'.$key.')'] = $key;
            }
        }

        return $choices;
    }
}
