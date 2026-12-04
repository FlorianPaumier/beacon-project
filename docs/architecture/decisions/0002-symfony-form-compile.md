# 0002: Schemas compile to Symfony Form

Status: proposed, pending the Phase 0 spike.

## Context

Filament schemas own state, validation and rendering. Symfony already provides validation, CSRF and data transformation through Form and Validator.

## Decision

Field definitions compile to a Symfony Form type, used by a LiveComponent through `ComponentWithFormTrait`. There is one form system only.

The compiler lives in `Form/UI/FormType`. Symfony Form types and `FormInterface` are part of the delivery mechanism, and UI may not reference Infrastructure.

## Consequences

- Form Domain stays free of Symfony.
- Behaviour with no Form equivalent needs custom types or form events.
- Action modals reach this compiler through the `ModalFormFactory` port. Its signature must not expose Symfony types.
