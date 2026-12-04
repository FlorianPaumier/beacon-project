# Resources

Context: Resource · Phase: 4 · Status: planned

## Filament concept

A resource describes the admin screens for one model: form, infolist, table, pages, relations, navigation, authorization and search. Source: `panels/resources.md`.

## Laravel mechanics

An abstract class with static properties and methods bound to an Eloquent model. `getEloquentQuery()` is the base query, route model binding resolves records, discovery registers classes, a configuration object allows repeated registration, and soft deletes use a global scope.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `ResourceDefinition` | Entity class, slug, labels, title rule, pages, navigation, scope reference |
| Domain | `PageRegistration` | Page key, page class, path |
| Application | `ResourceRegistry` | Resources per panel; one primary resource per entity |
| Application | `RecordStore` (port) | Scoped record access |
| Infrastructure | `DoctrineRecordStore`, `ResourceNavigationContributor`, `ResourceRouteLoader` | Adapters |
| UI | `AbstractResource` | Host class, a service |
| UI | `Builder/Resource` | `make()` and `toDefinition()` |

Resources are instances resolved from the container, not static classes. They declare their panel and are found through autoconfiguration.

## Usage

```php
use Devgeek\BeaconAdmin\Resource\UI\AbstractResource;
use Devgeek\BeaconAdmin\Resource\UI\Builder\Resource;

final class CustomerResource extends AbstractResource
{
    public function configure(): Resource
    {
        return Resource::make(Customer::class)
            ->panel('admin')
            ->recordTitle('name')
            ->navigationGroup('Shop')
            ->navigationSort(2)
            ->scope(OwnTeamScope::class);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name')->required()]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->sortable()]);
    }
}
```

`Schema`, `Table`, `TextInput` and `TextColumn` are builders of other contexts.

## Behaviour

- Default pages are index, create and edit; view is opt-in. The resource may override the list.
- The menu entry is created automatically and shown only with the "view any" ability. It can be switched off, which does not close the route.
- Large definitions may move into separate form and table classes. No interface is imposed.
- Columns and fields are declared separately. A resource with a form but no table columns will fail with a clear error instead of showing an empty list.
- Type guessing from Doctrine metadata must map associations to relation fields and PHP enums to enum fields, never silently to plain text.

## Differences and gaps

- Static override points become instance methods with constructor injection.
- Registering one resource class several times is deferred.
- Soft deletes and restore screens are deferred; `stof/doctrine-extensions-bundle` is a candidate, unverified.
- A simple resource that manages records only in modals is deferred until modal actions are proven.
- Hidden-attribute stripping is unnecessary in the same form: only declared fields are bound. Fields holding secrets must still not be declared.
- Tenant scoping depends on [tenancy](../auth/tenancy.md), deferred.
