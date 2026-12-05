# Changelog

All notable changes to Beacon Admin are documented in this file.

## [Unreleased] — 0.3.0

### Security
- A hidden schema component is locked by `AcceptState` (its value is restored from the baseline, so a forged value for a `dehydratedWhenHidden` field never reaches the state), and `DehydrateState` no longer keeps a disabled component that is hidden
- Button URLs accept only relative URLs and `http`, `https`, `mailto` and `tel`; `javascript:`, `data:` and protocol-relative URLs throw `InvalidDefinitionValue`
- Schema hidden and disabled are decided by `ResolveVisibility` alone, over a component and its ancestors: `AcceptState` puts back values under a disabled container (conditions read from the baseline and the submitted state), `SchemaHost::submittedState()` and `locateComponent()` honor every rule, renderers use the walker's key rule, browser rule paths are absolute and an unknown `VisibilityPass` path throws

### Changed
- Closure parameters that match several typed objects, or are `mixed`/untyped with no source, throw `UnresolvableParameter` instead of resolving to `null`; `beacon_admin.closure_services` entries must be existing classes or interfaces

### Added
- Schema: `Callout`, `EmptyState`, `Tab` and `Icon` draw their icons (names are validated); `Tabs` and `Tab` can be disabled; container breakpoints on `Section`, `Fieldset` and `FusedGroup` columns; mirrored tab arrows in right-to-left pages; `Schema::toDefinition()` refuses duplicate keys
- `Button` builder: `tooltip()` and `badge()`, `badgeColor()`, `badgeTooltip()` (through `CanSetTooltip` and `CanSetBadge`); the tooltip is linked with `aria-describedby`, and a disabled button with a tooltip stays focusable
- `Modal` builder: `description()`, `width()`, `alert()` (`alertdialog`), `closeButton()`, `closeByClickingAway()` and `closeByEscaping()`; the dialog is `aria-modal`
- Right-to-left layout (logical CSS properties only) and a global `prefers-reduced-motion` rule in `base.css`
- Tests for the unpublished Flex recipe; the Docker entrypoint copies `recipe/`
- Schema layout: `Html` (always sanitized through the `HtmlSanitizer` port), `EmbeddedSchema`, container breakpoints for `Grid` columns (`['default' => 1, '@md' => 2]`), columns inherited by `Group`, `Tab` and `EmbeddedSchema`, and `alignment()` / `width()` options on placed components
- Schema `Section`: `icon()` and the `beforeLabel()`, `afterLabel()`, `aboveContent()` and `belowContent()` slots
- Schema `Tabs`: `persistTab()` and `persistTabInQueryString()` (the parameter name is validated; only tabs the server rendered can be selected)
- Schema callouts: `role()` (`CalloutRole`: `status` or `alert`) and a translated screen-reader status prefix; `Text::copyable()` and `Text::tooltip()` (through `CanBeCopied` and `CanSetTooltip`); `copy` Stimulus controller
- Schema custom components: free child slot names (checked like component keys) with `ChildSlots::with()`, and the `beacon_slot()` Twig function
- Icons: `Icon`, `IconSize`, `IconPosition`, `IconRegistry` and `SharedIconAlias`, `beacon_admin.icons` overrides, the `Icon`, `IconButton` and `ButtonGroup` components, `CanSetIcon`, and bundled Heroicons (MIT) registered with `symfony/ux-icons` when present
- Colors: `Color`, `Palette`, `PaletteSeed`, `PaletteGenerator`, `Contrast`, `CssColor` and `ColorRegistry`; `beacon_admin.colors` generates palettes from one value or eleven shades; the `ColorExtension` Twig functions
- Self-describing enums: `HasLabel`, `HasColor`, `HasIcon`, `HasDescription`, `EnumPresentation` and `Humanizer`
- English and French translation catalogues (`beacon_admin` domain, ICU plurals) and the `bk_label` filter
- `disabled-guard` Stimulus controller, which blocks activation of `aria-disabled` elements
- Presentation enums `Alignment`, `VerticalAlignment`, `FontFamily`, `FontWeight`, `Width` and `SlideOverPosition`
- Builder traits `CanSetTooltip`, `CanSetBadge`, `CanSetPlaceholder`, `CanSetAlignment`, `CanSetTypography`, `CanSetWidth`, `CanBeCopied` and `CanSetExtraAttributes`; `extraAttributes()` names pass an allowlist (no `on*`, `style` or URL attributes) and values are escaped by `ExtraAttributes`
- `TabsItem` Twig component: a link or button styled as a tab, with an `active` state and a `badge`; its `href` goes through the URL allowlist
- `config/services/<context>.php`: service definitions moved out of `BeaconAdminBundle::loadExtension()`, one file per context
- Flex recipe files in `recipe/` (unpublished): registers the bundle and copies a default `beacon_admin.yaml`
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
- Visibility and disabling: `Operation`, `Disablement`, `Disableable`, `ClientCondition`, `ResolveVisibility` and `VisibilityPass`; `hiddenOn()`, `visibleOn()`, `whenTruthy()`, `whenFalsy()`, `visibleInBrowserWhen()`, `hiddenWhenAllChildComponentsHidden()`, `disabled()` and `disabledOn()` on the builders; disabled children render in a disabled `fieldset`
- `bk-condition` Stimulus controller: shows or hides an element from a declarative JSON rule, display only (the server still validates it)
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
