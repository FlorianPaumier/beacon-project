# Open questions

Raised while translating the reference. None is settled; the phase column says by when it must be.

## LiveComponent

Read from the source and documentation of `symfony/ux-live-component` 3.8.1. Nothing was run.

### Answered

| Question | Answer |
|---|---|
| How many firewalls? | One for the whole admin (maintainer decision, 2026-12-05), so one live route under it serves every component. |
| Does the panel firewall cover the live endpoint? | Not on the default route. Import a route under the panel path and set `#[AsLiveComponent(route: ...)]`: the component is then only served by that route (404 elsewhere). Every component, children included, must declare it. A firewall is not authorization. |
| What CSRF protection do live requests have? | No token. The request must send `X-Requested-With: XMLHttpRequest` and the live `Accept` type, so CORS must never allow foreign origins. The check is off in test mode. Endpoints that are not live need their own protection. |
| Does `LiveCollectionType` keep a stable identity per row? | Integer keys, never reused after a removal. There is no move action, so reordering needs our own action and row id. |
| Are its `addCollectionItem` and `removeCollectionItem` actions safe as they are? | They check no permission, `allow_add`, `allow_delete` or row limit. Override them to authorize, and keep limits in validation. |
| Can a page with one root component have lazy or polling children? | Yes: `loading="lazy"` or `"defer"`, and a `key` per child. Each child is its own request, so it authorizes itself. |

### Open

| Question | Why it matters |
|---|---|
| `ComponentWithFormTrait::instantiateForm()` returns a `FormInterface`, which an Application port may not expose. Where does the modal form contract live? | ADR 0002 and `ModalFormFactory` may need revision |
| Should ADR 0001 state that read-only child widgets are allowed? | Widgets |

## Design

| Question | By phase |
|---|---|
| Do forms bind to entities or to data objects? | 2 |
| `Authorizer::can()` takes no user and returns no reason. How do workers and denial messages work? | 2 |
| Resolution order of closure arguments (type then name) and its fallbacks. | 1 |
| Who rebuilds schemas for endpoints that are not components? | 2 |
| `TableCriteriaProvider` carries storage-neutral criteria only. How does a restriction needing DQL reach `TableDataSource`, without using Table's Infrastructure? | 3 |
| `RecordStore` must translate `CriteriaScope` itself, since it cannot reuse Table's adapter. How are the two translations kept identical? | 4 |
| A relation select in Form takes its own Doctrine scope class; a related resource's scope is not applied automatically. | 4 |
| Does a table widget over a resource entity receive that resource's criteria? | 4 |
| `ValueValidator` checks one value: do constraints declared on the entity class, and comparisons with sibling values, apply to cell edits and imports? | 3 |
| How do hosts register `CustomRule` ids? | 2 |
| `SchemaRecordResolver` and `ActionRecordResolver` overlap. One contract in Schema? | 2 |
| The notification inbox is phase 5, the shell that places it phase 4. | 4 |
| Can the table widget reuse the table's live behaviour? | 4 |
| Panel and Resource both need route loading. One loader or two? | 4 |
| Application may not use Symfony: dispatch events through PSR-14 or a port? | 4 |
| Resource cannot implement Transfer ports, so import scoping is repeated in importers. Acceptable? | 5 |
| Are relation managers deferred for too long? | 4 |

## Scope and defaults to confirm

- Proposed limits: page size at most 100, selection 1000, search 100 characters and 8 words.
- Proposed departures from Filament: an undeclared ability is a compile error, mass bulk queries are dropped, export formula protection is on by default.
- Planned fields exceed the roadmap's "about eight" for phase 2.
- Form generators are placed in phase 5, resource makers in phase 4.
- Shipping compiled CSS is undecided.
- `symfony/mailer` (and possibly `symfony/lock`) are missing from [dependencies](../dependencies.md).
- `UrlGenerator`, `JobDispatcher` and `RealtimePublisher` have no concept page.
- Third-party APIs named in concept pages are unverified unless stated.
