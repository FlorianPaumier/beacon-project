# Feasibility report: Filament concepts on Symfony (target v0.1)

Date: 2026-12-03. Based on reading `docs/`, `RULE.md` and the repository. **Nothing was prototyped**, so every feasibility rating is a judgment until the spike passes.

## Verdict

Feasible as a port of the architecture. Full Filament parity (about 2,400 PHP and 178 JS files in the local checkout) is not a v0.1 goal.

## Decisions

| # | Topic | Decision | Origin |
|---|---|---|---|
| 1 | v0.1 scope | Create the components and their style | Your answer |
| 2 | Reactivity | UX LiveComponent, with Turbo | Your answer |
| 3 | Component identity | Stable component keys from the start | Your answer |
| 4 | Closure injection | Keep it where it fits Symfony patterns (it does, see below) | Your answer |
| 5 | JavaScript | Stimulus controllers only, written in TypeScript | Your answer |
| 6 | Proof | 5 day spike before building | Your answer |
| 7 | Forms | Build on Symfony Form and Validator | Recommendation |
| 8 | Relations | Persist through Doctrine and form data mapping | Recommendation |
| 9 | Nesting | One root LiveComponent per page, one repeater level in v0.1 | Recommendation |
| 10 | Name | Keep `devgeek/beacon-admin` and `Devgeek\BeaconAdmin` | Recommendation, not yet confirmed |
| 11 | Packaging | One bundle, split later | Accepted earlier |
| 12 | Core term | **Resource**; avoid "CRUD controller" | Recommendation, not yet confirmed |

## My reading of "creation of the components and style"

v0.1 delivers a styled component set: layout (section, grid, tabs), about eight fields, a basic table, buttons, badges and a modal. A full panel with authentication, navigation and resources comes after. If v0.1 must include list/create/edit/delete screens for an entity, say so: it changes the size considerably.

## How each translation works

| Filament | Symfony | Rating | Note |
|---|---|---|---|
| Livewire component | LiveComponent (`LiveProp`, `LiveAction`) | Hard | Only serializable state survives a request. Schemas are rebuilt from PHP classes each time. |
| Fluent schema objects | Plain PHP value objects that compile to a Symfony Form type | Medium | Gives validation, CSRF, data transformers and `ComponentWithFormTrait`. This compile step is our main original code. |
| Closure injection | Resolver chain modelled on controller argument resolvers: by type, then by name; app services by type | Medium | Fits Symfony. Unresolvable parameters must throw a clear error. |
| Repeater | `LiveCollectionType` | Medium | Nested repeaters deferred. |
| Dependent fields | Form events, rebuilt on each re-render | Medium | Spike item. |
| Action modal | LiveComponent addressed by component key and record id | Hard | Spike item. Authorization must be rechecked on the server on every call. |
| File upload | `ux-upload` (experimental) or `FileType` | Hard | Spike item. |
| Alpine components | Stimulus, TypeScript | Hard (volume) | Rewrite behaviour, copy no Alpine code. |
| Eloquent relations | Doctrine associations | Hard | Needs `by_reference: false`, adders and removers, `orphanRemoval` where intended. |
| Blade | Twig components | Easy | |
| Policies, queues, translations | Voters, Messenger, Translator | Easy | |

## TypeScript consequence

AssetMapper does not compile TypeScript. Recommended: keep sources in `assets/src/`, compile them while developing this bundle, and ship JavaScript in `assets/dist/`, as UX packages do. Host apps then need no Node. This adds a Node or Bun service to `compose.yaml`, type checking in `make check` and CI, and a check that `dist` matches the sources. Alternative: `sensiolabs/typescript-bundle` in the host app, which pushes the build onto every user.

## Spike (5 days, throwaway)

| Test | Passes when |
|---|---|
| Repeater in a live form | Rows added and removed, errors shown on the right row, saved through Doctrine |
| Dependent select | Second list follows the first, value survives a failed submit |
| Modal action in a repeater row | Same row is found after reordering; forbidden user is refused |
| File upload | File survives a validation error and is stored once |
| TypeScript controller | Compiled file loads in a test app through AssetMapper |

If any fails, revisit decision 2 or 7 before writing components.

## What stays

- `composer.json` core: Symfony 7.4 and 8, Twig, Doctrine, LiveComponent, Turbo, Stimulus, autocomplete with Tom Select, icons.
- PHP 8.4, 8.5, 8.6 matrix, Docker setup, `Makefile`, ParaTest, PHPStan, Mago, CS Fixer.
- Mercure optional with polling fallback.
- From `RULE.md`: fluent `make()` API, no `final` or `readonly` component classes, no Tailwind classes in Twig, tests for every component.

## What should change

| Where | Change |
|---|---|
| `RULE.md` | Replace "Turbo Frames plus Stimulus" and "each schema is a `<turbo-frame>`" with LiveComponent |
| `RULE.md` | Replace `Filament\` namespace and `symfony/filament-*` packages with Beacon names |
| `RULE.md` | Drop "use `$container->get()` instead of `new`": use constructor injection; components use `make()` |
| `RULE.md` | Replace `fi-*` hook classes with own prefix, same structure. If any Filament CSS is copied, keep its license notice |
| `RULE.md` | Align versions: PHP 8.4+, Symfony 7.4 and 8 |
| `composer.json` | Branch alias `1.2.x-dev` to `0.1.x-dev` |
| Packaging | Existing tags reach `v1.5.3`, so Composer ranks `v0.1.0` below them. Rename the package or remove old releases before publishing |
| Old guides in `docs/` | Remove the five guides describing deleted code (after your confirmation) |
| `README.md`, `CHANGELOG.md`, `CONTRIBUTING.md` | Rewrite for the new start; they describe old features and Bun builds |
| Filament reference | Moved outside the repository on 2026-12-03. It is not under version control: back it up |
| `beacon-gap.md` | Turn into a v0.1 backlog; it cites deleted files |

## Deferred beyond v0.1

Tenancy, MFA, query builder, import and export, relation managers, nested repeaters, rich, markdown and code editors, image editing, database notifications, plugins, multiple panels. Their optional packages stay in `suggest`.

## Main risks

1. Compiling the fluent API to Symfony Form may leak: some Filament behaviour has no form equivalent.
2. Large live forms re-render on the server; measure payload and latency during the spike.
3. `ux-upload` and `ux-pagination` are experimental.
4. Mercure runs in compatibility mode locally; token format of `symfony/mercure-bundle` is unverified.

## Proposed records once confirmed

ADR 1: LiveComponent as state engine. ADR 2: schemas compile to Symfony Form. ADR 3: compiled TypeScript shipped in the bundle. Glossary: Resource, Schema, Component, Component key, Action.
