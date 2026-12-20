<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Auth\Application;

/** @api */
interface ProfileSettings extends Accounts
{
    /**
     * Return authorized local URLs for optional account features.
     *
     * @return array{name:string,avatar?:string,links?:array<string,string>}
     */
    public function profile(string $identifier): array;

    public function updatePassword(
        string $identifier,
        #[\SensitiveParameter]
        string $current,
        #[\SensitiveParameter]
        string $replacement
    ): bool;
}
