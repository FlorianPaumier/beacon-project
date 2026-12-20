<?php echo "<?php\n"; ?>

declare(strict_types=1);

use Devgeek\BeaconAdmin\Form\UI\Builder as Field;
use Devgeek\BeaconAdmin\Infolist\UI\Builder\TextEntry;
use Devgeek\BeaconAdmin\Resource\Infrastructure\DoctrineRecordStore;
use Devgeek\BeaconAdmin\Resource\UI\Presentation;
use Devgeek\BeaconAdmin\Resource\UI\Resource;
use Devgeek\BeaconAdmin\Resource\UI\ResourceDefinition;
use Devgeek\BeaconAdmin\Table\Domain\Column;
use Devgeek\BeaconAdmin\Table\Domain\SelectFilter;
use Devgeek\BeaconAdmin\Table\UI\Builder\Table;
use Doctrine\ORM\QueryBuilder;

return static fn (QueryBuilder|Closure $scope, ?Closure $create = null): ResourceDefinition => Resource::make('<?php echo $key; ?>')
    ->presentation(Presentation::Page)
    ->label('<?php echo $label; ?>')
    ->navigationGroup('Resources')
    ->recordTitle('<?php echo $title; ?>')
    ->store(new ReflectionClass(DoctrineRecordStore::class)->newLazyProxy(
        static fn (): DoctrineRecordStore => new DoctrineRecordStore($scope instanceof Closure ? $scope() : $scope, ['<?php echo implode("', '", array_keys($fields)); ?>'], '<?php echo $title; ?>', $create),
    ))
    ->table(Table::make('<?php echo $key; ?>')->columns(
<?php foreach ($fields as $name => $field) { ?>
        new Column('<?php echo $name; ?>', '<?php echo ucfirst($name); ?>', searchable: <?php echo in_array($field['input'], ['TextInput', 'EmailInput', 'Textarea'], true) ? 'true' : 'false'; ?>, sortable: true),
<?php } ?>
    )->filters(
<?php foreach ($fields as $name => $field) {
    $choices = 'Toggle' === $field['input'] ? ['Yes' => 1, 'No' => 0] : $field['choices'];
    if ([] !== $choices) { ?>
        new SelectFilter('<?php echo $name; ?>', '<?php echo ucfirst($name); ?>', <?php echo var_export(array_flip($choices), true); ?>),
<?php }
    } ?>
    ))
    ->form([
<?php foreach ($fields as $name => $field) { ?>
        Field\<?php echo $field['input']; ?>::make('<?php echo $name; ?>')<?php echo $field['choices'] ? '->options('.var_export($field['choices'], true).')' : ''; ?><?php echo $field['required'] ? '->required()' : ''; ?>,
<?php } ?>
    ])
    ->detailEntries([
<?php foreach ($fields as $name => $field) { ?>
        '<?php echo $name; ?>' => TextEntry::make('<?php echo $name; ?>'),
<?php } ?>
    ])
    ->toDefinition();
