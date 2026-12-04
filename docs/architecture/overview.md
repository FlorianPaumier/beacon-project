# Architecture overview

## Goal

A Symfony bundle (`devgeek/beacon-admin`, namespace `Devgeek\BeaconAdmin`) that brings Filament's admin panel architecture to Symfony. Port the architecture, not the code.

## Shape

```
src/
  <Context>/
    Domain/          final readonly definitions and rules, pure PHP
    Application/     use cases and ports
    Infrastructure/  adapters: Doctrine, filesystem, Mercure, Messenger...
    UI/              builders, Live and Twig components, controllers, form types
  BeaconAdminBundle.php
  DependencyInjection/
```

## Two axes

- **Contexts** cut by business concept: see [contexts](contexts.md).
- **Layers** cut by technical concern: see [layers](layers.md).

A dependency must be allowed on both axes. [Deptrac](deptrac.md) will check both.

## Request flow

1. A UI component (LiveComponent, controller) receives a request.
2. A page class rebuilds its schema from builders, which compile to Domain definitions.
3. The UI calls an Application use case.
4. The use case asks `Authorizer`, then talks to ports.
5. Infrastructure adapters implement the ports.
6. Twig renders the result.

Definitions are never serialized. Only component state and stable keys survive a request.

## Decisions

- [0001: LiveComponent as state engine](decisions/0001-livecomponent.md)
- [0002: Schemas compile to Symfony Form](decisions/0002-symfony-form-compile.md)
- [0003: Immutable domain, fluent UI](decisions/0003-domain-ui-split.md)

See also [risks](risks.md) and [open questions](open-questions.md).
