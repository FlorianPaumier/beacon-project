<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

final readonly class Navigation
{
    /**
     * @param list<string>                    $groups
     * @param array<string,string>            $parents       Child page to parent page
     * @param array<string,\Closure():string> $badges
     * @param array<string,string>            $links
     * @param array<string,string>            $topbarActions
     * @param list<string>                    $hidden
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public array $groups = [],
        public array $parents = [],
        public array $badges = [],
        public array $links = [],
        public array $topbarActions = [],
        public array $hidden = [],
        public bool $panelSwitcher = false,
        public bool $themeSwitcher = false,
        public ?string $logoutRoute = null
    ) {
    }

    /**
     * @param array<string,Page> $menu
     *
     * @return array<string,array<string,Page>>
     */
    public function sections(array $menu): array
    {
        $sections = array_fill_keys($this->groups, []);
        foreach ($menu as $key => $page) {
            if (
                $page->userMenu
                || in_array($key, $this->hidden, strict: true)
                || array_key_exists($key, $this->parents)
            ) {
                continue;
            }
            $sections[$page->navigationGroup ?? ''][$key] = $page;
        }

        return array_filter($sections);
    }

    public function badge(string $key): ?string
    {
        $load = $this->badges[$key] ?? null;

        return null === $load ? null : $load();
    }
}
