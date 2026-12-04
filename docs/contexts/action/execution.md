# Action execution

Context: Action · Phase: 2 · Status: planned

## Filament concept
Submitting an action runs a fixed pipeline: checks, rate limit, transaction, validation, hooks, handler, then a success or failure outcome with notification and redirect. `halt()` keeps the modal open and `cancel()` closes it. Sources: `actions/actions-overview.md`, `actions/modals.md`, `actions/actions-in-livewire.md`.

## Laravel mechanics
`callMountedAction()` on a Livewire trait re-resolves the stack, evaluates closures by parameter name and type, uses `DB::beginTransaction()`, Gate and policies, a Livewire rate limit package and Laravel events. Custom actions are allowed by default when no authorization is declared.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `ActionContext` | Host key, action path, record key, arguments |
| Domain | `ActionOutcome`, `ActionStatus` | Success, failure, halted, cancelled, refused; redirect target |
| Domain | `ActionHalted`, `ActionCancelled` | Control flow, each with a rollback flag |
| Domain | `LifecycleHooks` | Ordered closures |
| Application | `OpenAction`, `OpenActionHandler` | Check, fill the modal, or run at once when there is no modal |
| Application | `RunAction`, `RunActionHandler` | The pipeline below |
| Application | `Port\ActionRecordResolver` (proposed) | `find(context)` through the host's scoped query |
| Application | `Port\ActionThrottle`, `Port\ActionEventPublisher` (proposed) | Rate limit; before and after events |
| Infrastructure | `SymfonyActionThrottle` | `symfony/rate-limiter` (optional package) |
| Infrastructure | `SymfonyActionEventPublisher` | EventDispatcher |
| UI | `Live\ActionHostTrait` | LiveActions that call the two handlers; see [hosting](hosting.md) |

### Pipeline of `RunActionHandler`

| Step | Work | On failure |
|---|---|---|
| 1 | Resolve the definition (and its parents) from the rebuilt host | Refused |
| 2 | Reload the record with `ActionRecordResolver` | Refused: not found or out of scope |
| 3 | `Authorizer::can()` for this action and each parent | Refused |
| 4 | Evaluate hidden and disabled against the reloaded record | Refused |
| 5 | `ActionThrottle` | Throttled notification |
| 6 | Begin the transaction if `databaseTransaction()` | |
| 7 | `beforeFormValidated`, validate through `ModalFormFactory`, `afterFormValidated`, `mutateDataUsing` | Modal stays open with errors; rollback |
| 8 | `before`, handler, `after` | Halt or cancel; other errors roll back and bubble up |
| 9 | Commit, send notification, resolve redirect | |

Actions without a record (page header, create) skip step 2 and authorize against the subject class. Anything they later read by key will go through a scoped query and be authorized.

### Closure parameters
`ValueEvaluator` will resolve by type, then name: `$record`, `$data`, `$arguments`, `$action`, `$context`, plus services by type. An unresolvable parameter throws.

## Usage
```php
Action::make('sendEmail')
    ->authorize(OrderAbility::Email)
    ->rateLimit(5)                        // attempts per minute
    ->databaseTransaction()
    ->schema([Textarea::make('message')->required()])
    ->before(function (Order $record, ActionRun $run): void {
        if ($record->isLocked()) {
            $run->cancel();
        }
    })
    ->action(fn (Order $record, array $data, SendOrderEmail $send) => $send($record, $data['message']))
    ->successNotificationTitle('Email sent')
    ->failureNotificationTitle('Could not send')
    ->successRedirectRoute('orders_index');
```
`ActionRun` is the Application object injected into closures; it offers `halt()`, `cancel()`, `success()`, `failure()` and `redirect()`. `Textarea` is a Form builder used by the host: Action only sees a Schema component.

## Differences and gaps
| Topic | Beacon |
|---|---|
| No declared authorization means allowed | Reversed: compile error. A deliberately open action must name a public ability that a voter grants |
| `authorize()` with a bool, closure or response object | Only abilities, checked by `Authorizer`. Extra conditions go in a voter, `visible` or `disabled` |
| `authorizeAny` | Express it in a voter |
| Visibility rechecked on submit | Kept, in addition to authorization |
| `bootUsing` | Dropped: definitions are rebuilt on each request, so configure them in the builder |
| Success and failure redirect URL | Route name or URL through `UrlGenerator` |
| Rate limit on opening | Not automatic. Same limit may be applied to `OpenActionHandler` later |

- `Authorizer` returns a yes or no. The denial message will come from `authorizationMessage()`. A voter-supplied reason is not available through the port.
- Throttle keys will combine user (or client address), host, action and record.
- A transaction covers only the database. Mail or HTTP calls inside the handler will not be undone; dispatch them after commit.
- Notifications raised inside a rolled-back run are still sent if the handler sends them itself.
- Checking and then writing is not atomic. Handlers that need it should lock the row; the resolver has no lock option yet.
- Handler exceptions will not be shown to the user verbatim.
