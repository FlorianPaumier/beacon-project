<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Table\Application\Port;

use Devgeek\BeaconAdmin\Table\Domain\TablePage;
use Devgeek\BeaconAdmin\Table\Domain\TableQuery;

/**
 * A host must apply its mandatory record scope, then honor the query's page size and offset.
 *
 * @api
 */
interface TableDataSource
{
    public function fetch(TableQuery $query): TablePage;
}
