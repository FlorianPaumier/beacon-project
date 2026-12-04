# 0003: Immutable domain, fluent UI

Status: accepted.

## Context

Filament components are mutable fluent objects that mix configuration, evaluation and rendering. Beacon wants that developer experience and a framework-free core.

## Decision

- `Domain`: `final readonly` definitions, pure PHP.
- `UI/Builder`: fluent `make()` objects, neither final nor readonly so users can subclass them.
- Builders compile to definitions through `toDefinition()`.

## Consequences

- Rules and use cases are testable without a kernel.
- Two classes per component.
- A user subclass changes builder behaviour, not Domain behaviour.
