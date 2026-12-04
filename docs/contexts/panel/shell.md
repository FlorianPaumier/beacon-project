# Shell and frontend

Context: Panel · Phase: 4 · Status: planned

## Filament concept

The shell is the page layout around content: head, sidebar, topbar, page header, a centred simple layout, and the browser behaviour that goes with them. Source: `panels/panels-frontend.md`.

## Laravel mechanics

Blade layout views, Livewire `Sidebar`, `Topbar` and `GlobalSearch` components, Alpine stores for sidebar and theme, small JavaScript modules, and Tailwind CSS with `fi-` classes. Single-page navigation uses `wire:navigate`.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | `LayoutKind`, `PageChrome` | Full or simple layout; title, heading, breadcrumbs |
| Application | `BuildShell` | Collects navigation and user menu for the request |
| UI | `Twig/Layout`, `Twig/SimpleLayout` | Document shell and centred card layout |
| UI | `Twig/Sidebar`, `Twig/Topbar`, `Twig/PageHeader`, `Twig/Breadcrumbs` | Static chrome |
| UI | Notification's `Live\NotificationInbox` | Bell and unread count, placed by the layout (from Phase 5) |
| UI | TypeScript Stimulus controllers `sidebar`, `theme`, `shortcut`, `unsaved-changes` | Browser behaviour |

Chrome will be plain Twig components. Only parts that change without navigation become live components, which keeps payloads small and respects the one-root-component-per-page decision. Whether a small live component may sit beside the page root must be confirmed in the spike.

## Usage

```twig
{% extends '@BeaconAdmin/panel/layout.html.twig' %}

{% block page_title %}Reports{% endblock %}

{% block header_actions %}
    <twig:Beacon:Action:Trigger name="export" />
{% endblock %}

{% block content %}
    <p>Report body</p>
{% endblock %}
```

## Browser behaviour

| Behaviour | Beacon |
|---|---|
| Sidebar open state, collapsed groups | `sidebar` controller, stored in `localStorage` |
| Mobile sidebar | Focus trap, Escape to close, focus restored, `inert` when hidden |
| Theme before first paint | Small inline script; needs a CSP nonce or hash when CSP is on |
| Navigation without reload | Turbo Drive; controllers must tolerate reconnection |
| Unsaved changes | Stimulus controller on `beforeunload` and Turbo visit events |
| Server errors on live requests | Translated toast, only outside debug mode |

## Templates and hooks

- Every layout block (`page_title`, `header_actions`, `content`, `sub_navigation`) will be defined by the layout itself, and a functional test will assert that each renders.
- CSS hooks use the `bk-` prefix: `bk-layout`, `bk-sidebar`, `bk-topbar`, `bk-page`, `bk-header`.
- Stimulus identifiers will be written in one place and registered by StimulusBundle. A browser test will check that every `data-controller` used in templates exists.

## Accessibility

The layout will have a skip link, labelled icon buttons, `aria-expanded` and `aria-controls` on toggles, and logical CSS properties for right-to-left text. No audit exists yet.

## Differences and gaps

- No client-side store framework: state lives in the DOM and `localStorage`.
- Top navigation mode and fully collapsible sidebar are lower priority inside Phase 4.
- Replacing the sidebar or topbar will be done by Twig template override or a configured component name.
- All visible strings go through the Translator, including strings used by controllers.
- Tailwind class names stay out of Twig, per project rules.
