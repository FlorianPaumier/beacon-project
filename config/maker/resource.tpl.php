<?php echo "<?php\n"; ?>

declare(strict_types=1);

use Devgeek\BeaconAdmin\Form\UI\Builder\TextInput;
use Devgeek\BeaconAdmin\Resource\Application\RecordStore;
use Devgeek\BeaconAdmin\Resource\UI\Presentation;
use Devgeek\BeaconAdmin\Resource\UI\Resource;
use Devgeek\BeaconAdmin\Resource\UI\ResourceDefinition;
use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;

return static fn (RecordStore $store): ResourceDefinition => Resource::make('<?php echo $key; ?>')
    ->presentation(Presentation::Page)
    ->pluralLabel('<?php echo $label; ?>')
    ->store($store)
    ->table(Table::make('<?php echo $key; ?>')->columns(new Column('name', 'Name', searchable: true, sortable: true)))
    ->form([TextInput::make('name')->required()])
    ->toDefinition();
