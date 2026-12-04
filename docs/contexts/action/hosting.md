# Hosting actions in a component

Context: Action · Phase: 2 · Status: spike

## Filament concept
Any stateful component can render, open, submit and chain actions. Resources, tables and schemas already do. Actions can also be opened from a URL. Sources: `actions/actions-in-livewire.md`, `actions/actions-frontend.md`, `actions/actions-overview.md`.

## Laravel mechanics
A Livewire trait keeps a `mountedActions` stack in the component snapshot, finds actions through `<name>Action()` methods, exposes `mountAction`, `callMountedAction`, `unmountAction` and `replaceMountedAction` to the browser, and syncs modals with an Alpine component. Query strings can mount an action on page load.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `ActionPath` | Ordered action names, parent to child |
| Domain | `MountedAction`, `ActionStack` | Name, record key, schema component key, arguments |
| Application | `Port\ActionRecordResolver` (proposed) | Implemented by the host's context |
| UI | `HostsActions` | Interface: `actions()` returns the host's builders; `recordResolver()` and `subject()` give context |
| UI | `Live\ActionHostTrait` | `#[LiveProp]` stack; `#[LiveAction]` `openAction`, `submitAction`, `closeAction`; `replaceAction()` for PHP |
| UI | `Twig\ActionModals` | Renders the stack once per root component |
| UI | TypeScript `action-modal` controller | Open, close, focus restore, Escape and backdrop |

The page will have one root LiveComponent ([ADR 0001](../../architecture/decisions/0001-livecomponent.md)), which hosts every action on it, including those in tables and schemas.

### Resolution
1. Rebuild the host's builders from PHP classes.
2. Look up the first name in the host registry, or in the schema or table identified by `ComponentKey`.
3. Resolve each further name among the parent's registered modal actions.
4. An unknown name is refused. Method names are never derived from browser input.

### State
| Value | LiveProp |
|---|---|
| Action names, record keys, component keys | Read-only (not writable by the browser) |
| Modal form data | Writable, validated on submit |
| Records, definitions, closures | Never stored |

Read-only state can still be stale or replayed, so each call reloads and authorizes: see [execution](execution.md).

## Usage
```php
#[AsLiveComponent]
final class ManagePost implements HostsActions
{
    use DefaultActionTrait;
    use ActionHostTrait;

    #[LiveProp]
    public int $postId;

    public function actions(): array
    {
        return [
            Action::make('archive')
                ->authorize(PostAbility::Archive)
                ->requiresConfirmation()
                ->action(fn (Post $record) => $record->archive()),
        ];
    }
    // recordResolver() returns a resolver scoped to the current user.
}
```

```twig
<div {{ attributes }}>
    <twig:Beacon:Action:Trigger name="archive" :recordKey="postId" />
    <twig:Beacon:Action:Modals />
</div>
```

## Differences and gaps
| Topic | Beacon |
|---|---|
| Discovery by method name and return type | Dropped for an explicit `actions()` registry |
| `{{ $this->deleteAction }}` | Trigger Twig component by name |
| Arguments from the template | Kept; always untrusted. Never use them to pick a record without the scoped resolver |
| `replaceMountedAction` | `replaceAction()`; the new action is checked again |
| `forceRender` and partial rendering | Not planned; LiveComponent re-renders the root |
| Host default getters | Methods on `HostsActions`, filled in by Resource and Table hosts |

### Opening from a URL
Planned for Phase 4, not for the first delivery. A query string will only open a modal, after the same checks. It will never run an action, including one without a modal. Parameter names are not decided.

### To be proven by the spike
- A modal action in a repeater row finds the same row after reordering. Rows need stable keys, not positions.
- A forbidden user is refused on a hand-crafted request.
- LiveComponent API details (read-only props, arguments of LiveActions, request protection) are unverified.
- Payload and latency when the whole root re-renders for each modal step.
