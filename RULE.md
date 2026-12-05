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

One bundle, namespace `Devgeek\BeaconAdmin`. It may be split into packages later.

## Architecture

Code is organised as bounded contexts, each with Clean Architecture layers: `src/<Context>/{Domain,Application,Infrastructure,UI}`. Details in `docs/architecture/`.

A context may use only itself and the contexts on its line:

```
Shared        -> (none)
Schema        -> Shared
Notification  -> Shared
Action        -> Shared, Schema, Notification
Form          -> Shared, Schema, Action
Infolist      -> Shared, Schema, Action
Table         -> Shared, Schema, Action, Form
Widget        -> Shared, Schema, Action, Table
Panel         -> Shared, Schema, Action, Notification, Form, Widget
Resource      -> Shared, Schema, Action, Notification, Form, Infolist, Table, Widget, Panel
Auth          -> Shared, Schema, Action, Notification, Form, Panel
Transfer      -> Shared, Schema, Action, Form, Table, Notification
Testing       -> all contexts
```

The bundle class and `DependencyInjection/` may use everything.

| Layer | May use |
|---|---|
| Domain | PHP only |
| Application | Domain |
| Infrastructure | Application, Domain, Symfony, Doctrine, Twig, third-party libraries behind ports |
| UI | Application, Domain, Symfony, Twig |

- Talk to the outside through ports in `Application/Port`. UI never references Infrastructure.
- A context's Infrastructure never uses another context's Infrastructure.
- Domain classes are `final readonly`.
- Deptrac enforces layers and contexts (`make deptrac`).

## Components

```php
TextInput::make('email')
    ->label('Email address')
    ->email()
    ->required()
    ->maxLength(255);
```

- Components are fluent builders in `UI/Builder`, created with `make()`, not services.
- Builders are neither `final` nor `readonly`: users subclass them. They compile to Domain definitions with `toDefinition()`.
- Setters share the property name and return `$this`. Getters are `get` + name, booleans `is` + name.
- Values may be literals or closures, resolved by `evaluate()`.
- Closure parameters are resolved by type, then by name. An unresolvable parameter throws.
- Every component has a stable key, so it can be found again on the next request.

## State and reactivity

- One root LiveComponent per page. Only serializable state survives a request; schemas are rebuilt from PHP classes.
- Authorization is checked on the server on every action.
- Turbo handles navigation.
- Mercure is optional. Without it, poll.
- Proposed, to be proven by the spike: schemas compile to Symfony Form types. There is one form system.

## Doctrine

- Queries go through repositories or query builders owned by the data layer, never inside templates.
- Never load an unfiltered, unpaginated table.
- Persist relations through form data mapping, with adders and removers.

## Security

- Upload endpoints sit behind the firewall, with CSRF protection and a voter check.
- Never guess a display label from an arbitrary entity property.
- Every `LiveAction` reloads its record through the scoped query and checks permission again.
- Route names come from definitions, not from string building in templates.
- Menu entries are filtered by permission wherever they are rendered.
- Stimulus identifiers are defined once and shared by templates and controllers.

## Frontend

- One Twig component per UI component.
- No Tailwind classes in Twig: use hook classes prefixed `bk-`, styled in plain CSS with `--bk-*` variables.
- Stimulus controllers only, written in TypeScript and kept small. Logic stays on the server.
- Sources live in `assets/src/`; the compiled `assets/dist/` is committed (`make assets`: `typescript:build` of `sensiolabs/typescript-bundle`, SWC on Bun), so host applications need no Node.
- No server-side JavaScript. Bun only compiles, while developing this bundle.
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
