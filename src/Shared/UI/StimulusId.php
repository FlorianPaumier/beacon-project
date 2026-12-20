<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Shared\UI;

/**
 * Identifiers of the Stimulus controllers of the bundle, defined once for templates and tests.
 * They match the keys of `symfony.controllers` in `assets/package.json`.
 *
 * @api
 */
final readonly class StimulusId
{
    public const string PANEL = '@devgeek/beacon-admin/panel';
    public const string MODAL = '@devgeek/beacon-admin/modal';
    public const string TABS = '@devgeek/beacon-admin/tabs';
    public const string COPY = '@devgeek/beacon-admin/copy';
    public const string DISABLED_GUARD = '@devgeek/beacon-admin/disabled-guard';
}
