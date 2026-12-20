<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Transfer\Infrastructure;

/** @api */
interface Spreadsheet
{
    /** @param list<string> $cells */
    public function append(array $cells): void;

    public function finish(): string;
}
