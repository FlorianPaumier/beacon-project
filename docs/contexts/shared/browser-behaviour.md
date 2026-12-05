# Browser behaviour and accessibility

Context: Shared · Phase: 1 · Status: partly built (0.3)

## Filament concept
A layer of client components handles dropdowns, modals, tooltips, sorting and state sync, loading heavy widgets on demand, with WCAG 2.2 AA as the target. Sources: `frontend/alpine-and-livewire.md`, `frontend/js-catalog.md`, `frontend/accessibility.md`.

## Laravel mechanics
Alpine ships with Livewire. Filament registers `Alpine.data` components, stores (theme, sidebar), plugins, Livewire request and commit hooks, partial re-rendering, `$wire.$entangle` state binding and `wire:ignore` around third-party editors. Heavy components load through `x-load`.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| UI | `assets/src/controllers/*_controller.ts` | Stimulus controllers for design-system behaviour |
| UI | `StimulusId` | PHP constants for controller identifiers, shared with templates |

Logic stays on the server. A controller handles only what needs the browser.

### Shared controllers

| Controller | Behaviour | Phase |
|---|---|---|
| `modal` | Open and close, focus trap and restore, scroll lock, only the top modal reacts to Escape | 1 |
| `section` | Collapse, optional persistence in local storage | 1 |
| `disabled-guard` | Block activation of `aria-disabled` elements | 1 |
| `dropdown` | Positioning with `@floating-ui/dom`, menu keyboard support | 2 |
| `tooltip` | Positioned tooltip, hidden by Escape first | 2 |
| `copy` | Clipboard with announced feedback | 2 |
| `sortable` | Drag with `sortablejs`, plus keyboard move | 2 |
| `theme` | Light, dark or system | 4 |
| `one-time-code`, `shortcut` | Digit inputs, key bindings | deferred |

Built: `modal`, `section` and `disabled-guard` (shared), plus `tabs` and `schema` (Schema layouts); the compiled output is committed in `assets/dist/controllers/`. Controllers for fields, tables, notifications, widgets, wizard, sidebar, global search and unsaved-changes warnings belong to their contexts.

### State and events
- Field state will bind with `data-model`, including debounce and blur modifiers. Browser controllers write to a native input and dispatch `input` or `change`.
- Third-party widgets that own their DOM will be wrapped in `data-live-ignore`.
- Server to browser signals use LiveComponent browser events; browser to browser uses Stimulus `dispatch()`. Event names will be prefixed `bk:`, for example `bk:modal:open` with an `id`.
- Controllers must clean up in `disconnect()`.
- Heavy controllers will be declared lazy so their code loads only when the element appears.
- Navigation uses Turbo Drive. Controllers must survive being disconnected and reconnected.
- Partial re-rendering of one fragment has no direct equivalent: the live component re-renders and morphs. Payload size is a spike measure. Child components or deferred loading are the fallbacks.

### Accessibility rules
- Target WCAG 2.2 AA.
- Modals: `dialog` or `alertdialog` role, `aria-modal`, labelled by heading, described by description when present.
- Menus: `aria-haspopup`, `aria-expanded`, `aria-controls`, arrow, Home, End and typeahead keys, focus returned to the trigger.
- Collapsibles: `aria-expanded`, `aria-controls`, a label that changes with state.
- Errors: `aria-invalid` and `aria-describedby` on the real control; collapsed ancestors open when a hidden control is invalid.
- Live regions announce asynchronous results, reordering and notifications.
- Reordering always has a keyboard path.
- Provide a skip link (Panel layout), a screen-reader-only utility, reduced-motion support and right-to-left layout.

## Usage

```twig
<div {{ stimulus_controller(constant('Devgeek\\BeaconAdmin\\Shared\\UI\\StimulusId::SECTION'), { persist: true }) }}
     class="bk-section">
</div>
```

## Differences and gaps
- No client code is copied from Filament; behaviour is rewritten in TypeScript.
- There is no JavaScript builder API for notifications. Notifications are created on the server.
- There is no client-side `$get` or `$set`. Client-only reactivity shortcuts are Schema's decision.
- Tooltip, key binding and async loader plugins are replaced by Stimulus; no global `window` objects are planned.
- Identifiers generated for bundle controllers by StimulusBundle are unverified. Fix them once in `StimulusId`.
- Accessibility is a design target only. It will need automated checks in Panther runs and a manual audit; neither exists.
