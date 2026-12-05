# Action context

![Illustration for the action context](../../images/contexts/action.webp)

Namespace: `Devgeek\BeaconAdmin\Action\<Layer>`. Nothing here is built.

## Responsibility

Action will own action definitions, triggers, groups, modals, the authorize-and-run pipeline and bulk execution. Its components will implement the Schema component contract, so a schema can contain actions without Schema knowing about Action.

It will not own forms (Form implements `ModalFormFactory`), record persistence (the host context implements the record ports) or import and export ([Transfer](../transfer/index.md)).

## Allowed dependencies

Action, Shared, Schema, Notification. See [contexts](../../architecture/contexts.md).

## Ports

| Port | Owner | Status | Used for |
|---|---|---|---|
| `ModalFormFactory` | Action | listed in [ports](../../architecture/ports.md) | Build and validate a modal's form |
| `Authorizer` | Shared | listed | Every permission check |
| `ValueEvaluator` | Shared | listed | Lazy values and handlers |
| `UrlGenerator` | Shared | listed | Links and redirects |
| `JobDispatcher` | Shared | listed | Large bulk runs |
| `NotificationSender` | Notification | listed | Outcome messages |
| `ActionRecordResolver` | Action | **proposed** | Reload one record through the host's scoped query |
| `SelectionResolver` | Action | **proposed** | Resolve a bulk selection through the scoped query |
| `RecordMutator` | Action | **proposed** | Default operations of prebuilt actions |
| `ActionThrottle` | Action | **proposed** | Rate limiting |
| `TransactionRunner` | Shared | **proposed** | Wrap a run in a transaction |
| `ActionEventPublisher` | Action | **proposed** | Announce that an action is running or has run |

Resource cannot be referenced from Action, so `RecordStore` is not usable here. Resource, Table and Widget will implement the proposed record ports.

## Security invariants

1. Every server action declares an ability. A definition with a handler and no ability will fail to compile.
2. Every call (open, submit, nested, bulk) rebuilds the definition, reloads the record through a scoped query and asks `Authorizer` again.
3. Action names, record keys, arguments and form data from the browser are untrusted input.
4. A confirmation modal, a hidden button or a signed component state is never authorization.
5. A `GET` request never runs an action.

## Pages

| Page | Concept | Phase | Status |
|---|---|---|---|
| [action](action.md) | Definition, trigger styles, client behaviour | 2 | planned |
| [execution](execution.md) | Authorize-and-run pipeline | 2 | planned |
| [hosting](hosting.md) | Host component, resolution, chaining, URL opening | 2 | spike |
| [modals](modals.md) | Confirmation, forms, footer, nesting, wizard | 2 | spike |
| [action-groups](action-groups.md) | Dropdowns and button groups | 2 | planned |
| [bulk-actions](bulk-actions.md) | Actions over a selection | 3 | planned |
| [prebuilt-actions](prebuilt-actions.md) | CRUD and relation actions | 4 | planned |

Test helpers for actions belong to the Testing context.
