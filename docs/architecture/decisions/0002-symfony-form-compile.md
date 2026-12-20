# 0002: Schemas compile to Symfony Form

Status: accepted with the modal adapter described below.

## Context

Filament schemas own state, validation and rendering. Symfony already provides validation, CSRF and data transformation through Form and Validator.

## Decision

Field definitions compile to a Symfony Form. The action host keeps a writable array of form values and rebuilds the form through `ModalFormFactory` before validation. The adapter supplies a Symfony Form view to Twig in its presentation context and returns plain validated data and errors through the port.

The compiler lives in `Form/UI/FormType`. Symfony Form types and `FormInterface` are part of the delivery mechanism, and UI may not reference Infrastructure.

## Consequences

- Form Domain stays free of Symfony.
- Behaviour with no Form equivalent needs custom types or form events.
- Action modals reach this compiler through the `ModalFormFactory` port. Its signature stays independent of Symfony. [Form integration tests](../../../tests/Form/SchemaFormTest.php)
