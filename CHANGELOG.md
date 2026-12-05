# Changelog

All notable changes to Beacon Admin are documented in this file.

## [Unreleased] — 0.3.0

### Security
- Button URLs accept only relative URLs and `http`, `https`, `mailto` and `tel`; `javascript:`, `data:` and protocol-relative URLs throw `InvalidDefinitionValue`

### Changed
- Closure parameters that match several typed objects, or are `mixed`/untyped with no source, throw `UnresolvableParameter` instead of resolving to `null`; `beacon_admin.closure_services` entries must be existing classes or interfaces

### Added
- Public test helpers in `Testing\UI`: `RendersDefinitions` (`renderDefinition()`, `assertRenderFails()`) and `AssertsSchemas` (component existence, visible/hidden, heading and text shown, unique keys) for a `KernelTestCase`; `TestingUI` Deptrac layer allowed PHPUnit
- `Authorizer` port with `Ability`, `RecordAbility` and a `SecurityAuthorizer` adapter over Symfony security; it refuses without a token, a checker or a granting voter
- `HtmlSanitizer` port (`symfony/html-sanitizer`), `UrlGenerator` port (Symfony router), and the `bk_sanitize_html` and `bk_safe_url` Twig filters
- `Modal::authorize()`: the modal's button and content show only when the ability is granted, and `show()` answers 403 otherwise; the ability cannot be written from the browser
- Requires `symfony/security-core`, `symfony/html-sanitizer` and `symfony/routing`
- `ValueEvaluator`: closure values with parameters injected by type, then name; services only through `beacon_admin.closure_services`
- Schema tree without rendering: component keys and paths, state paths, `Schema`, `Section`, `Grid` and `Group` builders and definitions, `KeyCollisionGuard` and `ComponentLocator`
- Renderers for `Schema`, `Section`, `Grid` and `Group`: nested heading levels, `hidden`/`visible` evaluation and ids from absolute keys
- `Tabs` and `Tab` builders and renderer: server-rendered panels, active tab chosen by the definition, keyboard and switching through the `tabs` Stimulus controller
- `Callout`, `EmptyState`, `Text`, `Icon`, `Image` and `UnorderedList` builders, definitions and renderers; text is escaped, image URLs go through the URL allowlist (icons are not drawn yet)
- Custom schema components: `Builder\Component`, `TemplateRenderer` and the `View` builder for one-off templates
- Responsive layout: `Breakpoint`, `ResponsiveValue` and `GridPlacement`; `Grid` and `Section` columns by breakpoint, and `columnSpan()`, `columnSpanFull()`, `columnStart()`, `columnOrder()` and `grow()` on every layout
- `Fieldset`, `Flex` and `FusedGroup` builders, definitions and renderers
- Collapsible sections: toggle button with `aria-expanded` and `aria-controls`, `collapsed()`, `persistCollapsed()`, `aside()` and the `compact()`, `contained()`, `divided()` and `secondary()` variants
- `bk-section` and `bk-schema` Stimulus controllers: collapse, persistence, and reveal of invalid fields after a failed submit
- `Operation` and `Schema::operation()`; `BuildSchema` compiles a schema for one request; `SchemaHost` trait for the root LiveComponent: rebuilds named schemas, holds one writable `state` prop checked against them on every request (`AcceptState`: a forged path is refused with a 400, a disabled value is put back), `locateComponent()` for LiveActions
- `HasState` builder trait (`statePath()`, `default()`, hooks, `dehydrated()`), and `HookInvoker` so hook closures resolve their parameters through `ValueEvaluator`
- Non-inheritable keys (`Group::nonInheritableKey()`), `ComponentLocator::findWhere()` and the ancestors of each placed component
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
