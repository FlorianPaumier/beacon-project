# Changelog

All notable changes to Beacon Admin are documented in this file.

## [Unreleased]

- Clear password fields from live action state before returning a refreshed form or validation errors, including nested fields and repeater rows.

- The Twig icon component now accepts SizeAwareIcon providers. Image sources are validated when the component resolves the icon.

- Fix icon rendering in hosts without UX Icons. Named icons render empty and image icons still render.

- The SQLite inbox resolves notification links from one recipient-scoped page and checks permissions again on activation. Custom providers can opt in with LinkedInbox.

- Normalize regional HTML language tags and detect right-to-left languages with either locale separator. Use translated singular names for sandbox editor headings.

- The sandbox inventory plugin now supports notes scoped to each store and stock item.

- Product import previews flag repeated names in the CSV and show which rows the Skip policy will omit.

- Store overview counts active categories only, excluding archived records from the sandbox totals.

- The notification inbox hides Older when the recipient's final page contains exactly 25 messages.

- Sandbox administrators can duplicate, archive, restore and permanently delete categories. Archived categories are visible only to administrators.

- Sandbox editors can attach and detach products on individual orders without deleting shared products.

- Batched authorized relationship choices, reducing the sandbox selector from 21 statements to two per page. Added first-page and last-page query budgets.

- Extended both clean-host checks to execute generated Doctrine tables and scoped CRUD with SQLite, including explicit title selection and the custom-store fallback for composite keys.

- Documented [action host compatibility](docs/upgrades/action-host-to-evaluation.md) and verified that modal initial values require named fields.

- Included abstract public methods in the API inventory and added a CI check for stale documentation.

- Aligned slide-overs to the trailing viewport edge for both text directions. Added visual checks for open popovers, tooltips and slide-overs at four widths.
- Kept the theme picker disabled until the panel controller can restore and save preferences.
- Exposed saved views and preference reset on authenticated panels without a profile page or logout route. Added checks for tenant isolation and dashboard filter precedence.

- Added browser and accessibility checks for profile editing, password changes, registration, recovery and single-use reset codes in an isolated test environment.

- Added a non-destructive sandbox database upgrade and a separate option to seed empty tenant stores while preserving existing data.

- Linked product export notifications to private download pages with permission checks and an expired-file message.

- Added a tenant-scoped inventory dashboard to the sandbox plugin. Stock forms now preserve the SKU when editing names.

- Added a filtered product picker for selected CSV exports. The sandbox rejects empty and stale selections before creating an export.

- Reopen failed product imports from history, review row errors and retry corrected positions without repeating successful writes. Ignored columns now stay ignored through preview.
- Added a reproducible evaluation archive and in-place upgrade checks from the early action host on Symfony 7.4 and 8.1.

- Localized the reference application’s resource, dashboard, gallery and transfer labels in French. Verified queued transfer authorization and redelivery with Symfony Messenger.

- Fixed page and store discovery when makers run within the same second. Added clean Symfony 7.4 and 8.1 installation checks.
- Kept keyboard focus within modal editors and tested validation, focus restoration and French layouts at 320 pixels.

- Added [evaluation instructions](docs/releases/0.52.0.md), [compatibility checks](docs/releases/0.51.0.md), [API reference](docs/releases/0.50.0.md) and [developer guide](docs/releases/0.49.0.md).
- Added [batch authorization](docs/releases/0.48.0.md), [accessibility checks](docs/releases/0.47.0.md) and [localization](docs/releases/0.46.0.md).
- Added [tenant panels](docs/releases/0.45.0.md), [plugins](docs/releases/0.44.0.md), [exports](docs/releases/0.43.0.md) and [imports](docs/releases/0.42.0.md).
- Fixed command palette cancellation after rapid reopening. Updated sandbox dependencies and verified Composer advisories.

- Added [account settings](docs/releases/0.40.0.md) and [preferences](docs/releases/0.41.0.md).

- Added [notification center](docs/releases/0.39.0.md) and [command palette](docs/releases/0.38.0.md).
- Added [lazy widgets](docs/releases/0.37.0.md), [charts](docs/releases/0.36.0.md), [statistics](docs/releases/0.35.0.md) and [dashboard layouts](docs/releases/0.34.0.md).

- Added [record actions and navigation](docs/releases/0.33.0.md), [nested managers](docs/releases/0.32.0.md) and [relationship fields](docs/releases/0.31.0.md).

- Added [panel and resource inspection](docs/releases/0.30.0.md) and [installation and discovery](docs/releases/0.29.0.md).

- Added [entity resource generation](docs/releases/0.28.0.md).

- Added an optional [Doctrine ORM record store](docs/releases/0.27.0.md).
- Added [record detail formatting and layouts](docs/releases/0.26.0.md).
- Added [reactive form state and private upload controls](docs/releases/0.25.0.md).
- Added [extended fields and lazy editors](docs/releases/0.24.0.md).
- Added [schema layouts for resource forms](docs/releases/0.23.0.md).
- Added [page and slide-over presentation](docs/releases/0.22.0.md). Generated resources now use page layouts.
- Added [inline resource editing, column preferences, row groups and page summaries](docs/releases/0.21.0.md).

- Added [pagination and bulk results](docs/releases/0.20.0.md).
- Added [range filters, multiple selections and resource tabs](docs/releases/0.19.0.md).
- Updated [table search and sorting](docs/releases/0.18.0.md).
- Added [fluent column formatting](docs/releases/0.17.0.md).

## 0.16.0 — Resource headers (unreleased)

- Added [resource page headers](docs/releases/0.16.0.md) and record titles.

## 0.15.0 — Toolbar (unreleased)

- Added [theme, account and panel controls](docs/releases/0.15.0.md).

## 0.14.0 — Navigation (unreleased)

- Added [grouping, badges, child links and scoped preferences](docs/releases/0.14.0.md).

## 0.13.0 — Shared styles (unreleased)

- Updated [typography, control sizes and spacing](docs/releases/0.13.0.md). Expanded the browser gallery.

## 0.12.0 — Page layout (unreleased)

- Added [shared page layouts](docs/releases/0.12.0.md), panel landing pages, branding and navigation options.

## 0.11.0 — Resource composition (unreleased)

- Replaced positional resource construction with [compiled resource definitions](docs/upgrades/0.10-to-0.11.md). Resource tables retain filters and bulk actions. Hosts can override or disable CRUD actions.

## 0.10.0 — Reference application (unreleased)

- Added the [Beacon Supply sandbox](sandbox/README.md) with SQLite fixtures, role checks and responsive Chromium baselines.

## 0.9.0 — Foundation stabilization (unreleased)

- Return 403 for unauthorized direct edits and 404 for malformed resource URLs before Twig renders.

[0.9.0 baseline](docs/releases/0.9.0.md) · [Roadmap to 1.0](docs/roadmap.md)

- Added optional Symfony account screens, SQLite account and inbox adapters, a polling notification bell, and a publisher callback.
- Added retryable import batches and owner-checked NDJSON downloads, panel plugins and LiveComponent testing helpers.

## 0.8.0 — Phase 4 application shell

- Added opt-in panel routes, access checks, navigation, search, themes, hooks, events and filtered dashboard widgets.
- Added scoped list, create, detail, edit and delete flows using the existing table, action, form and infolist components. The console generator prints a resource factory.

## 0.7.0 — Phase 3 tables and infolists

- Phase 3 adds LiveComponent tables with labeled filters, bounded array and Doctrine sources, search, sorting, pagination, and current-page bulk actions with per-record authorization.
- Render standalone or embedded infolists with text, badges, icons, images, color swatches, key-value data, and one level of bounded repeatable entries.

## 0.6.0 — Phase 2 actions and forms

- Run authorized actions directly or from confirmation and Symfony form modals. Deliver flash notifications through the live toast host.
- Compile eight field types and one level of repeaters. Dependent choices validate against the selected parent, and repeated rows keep their keys when moved.
- Stage private uploads through the host's protected endpoint with authenticated ownership, CSRF and a voter before promoting them after a valid form.

## 0.5.0 — Phase 1 shared and schema

- Phase 1 closes with the Shared and Schema components and the public testing helpers covered by the PHP suite and both Deptrac checks.

## 0.4.0 — Phase 0 foundation

- Verify that AssetMapper resolves a compiled Stimulus controller and that the layer gate rejects a forbidden Domain dependency.
- Carry the four remaining LiveComponent and Symfony Form feasibility checks into Phase 2, where they can exercise the shipping entry points.

## 0.3.0 — Phase 0 and initial Phase 1 work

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

- Batched authorized relationship choices, reducing the sandbox selector from 21 statements to two per page. Added first-page and last-page query budgets.

- Extended both clean-host checks to execute generated Doctrine tables and scoped CRUD with SQLite, including explicit title selection and the custom-store fallback for composite keys.

- Documented [action host compatibility](docs/upgrades/action-host-to-evaluation.md) and verified that modal initial values require named fields.

- Added browser and accessibility checks for profile editing, password changes, registration, recovery and single-use reset codes in an isolated test environment.

- Added [account settings](docs/releases/0.40.0.md) and [preferences](docs/releases/0.41.0.md).

- Added [notification center](docs/releases/0.39.0.md) and [command palette](docs/releases/0.38.0.md).
- Added [lazy widgets](docs/releases/0.37.0.md), [charts](docs/releases/0.36.0.md), [statistics](docs/releases/0.35.0.md) and [dashboard layouts](docs/releases/0.34.0.md).

- Added [record actions and navigation](docs/releases/0.33.0.md), [nested managers](docs/releases/0.32.0.md) and [relationship fields](docs/releases/0.31.0.md).

- Added [panel and resource inspection](docs/releases/0.30.0.md) and [installation and discovery](docs/releases/0.29.0.md).

- Added [entity resource generation](docs/releases/0.28.0.md).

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
