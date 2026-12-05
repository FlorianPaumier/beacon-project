# Browser behaviour and accessibility

Context: Shared · Phase: 1 · Status: built (0.3)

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
- Accessibility is a design target. The markup rules below are asserted by unit tests; automated checks in browser runs and a manual audit do not exist (see Not built).

## Built in 0.3
- Controllers `modal`, `section`, `disabled-guard` (shared), `tabs`, `schema`, `condition` and `copy` (their contexts), compiled into `assets/dist/controllers/`; `StimulusId` constants are checked against `assets/package.json` and the templates.
- Modal markup: `<dialog>` with `aria-modal="true"`, an accessible name from its heading, and a named close button. Collapsibles: `aria-expanded` and `aria-controls`. Disabled links and buttons: `aria-disabled` and the guard. Toasts: a polite live region. Field errors: `role="alert"`.
- Button tooltips are linked with `aria-describedby`; a disabled button with a tooltip is wrapped in a focusable element so the tooltip stays reachable by keyboard.
- Styles: a `bk-sr-only` utility, a global `prefers-reduced-motion` rule (animations and transitions cut to near zero), and logical CSS properties only (`margin-inline-start`, `border-inline-end`, `text-align: start`), so the layout mirrors under `dir="rtl"`. A test rejects physical `left` and `right` properties in `base.css`.

### Not built
| Item | Phase | Reason |
|---|---|---|
| `dropdown`, `tooltip` (positioned), `sortable` controllers; menu keyboard rules | 2 | Listed as phase 2 above, with the first menu and reordering features. `copy` was built early for Schema text |
| `theme` controller and storing the choice under `beacon:theme` | 4 | Needs the Panel shell and an inline script before first paint, which needs a CSP nonce or hash |
| Skip link, live-region announcements for reordering and navigation | 4 | The skip link belongs to the Panel layout; reordering arrives with `sortable` |
| `data-model` field state binding, `data-live-ignore` wrappers, `bk:` event convention, lazy heavy controllers | 2 | They arrive with the first field that needs them (Form) |
| `aria-invalid` and `aria-describedby` on the real control, opening collapsed ancestors on error | 2 | Field rendering belongs to Form |
| Automated accessibility checks (Panther) and a manual audit | 4 | Needs the application shell to drive real pages; the tool is not chosen |
| `one-time-code`, `shortcut` controllers | deferred | No consumer |
