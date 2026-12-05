# Resource context

![Illustration for the resource context](../../images/contexts/resource.webp)

## Responsibility

Resource will own resource declarations, CRUD pages, record titles, query scoping, authorization of records, relation managers, the resource route loader and the makers.

## Allowed dependencies

Shared, Schema, Action, Notification, Form, Infolist, Table, Widget, Panel. See [contexts](../../architecture/contexts.md). Resource must not reference Auth or Transfer.

## Ports

| Port | Role in Resource |
|---|---|
| `RecordStore` | Owned: load, save and delete through the scoped query |
| `NavigationContributor` (Panel) | Implemented: resource menu entries |
| `GlobalSearchProvider` (Panel) | Implemented: resource search |
| `RouteContributor` (Panel, proposed) | Implemented if accepted |
| `TableCriteriaProvider` (Table) | Implemented: lists and exports use the resource scope |
| `CriteriaScope` | Owned: storage-neutral scope declared by hosts |
| `WidgetPageContextProvider`, `WidgetTableStateProvider` (Widget) | Implemented: page record and table state for widgets |
| `SchemaRecordResolver` (Schema) | Implemented: scoped reload for schema live actions |
| `OptionsProvider` (Form) | Used for relation selects and attach dialogs |
| `Authorizer`, `UrlGenerator` (Shared) | Used |

Resource will also ship the abstract `ResourceVoter`, over Shared's `RecordAbility`.

## Pages

| Page | Phase | Status |
|---|---|---|
| [Resources](resources.md) | 4 | planned |
| [Resource pages](pages.md) | 4 | planned |
| [Record access and query scoping](record-access.md) | 4 | planned |
| [Authorization](authorization.md) | 4 | planned |
| [Record titles, labels and URLs](record-titles-and-urls.md) | 4 | planned |
| [Relation managers](relation-managers.md) | deferred | deferred |
| [Nested and singular resources](nested-and-singular.md) | deferred | deferred |
| [Makers and commands](makers.md) | 4 | planned |

## Security rules for every page here

- Every operation is checked per resource and, when a record exists, per record, on the server, at the moment it runs.
- Records are always loaded through the scoped query: list, view, edit, delete, bulk, export, clone, inline toggle, search and relation screens.
- Route names are derived from page definitions.
- Option labels are explicit and option queries are bounded.
