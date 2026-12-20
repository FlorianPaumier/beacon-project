<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

use Devgeek\BeaconAdmin\Shared\Domain\Ability;
use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Shared\Domain\RecordAbility;
use Devgeek\BeaconAdmin\Widget\UI\Widget;

final readonly class Panel
{
    /** @var list<Widget> */
    public array $widgets;

    /** @var array<string,string> */
    public array $hooks;

    public Navigation $menu;
    public ?string $theme;

    /** @var array<string,Page> */
    public array $pages;

    /**
     * @param array<string,PageLayout> $layouts
     * @param list<Page>               $pages
     * @param list<string>             $stylesheets
     * @param array<string,string>     $hooks
     * @param list<PanelPlugin>        $plugins
     * @param list<Widget>             $widgets
     * @param array<string,string>     $filters
     *
     * @throws \InvalidArgumentException
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        public string $key,
        public string $path,
        public string $brand,
        array $pages = [],
        public Ability $ability = RecordAbility::View,
        ?string $theme = null,
        public array $stylesheets = [],
        array $hooks = [],
        array $widgets = [],
        public array $filters = [],
        public array $plugins = [],
        public array $layouts = [],
        public ?string $landingPage = null,
        public ?string $logo = null,
        public ?string $favicon = null,
        public bool $searchable = true,
        public bool $navigation = true,
        ?Navigation $menu = null,
        public int $searchLimit = 20,
        public bool $preferences = true,
        public ?string $tenant = null
    ) {
        new ComponentKey($key);
        if ($searchLimit < 1 || $searchLimit > 50) {
            throw new \InvalidArgumentException('Set a panel search limit from 1 to 50.');
        }
        if (!preg_match('~^/[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*\z~', $path)) {
            throw new \InvalidArgumentException('Invalid panel prefix.');
        }
        $ids = [];
        foreach ($plugins as $plugin) {
            $id = $plugin->id();
            new ComponentKey($id);
            if (array_key_exists($id, $ids)) {
                throw new \InvalidArgumentException('Duplicate panel plugin '.$id.' in panel '.$key.'.');
            }
            $ids[$id] = true;
        }
        foreach ($plugins as $plugin) {
            if ($plugin instanceof Plugin) {
                $hooks = $plugin->mergeHooks($hooks);
                array_push($widgets, ...$plugin->widgets);
                $theme ??= $plugin->theme;
                $menu ??= $plugin->navigation;
            }
            foreach ($plugin->register($key) as $entry) {
                $pages[] = $entry;
            }
        }
        $this->widgets = $widgets;
        $this->hooks = $hooks;
        $this->theme = $theme;
        $this->menu = $menu ?? new Navigation();
        $indexed = [];
        foreach ($pages as $page) {
            if (array_key_exists($page->key, $indexed)) {
                throw new \InvalidArgumentException('Duplicate page '.$page->key.' in panel '.$key.'.');
            }
            $indexed[$page->key] = $page;
        }
        if (null !== $landingPage && !array_key_exists($landingPage, $indexed)) {
            throw new \InvalidArgumentException('Unknown landing page.');
        }
        $this->pages = $indexed;
    }

    public function filter(string $key): string
    {
        return array_key_exists($key, $this->filters) ? $key : '';
    }

    public function route(): string
    {
        return 'beacon.'.$this->key;
    }
}
