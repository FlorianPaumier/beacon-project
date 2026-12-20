<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

final class MakePanel extends BeaconMaker
{
    #[\Override]
    public static function getCommandName(): string
    {
        return 'make:beacon:panel';
    }

    public static function getCommandDescription(): string
    {
        return 'Create a Beacon panel service';
    }

    #[\Override]
    protected function files(string $key): array
    {
        return [
            "config/beacon/panels/{$key}.php" => 'panel.tpl.php',
        ];
    }

    #[\Override]
    protected function nextStep(string $key): string
    {
        return "With beacon:install, panel discovery is automatic. For manual registration import beacon/panels/{$key}.php. Configure voters and firewall access for /{$key}.";
    }
}
