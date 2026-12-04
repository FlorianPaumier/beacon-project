# Action assertions

Context: Testing · Phase: 5 · Status: planned

## Filament concept
One API targets any action (page, table row, header, bulk, inside a schema, nested in a modal), runs it, and asserts its appearance and modal. Sources: `core/testing-actions.md`.

## Laravel mechanics
A `TestAction` object builds the context; Livewire macros mount, fill and call the action on the component. Nested actions are given as an array. Action classes can be named by attribute.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| UI | `ActionTarget` | Fluent description: name, record id, component key, bulk flag, arguments |
| UI | `ActionAssertions` | Trait used by `PageTester` |

### Targeting

| Method | Selects |
|---|---|
| `ActionTarget::make('send')` | Page action |
| `->inComponent('customer')` | Action inside a schema component |
| `->inTable()` | Table header action |
| `->onRecord($id)` | Table row action |
| `->bulk()` | Bulk action on the current selection |
| `->withArguments([...])` | Arguments sent with the call |

An array of targets will express a path through nested modals.

### Methods

| Group | Methods |
|---|---|
| Run | `mountAction`, `fillActionForm(array $data)`, `callMountedAction`, `callAction($target, array $data = [])`, `unmountAction` |
| Presence | `assertActionExists`, `assertActionDoesNotExist`, `assertActionVisible`, `assertActionHidden`, `assertActionEnabled`, `assertActionDisabled`, `assertActionsInOrder` |
| Appearance | `assertActionHasLabel`, `assertActionHasIcon`, `assertActionHasColor`, `assertActionHasUrl`, `assertActionOpensInNewTab` |
| Modal | `assertActionMounted`, `assertActionNotMounted`, `assertModalSee`, `assertModalDontSee`, `assertHasActionErrors`, `assertHasNoActionErrors` |
| Security | `assertActionRefused($target)` |

Rules:
- Helpers will call the same live actions as the browser, addressing the action by component key and record id.
- `callAction` on a hidden or disabled action must fail the test, and the server must refuse it.
- `assertActionRefused` sends the call even though no button is shown, to prove authorization is checked on the server. Include the case where permission is revoked after the modal was opened.
- To inspect a modal, mount without calling.
- Appearance checks read the evaluated definition, not HTML.

## Usage

```php
$send = ActionTarget::make('send')->onRecord($invoice->getId());

$this->beaconPage(ListInvoices::class)
    ->actingAs($accountant)
    ->mountAction($send)
    ->assertModalSee($invoice->getRecipientEmail())
    ->fillActionForm(['subject' => 'Your invoice'])
    ->callMountedAction()
    ->assertHasNoActionErrors()
    ->assertNotified();

$this->beaconPage(ListInvoices::class)
    ->actingAs($guest)
    ->assertActionRefused($send);
```

## Differences and gaps
- Identifying an action by class name is deferred; targets use names.
- Aliases for "halted" or "held" actions are dropped: assert that it is still mounted.
- The whole approach depends on modal actions being addressable, a Phase 0 spike item ([ADR 0001](../../architecture/decisions/0001-livecomponent.md), proposed).
- Sending a call for an action that is not rendered needs the test helper to allow it (unverified).
- Closure matching on arguments is dropped; there is no stored mounted action list to inspect unless Action exposes one.
