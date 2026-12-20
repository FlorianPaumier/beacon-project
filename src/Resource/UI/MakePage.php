<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

final class MakePage extends BeaconMaker
{
    #[\Override]
    public static function getCommandName(): string
    {
        return 'make:beacon:page';
    }

    public static function getCommandDescription(): string
    {
        return 'Create a Beacon page service and Twig template';
    }

    #[\Override]
    protected function files(string $key): array
    {
        return [
            "config/beacon/pages/{$key}.php" => 'page.tpl.php',
            "templates/beacon/pages/{$key}.html.twig" => 'page.html.twig.tpl.php',
        ];
    }

    #[\Override]
    protected function nextStep(string $key): string
    {
        return "Discovery adds {$key} to Admin. For another panel, import beacon/pages/{$key}.php once and add service('beacon.page.{$key}') to its pages.";
    }
}
