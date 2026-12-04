# Record access and query scoping

Context: Resource · Phase: 4 · Status: planned

## Filament concept

One base query per resource limits what a user can list, open, search and act on. Record resolution and re-checks on later requests build on it. Sources: `panels/resources.md`, `panels/deployment-and-security.md`.

## Laravel mechanics

`getEloquentQuery()` and global scopes feed tables, route binding and search. Livewire restores some models on later requests without those scopes, so relation managers, widgets and custom properties need their own checks. A relation manager that borrows another resource does not apply that resource's query.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `RecordId`, `ScopeReference` | Opaque identifier; class string of the scope |
| Application | `RecordStore` (port) | `find`, `findMany`, `save`, `delete`, `transactional` |
| Application | `FindRecordOrFail` | Single entry to load a record |
| Application | `Port\CriteriaScope` | Interface a host implements to restrict records with Table's storage-neutral criteria |
| Infrastructure | `Doctrine/RecordScope` | Interface for restrictions that need a `QueryBuilder` |
| Infrastructure | `Doctrine/DoctrineRecordStore` | Applies every scope to every query |
| Infrastructure | `ResourceTableCriteriaProvider` | Implements Table's `TableCriteriaProvider`; Table's own data source applies the criteria |

`transactional` is a proposed addition to the port.

## Usage

```php
final class OwnTeamScope implements CriteriaScope
{
    public function __construct(private Security $security) {}

    public function criteria(): Comparison
    {
        return Comparison::equals('team', $this->security->getUser()->getTeam());
    }
}
```

```php
Resource::make(Invoice::class)->scope(OwnTeamScope::class);
```

## Where the scope applies

| Operation | Applied through |
|---|---|
| List, count, summaries | `TableDataSource`, with `TableCriteriaProvider` criteria |
| View, edit, delete, restore | `find` |
| Bulk actions | `findMany`, then a check per record |
| Export | Same data source and criteria; Transfer never receives a raw repository |
| Clone, inline toggle, custom actions | `find` before the action |
| Global search | Resource search provider |
| Relation and option selects | `OptionsProvider` built with the related scope |

## Rules

- No Beacon code may call a repository's `find()` directly for a resource record.
- Identifiers from the browser are untrusted. Ones outside the scope are treated as missing; a bulk action reports them as skipped and never acts on them.
- A resource whose scope is only a `RecordScope` cannot scope a table, so building its list or export must fail. DQL beyond criteria is an [open question](../../architecture/open-questions.md).
- Scope and voter are both required: the scope limits rows, the voter decides operations.
- The scope applies to counts and badges too, so totals do not leak.
- Disabling a scope is explicit and per resource.
- Queued work must carry the identifiers and the acting user, and apply the scope again inside the handler. A scope that reads the current request must have a defined behaviour there.

## Differences and gaps

- There are no implicit global scopes added by Beacon. A host using Doctrine filters keeps them.
- Cached or identity-mapped entities can bypass a filter; the adapter must load through a query. This needs a test.
- Writing to associations from a form needs the same scoping on the submitted values.
- How a scope gets the acting user in a worker is unresolved.
