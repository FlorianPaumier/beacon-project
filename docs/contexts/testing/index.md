# Testing

![Illustration for the testing context](../../images/contexts/testing.webp)

Public test helpers that host applications will use to test their own pages built with Beacon. The bundle's internal tests are a separate matter.

## Allowed dependencies

All contexts, see [contexts](../../architecture/contexts.md). No other context may depend on Testing. The [layer](../../architecture/layers.md) rules still apply.

## Ports

Testing will implement other contexts' ports with recording fakes, in `Testing/Infrastructure`:

| Port faked | Owner | Use |
|---|---|---|
| `NotificationSender` | Notification | Record sent notifications |
| `JobDispatcher` | Shared | Record queued work instead of running it |
| `FileStorage` | Form | In-memory uploads |
| `Authorizer` | Shared | Not faked by default, so real voters are exercised |

Assertion traits live in `Testing/UI`, which may not reference Infrastructure. To read what a fake recorded, Testing needs its own read ports, proposed as `SentNotificationLog` and `DispatchedJobLog`. Both are listed in [ports](../../architecture/ports.md) as proposals.

## Packaging

Helpers will need PHPUnit, BrowserKit and DomCrawler in the host's development dependencies. Foundry and DAMA DoctrineTestBundle are recommended, not required. The `Testing` directory must be excluded from production service loading. The layer table does not list PHPUnit as allowed for UI. The exception is stated in `deptrac.layers.yaml`: `Testing/UI` is its own layer, `TestingUI`, which alone may use PHPUnit; the production UI layer is unchanged.

## Pages

| Page | Concept | Phase | Status |
|---|---|---|---|
| [Test harness](test-harness.md) | Setup, authentication, page recipes | 1 (recipes: 4) | built (0.3) |
| [Schema and form assertions](schema-assertions.md) | State, fields, validation, wizard, repeater | 5 (basics: 1) | built (0.3) for the basics |
| [Action assertions](action-assertions.md) | Targeting, running and inspecting actions | 5 | planned |
| [Table assertions](table-assertions.md) | Records, columns, search, sort, filters, bulk | 5 | planned |
| [Notification and transfer assertions](notification-and-transfer-assertions.md) | Sent notifications, import rows, export dispatch | 5 | planned |

Each context still needs its own tests as it is built; this does not wait for the public helpers.
