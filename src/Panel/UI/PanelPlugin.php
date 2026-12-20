<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

/** @api */
interface PanelPlugin
{
    public function id(): string;

    /** @return iterable<Page> */
    public function register(string $panel): iterable;

    public function boot(Panel $panel): void;
}
