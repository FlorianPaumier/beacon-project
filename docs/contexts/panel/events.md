# Events

Context: Panel · Phase: 4 · Status: planned

## Filament concept

A few events mark panel serving, tenant selection, registration and email change, next to framework authentication events and browser events. Source: `panels/events.md`.

## Laravel mechanics

Laravel events dispatched by middleware, the facade and auth pages; Livewire server events to refresh the sidebar or topbar; browser events for theme and search; queue middleware that restores the panel in jobs.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Application | `Event/PanelRequested` | Dispatched once the panel context is set and the user is known |
| Application | `Event/ShellBuilt` | Lets listeners observe the assembled shell |
| Infrastructure | `PanelRequestSubscriber` | Dispatches `PanelRequested` |
| UI | `Live/PageComponent` | Emits a live event to refresh chrome after changes |
| UI | TypeScript controllers | Browser events prefixed `beacon:` |

Events will be plain objects sent through the PSR-14 style dispatcher. Application may not use Symfony, so it needs either the PSR interface or a small dispatcher port; this choice is open.

## Usage

```php
#[AsEventListener]
final class ApplyAccountLocale
{
    public function __invoke(PanelRequested $event): void
    {
        // set locale for $event->panel
    }
}
```

```js
window.addEventListener('beacon:theme-changed', (event) => console.log(event.detail));
```

## Event ownership

| Filament event | Beacon owner |
|---|---|
| Serving | Panel: `PanelRequested` |
| Record created, updated, saved | [Resource pages](../resource/pages.md) |
| Registered, email change verified | [Auth](../auth/registration-and-recovery.md) |
| Login attempt, failure, success, logout | Symfony Security events |
| Tenant set | [Tenancy](../auth/tenancy.md), deferred |
| Sidebar or topbar refresh | Live component event |
| Theme changed | Browser event |
| Search results ready | Internal to the search controller |

## Rules

- Events inform. They do not grant access, and a listener's absence must never weaken a check.
- An operation that listeners may stop will use an explicit "before" event with a veto method, dispatched before any write. An event sent after the change is never presented as a veto point.
- Payloads carry identifiers or entities already authorized, never passwords or tokens.
- Jobs receive the panel identifier in the message instead of restoring ambient state.

## Differences and gaps

- Importing and exporting job context belongs to the Transfer context.
- There is no global serving callback; use a listener.
- Browser event names are a public contract once released and will be documented with their controllers.
- Sidebar refresh with server-rendered Twig chrome may need a Turbo Stream or a small live component. This is undecided.
