# 0001: LiveComponent as state engine

Status: accepted. The Phase 0 spikes were skipped: the maintainer judged them doable, so nothing here is prototyped.

## Context

Filament is built on Livewire: stateful server components re-rendered over AJAX.

## Decision

Use Symfony UX LiveComponent, with Turbo for navigation and Stimulus (TypeScript) for browser behaviour. One root LiveComponent per page.

Since 0.2, the UI kit also ships small self-contained live components (Modal, Tabs, Toasts) that hold no record and run no side effect.

## Consequences

- Only serializable state survives a request; schemas are rebuilt each time.
- Components need stable keys so the server can find them again.
- Every `LiveAction` is a public endpoint: authorize on each call.
- Fails if the spike shows repeaters or modal actions cannot be addressed reliably.
