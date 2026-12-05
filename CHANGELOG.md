# Changelog

All notable changes to Beacon Admin are documented in this file.

## [Unreleased] — 0.3.0

### Security
- Button URLs accept only relative URLs and `http`, `https`, `mailto` and `tel`; `javascript:`, `data:` and protocol-relative URLs throw `InvalidDefinitionValue`

### Changed
- Closure parameters that match several typed objects, or are `mixed`/untyped with no source, throw `UnresolvableParameter` instead of resolving to `null`; `beacon_admin.closure_services` entries must be existing classes or interfaces

### Added
- `ValueEvaluator`: closure values with parameters injected by type, then name; services only through `beacon_admin.closure_services`
- Schema tree without rendering: component keys and paths, state paths, `Schema`, `Section`, `Grid` and `Group` builders and definitions, `KeyCollisionGuard` and `ComponentLocator`
- Renderers for `Schema`, `Section`, `Grid` and `Group`: nested heading levels, `hidden`/`visible` evaluation and ids from absolute keys
- Responsive layout: `Breakpoint`, `ResponsiveValue` and `GridPlacement`; `Grid` and `Section` columns by breakpoint, and `columnSpan()`, `columnSpanFull()`, `columnStart()`, `columnOrder()` and `grow()` on every layout
- `Fieldset`, `Flex` and `FusedGroup` builders, definitions and renderers
- Collapsible sections: toggle button with `aria-expanded` and `aria-controls`, `collapsed()`, `persistCollapsed()`, `aside()` and the `compact()`, `contained()`, `divided()` and `secondary()` variants
- `bk-section` and `bk-schema` Stimulus controllers: collapse, persistence, and reveal of invalid fields after a failed submit
- Schema state: `StateTree`, `StatePolicy`, `StateReader` and `StateWriter` (typed readers), `StateStore`, `HydrateState`, `DehydrateState` and `CollectStateDeclarations`
- `ComponentBuilder` base with the `CanSetLabel` and `CanSetColor` traits
- `Button`, `Badge` and `Modal` builders with `ButtonDefinition`, `BadgeDefinition` and `ModalDefinition`, and the `CanSetSize` trait
- `bk_render()` Twig function: renders a definition through the UI kit, evaluating closures with a caller-supplied context; other contexts add renderers by implementing `DefinitionRenderer`
- `ComponentKey`, `Label` and the `bk_label` Twig filter
- Requires `psr/container` and `symfony/translation`
- Deptrac checks for layers and contexts (`make deptrac`, part of `make check` and CI)
- Stimulus controllers written in TypeScript and shipped compiled in `assets/dist/` (`make assets`)

## [Unreleased] — 0.2.0

### Added
- Default images (logos, favicon, avatar, empty states, error pages, login backgrounds), replaceable through `assets/beacon/images/` or the `beacon_admin.images` setting
- Twig components for layout, actions, forms, data and feedback
- Live components: Modal (and slide-over), Tabs and Toasts, with `modal` and `tabs` Stimulus controllers
- `beacon_admin.toasts.max` setting, 3 by default
- Requires `symfony/stimulus-bundle`, `symfony/ux-twig-component` and `symfony/ux-live-component` 3

## 0.1.0

### Added
- Theming: base stylesheet, light, dark and Monokai themes, optional Tailwind bridge, `beacon_admin.theme` setting and `@BeaconAdmin/theme/stylesheets.html.twig`
- Security policy, feature request template and a contributor guide on growing the project
- Bundle skeleton for PHP 8.4+ and Symfony 7.4 or 8
- Docker and Make development setup, ParaTest, Mago, CI matrix for PHP 8.4, 8.5 and 8.6
- Design documentation: bounded contexts, Clean Architecture layers, Filament traceability and roadmap
