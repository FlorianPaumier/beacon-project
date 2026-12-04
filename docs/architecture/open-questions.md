# Open questions

Raised while translating the reference. None is settled; the phase column says by when it must be.

## Spike (phase 0)

| Question | Why it matters |
|---|---|
| The LiveComponent endpoint sits outside the panel path by default. Does the panel firewall cover it? | Unprotected server actions |
| What CSRF protection do live requests have? | Upload and action safety |
| `ModalFormFactory` must not expose Symfony types, yet `ComponentWithFormTrait` needs a form object. | ADR 0002 may need revision |
| Does `LiveCollectionType` keep a stable identity per row? | Repeater and modal-in-row |
| One root LiveComponent per page (ADR 0001) against lazy or polling child widgets. | ADR 0001 may need an exception |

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
