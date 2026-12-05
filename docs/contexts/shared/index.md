# Shared

![Illustration for the shared context](../../images/contexts/shared.webp)

The base context. It will own what every other context needs: component keys, labels, colors, icons, value evaluation, authorization, security rules, design-system Twig components, browser behaviour and assets.

## Allowed dependencies

None. Shared will use only itself. It must never name a class from another context. See [contexts](../../architecture/contexts.md).

## Ports

All ports are proposals listed in [ports](../../architecture/ports.md).

| Port | Purpose | Planned adapters | Phase |
|---|---|---|---|
| `ValueEvaluator` | Resolve literal or closure values | Argument-resolver chain | 1 |
| `ServiceArgumentResolver` | Inject services into closures by type | Service locator | 1 |
| `Authorizer` | `can(Ability $ability, mixed $subject)` | Symfony authorization checker | 1 |
| `HtmlSanitizer` | Sanitise user HTML | `symfony/html-sanitizer` | 1 |
| `ValueFormatter` | Format dates, numbers, money, relative times | `ext-intl` | 3 |
| `UrlGenerator` | Build URLs from definitions | Symfony router | 1 |
| `JobDispatcher` | Run work later | Messenger; synchronous | 2 to 5, with its first user |
| `RealtimePublisher` | Push updates | Mercure; null adapter with polling | 5 |

`UrlGenerator`, `JobDispatcher` and `RealtimePublisher` have no concept page here. The Filament pages assigned to Shared do not describe them beyond configuration keys; the contexts that consume them will specify behaviour.

## Pages

| Page | Concept | Phase | Status |
|---|---|---|---|
| [Component builders](component-builders.md) | Fluent base, component keys, reusable setters | 1 | built (0.3) |
| [Value evaluation](value-evaluation.md) | Closure values and parameter injection | 1 | built (0.3) |
| [Labels, translations and enums](labels-and-translations.md) | `Label`, catalogues, self-describing enums | 1 | built (0.3) |
| [Colors](colors.md) | Named colors, palettes, contrast | 1 | built (0.3) |
| [Icons](icons.md) | `Icon`, aliases, sizes | 1 | built (0.3) |
| [Security](security.md) | Authorization, sanitising, client entry points | 1 | built (0.3) |
| [Design system](design-system.md) | Twig components | 1 | built (0.3) |
| [Browser behaviour and accessibility](browser-behaviour.md) | Stimulus controllers, events, accessibility | 1 | built (0.3) |
| [Assets and styling](assets-and-styling.md) | AssetMapper, TypeScript, CSS, fonts, dark mode | 0 | spike |
| [Installation and tooling](installation-and-tooling.md) | Requirements, configuration, commands, quality tools | 1 | built (0.3) |

## Handled by other contexts

These topics appear in the Shared sources but belong elsewhere.

| Topic | Owner |
|---|---|
| `$get`, `$set`, `$state`, `$operation`, grid columns and spans | Schema |
| Stopping an action or save from a hook (`Halt`, `Cancel`) | Action |
| Cell state, relation aggregates, relation sorting and search | Table, Infolist |
| Render hooks, modular panels, theme selection, font choice | Panel |
| Upload paths, file disks, temporary file URLs | Form |
| Code generators | Resource, and each context for its own makers |
| Lazy loading of widgets and relation managers | Widget, Resource |
| Multi-locale record content | deferred, no owner yet |
