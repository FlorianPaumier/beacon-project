# 0001: LiveComponent as state engine

Status: accepted and verified through the Phase 2 action host.

## Context

Filament is built on Livewire: stateful server components re-rendered over AJAX.

## Decision

Use Symfony UX LiveComponent, with Turbo for navigation and Stimulus (TypeScript) for browser behaviour. One root LiveComponent per page.

Since 0.2, the UI kit also ships small self-contained live components (Modal, Tabs, Toasts) that hold no record and run no side effect.

## Consequences

- Only serializable state survives a request; schemas are rebuilt each time.
- Components need stable keys so the server can find them again.
- Every `LiveAction` is a public endpoint: authorize on each call.
- An opened action keeps a server-owned record key. The host reloads and reauthorizes it on submit, including after reordering. [Action host tests](../../../tests/Action/ActionHostTest.php)
