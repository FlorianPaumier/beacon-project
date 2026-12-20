<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

use Devgeek\BeaconAdmin\Shared\Domain\ComponentKey;
use Devgeek\BeaconAdmin\Widget\UI\Widget;

/** @api */
final readonly class Plugin implements PanelPlugin
{
    /**
     * @param list<Page>                      $pages
     * @param list<Widget>                    $widgets
     * @param array<string,string>            $hooks
     * @param array<string,\Closure():object> $actions
     * @param array<string,\Closure():object> $fields
     * @param array<string,\Closure():object> $columns
     * @param array<string,string>            $translations
     * @param \Closure(Panel):void|null       $onBoot
     *
     * @throws \InvalidArgumentException
     */
    // @mago-expect lint:excessive-parameter-list
    public function __construct(
        private string $key,
        private array $pages = [],
        public array $widgets = [],
        public array $hooks = [],
        public array $actions = [],
        public array $fields = [],
        public array $columns = [],
        public array $translations = [],
        public ?Navigation $navigation = null,
        public ?string $theme = null,
        private ?\Closure $onBoot = null
    ) {
        new ComponentKey($key);
    }

    #[\Override]
    public function id(): string
    {
        return $this->key;
    }

    #[\Override]
    public function register(string $panel): iterable
    {
        return $this->pages;
    }

    #[\Override]
    public function boot(Panel $panel): void
    {
        if (null !== $this->onBoot) {
            ($this->onBoot)($panel);
        }
    }

    /**
     * @param array<string,string> $hooks
     *
     * @return array<string,string>
     *
     * @throws \InvalidArgumentException
     */
    public function mergeHooks(array $hooks): array
    {
        foreach ($this->hooks as $slot => $template) {
            if (array_key_exists($slot, $hooks)) {
                throw new \InvalidArgumentException('Duplicate hook '.$slot.' in '.$this->key);
            }
            $hooks[$slot] = $template;
        }

        return $hooks;
    }
}
