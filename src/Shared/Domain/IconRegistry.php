<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\Domain;

use Devgeek\BeaconAdmin\Shared\Domain\Contract\IconAlias;

/**
 * Resolves an icon alias to its default icon, or to the icon the application configured for it.
 *
 * @api
 */
final readonly class IconRegistry
{
    /** @var array<string, Icon> */
    private array $icons;

    /**
     * @param list<IconAlias>       $aliases   the positions that exist, from every context
     * @param array<string, string> $overrides alias key to icon name
     *
     * @throws \InvalidArgumentException on an unknown alias key or an invalid icon name
     */
    public function __construct(array $aliases, array $overrides = [])
    {
        $icons = [];

        foreach ($aliases as $alias) {
            $icons[$alias->getKey()] = $alias->getDefault();
        }

        foreach ($overrides as $key => $name) {
            if (!\array_key_exists($key, $icons)) {
                throw new \InvalidArgumentException(\sprintf(
                    'Unknown icon alias "%s": known aliases are %s.',
                    $key,
                    implode(', ', array_keys($icons))
                ));
            }

            $icons[$key] = Icon::named($name);
        }

        $this->icons = $icons;
    }

    /** @throws \InvalidArgumentException on an alias the registry was not given */
    public function resolve(IconAlias $alias): Icon
    {
        return $this->resolveKey($alias->getKey());
    }

    /** @throws \InvalidArgumentException */
    public function resolveKey(string $key): Icon
    {
        return $this->icons[$key] ?? throw new \InvalidArgumentException(\sprintf('Unknown icon alias "%s".', $key));
    }
}
