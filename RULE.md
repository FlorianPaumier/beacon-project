# RULE.md — Beacon Admin architecture rules

## Objective

A Symfony bundle (`devgeek/beacon-admin`) that brings Filament's admin panel architecture to Symfony: declarative, fluent, extensible, server-driven, no single-page application. Target: PHP 8.4+, Symfony 7.4 and 8, UX LiveComponent, Turbo, Stimulus, Twig, Tailwind CSS.

## Golden rule

**Port the architecture, not the code.** Replace each Laravel coupling with the Symfony equivalent.

| Filament | Beacon |
|---|---|
| Service container (`app()`) | Constructor injection |
| Eloquent | Doctrine ORM |
| Livewire | UX LiveComponent, with Turbo |
| Alpine.js | Stimulus controllers in TypeScript |
| Blade | Twig and Twig components |
| Artisan commands | Console commands |
| Policies and gates | Voters |
| Validation | Validator and Form |
| Queues | Messenger |
| Notifications | Notifier |

## Packaging

One bundle, namespace `Devgeek\BeaconAdmin`. It may be split into packages later, so keep dependencies between areas one-way: support, then schemas, then forms and tables, then panels.

## Components

```php
TextInput::make('email')
    ->label('Email address')
    ->email()
    ->required()
    ->maxLength(255);
```

- Components are plain objects created with `make()`, not services.
- No `final` and no `readonly` component classes: users subclass them.
- Setters share the property name and return `$this`. Getters are `get` + name, booleans `is` + name.
- Values may be literals or closures, resolved by `evaluate()`.
- Closure parameters are resolved by type, then by name. An unresolvable parameter throws.
- Every component has a stable key, so it can be found again on the next request.

## State and reactivity

- One root LiveComponent per page. Only serializable state survives a request; schemas are rebuilt from PHP classes.
- Authorization is checked on the server on every action.
- Turbo handles navigation.
- Mercure is optional. Without it, poll.
- Proposed, to be proven by the spike: schemas compile to Symfony Form types.

## Doctrine

- Queries go through repositories or query builders owned by the data layer, never inside templates.
- Never load an unfiltered, unpaginated table.
- Persist relations through form data mapping, with adders and removers.

## Frontend

- One Twig component per UI component.
- No Tailwind classes in Twig: style hook classes prefixed `bk-` with `@apply`.
- Stimulus controllers only, written in TypeScript and kept small. Logic stays on the server.
- Proposed: the bundle ships compiled JavaScript, so host applications need no Node.
- If any third-party CSS or code is copied, keep its license notice.

## Dependencies

- Prefer `symfony/ux-*` packages.
- Optional features belong in `suggest` and are guarded when absent.
- Experimental packages stay behind our own interfaces.

## Naming and testing

- Full names: `$exception`, not `$e`.
- Tests for every component; functional tests for pages; browser tests for interactive behaviour.
- `make check` must pass.

## Commits

Conventional commits (`feat:`, `fix:`, `docs:`, `chore:`), present tense.
