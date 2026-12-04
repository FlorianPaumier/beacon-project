# Resource pages

Context: Resource · Phase: 4 · Status: planned

## Filament concept

List, create, edit, view and single-page manage screens, with tabs, header actions, widgets, lifecycle hooks and redirects. Source: `panels/resource-pages.md`.

## Laravel mechanics

Each page is a Livewire component. Create and edit run an authorize, validate, mutate, save sequence inside an optional transaction, call methods by hook name, can halt, and dispatch record events. The record is resolved again on each request.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `ResourcePageDefinition`, `ListTab`, `RedirectRule` | Page settings |
| Application | `CreateRecord`, `UpdateRecord`, `ShowRecord`, `DeleteRecord` | Use cases: authorize, transform, persist, announce |
| Application | `Event/RecordCreated`, `RecordUpdated`, `RecordDeleted` and "before" events | Extension points |
| Infrastructure | `DoctrineRecordStore` | Persistence and transaction |
| UI | `Page/ListRecordsPage`, `CreateRecordPage`, `EditRecordPage`, `ViewRecordPage` | Overridable page classes |
| UI | `Live/ResourceFormComponent`, `Live/ResourceListComponent` | Root live components |

## Save sequence

1. Reload the record through the scoped query (edit).
2. Check the ability.
3. Open a transaction.
4. Submit and validate the compiled form, including relation data.
5. `mutateDataBeforeSave`, then the "before" event, which may veto.
6. Persist and flush.
7. Commit, dispatch the "after" event, notify, redirect.

A veto or exception rolls back. Notification and redirect happen only after commit.

## Usage

```php
final class EditCustomerPage extends EditRecordPage
{
    protected function headerActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()];
    }

    protected function mutateDataBeforeSave(array $data): array
    {
        unset($data['apiKey']);

        return $data;
    }
}
```

```twig
<twig:Beacon:Resource:EditRecord :page="page" :recordId="recordId" />
```

## Behaviour

- Redirect after create: configured page, else view if allowed, else edit if allowed, else index. After save: stay, unless configured.
- "Create another" keeps only the fields the page names.
- List tabs add a restriction on top of the scope; they can narrow it, never widen it. Tab, search, sort and filters live in the URL.
- A double submit is blocked in the browser, and the server must not rely on that.
- Page header blocks (title, add, back) are rendered by the layout and covered by functional tests.
- The record identifier is read through Doctrine metadata, not assumed to be `id`.

## Security

- Each live action repeats steps 1 and 2. Nothing trusts the first load.
- A record outside the scope gives 404; a denied ability gives 403.
- The record identifier is a non-writable live prop.
- Data mutation hooks are not a substitute for removing sensitive fields from the form.

## Differences and gaps

- Hooks are overridable methods and events, not name-based method lookup.
- Wizard create pages are deferred.
- Manage-in-modal and related-record pages are deferred.
- Composite identifiers are unsupported at first.
- Stale-write detection (optimistic locking) is not designed.
