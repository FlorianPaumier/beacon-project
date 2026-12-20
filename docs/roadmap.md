# Beacon Admin — Complete roadmap to 1.0

## 1. Vision and release strategy

Transform Beacon into a production-ready Symfony admin framework combining the developer experience of Filament, the Symfony integration of EasyAdmin and Beacon's existing server-driven architecture.

The development strategy is **one independently usable feature milestone per minor release**, with incremental patch releases for corrections.

**Version 1.0.0 requires your explicit validation.** Completing the roadmap, passing CI or reaching a release candidate will never automatically authorize the stable release.

### Semantic versioning policy

| Version | Purpose |
|---|---|
| `0.9.0` | Establish the current implementation baseline |
| `0.X.0` | New functionality or documented breaking changes |
| `0.X.Y` | Compatible bug fixes, accessibility corrections and polish |
| `0.X.0-alpha.1` | Optional experimental preview |
| `0.X.0-beta.1` | Optional feature-complete preview |
| `0.X.0-rc.1` | Release candidate undergoing validation |
| `1.0.0` | Stable public API, exclusively after owner approval |
| `1.X.0` | Backwards-compatible features after stabilization |
| `2.0.0` | First breaking release after stabilization |

### Development rules

- Breaking changes are permitted before 1.0.
- Every breaking change requires an upgrade guide with before-and-after examples.
- Avoid maintaining unnecessary compatibility layers during early development.
- Every milestone must produce a usable, documented release.
- Patch versions are allocated when fixes are needed.
- Preserve PHP 8.4+, Symfony 7.4 and Symfony 8 compatibility.
- Maintain the current dependency boundaries and server-driven architecture.
- Keep optional dependencies optional.
- Use Beacon's own reference application for visual validation.
- No development dependency on the Pokémon project.

---

# 2. Release roadmap overview

| Phase | Versions | Objective | Priority |
|---|---|---|---|
| 0 | 0.9.0 | Stabilize the existing foundation | P0 |
| 1 | 0.10.0–0.12.0 | Reference application and architecture | P0 |
| 2 | 0.13.0–0.16.0 | Visual identity and application shell | P0 |
| 3 | 0.17.0–0.21.0 | Professional table system | P0 |
| 4 | 0.22.0–0.26.0 | Complete CRUD and form experience | P0 |
| 5 | 0.27.0–0.30.0 | Doctrine and developer onboarding | P0 |
| 6 | 0.31.0–0.33.0 | Relationships and advanced resources | P1 |
| 7 | 0.34.0–0.37.0 | Dashboard and widgets | P1 |
| 8 | 0.38.0–0.41.0 | Search, notifications and account experience | P1 |
| 9 | 0.42.0–0.45.0 | Transfers, extensibility and personalization | P1 |
| 10 | 0.46.0–0.49.0 | Quality, accessibility and documentation | P0 |
| 11 | 0.50.0–0.52.0 | Stabilization and release preparation | P0 |
| 12 | 1.0.0 | Owner-approved stable release | Manual |

---

# Phase 0 — Establish the baseline

## 0.9.0 — Foundation stabilization

**Goal:** Establish a reliable and reproducible starting point.

The existing changelog identifies 0.9.0 as unreleased. No local or remote release tags were found during the review.

### Implementation

- Reconcile the current working tree with the documented roadmap.
- Audit completed features against their acceptance criteria.
- Resolve incomplete integrations and existing regressions.
- Verify the optional authentication, notification and transfer extensions.
- Verify scoped CRUD and authorization.
- Validate Composer installation and Symfony Flex integration.
- Synchronize the README, changelog and integration documentation.
- Record the initial public API inventory.
- Establish the release and upgrade documentation structure.
- Update the repository roadmap to reflect this plan.

### Acceptance criteria

- `make check` passes.
- Supported PHP and Symfony combinations pass CI.
- Committed frontend assets match their sources.
- Existing components and resource workflows remain functional.
- All known limitations are documented.
- The release is reproducible from a clean checkout.

---

# Phase 1 — Reference application and architecture

## 0.10.0 — Official Beacon sandbox

**Goal:** Give Beacon a permanent, independent demonstration and testing environment.

### Implementation

Create a minimal Symfony application under `sandbox/` consuming the local bundle through a Composer path repository.

Include realistic fixtures for:

- Products
- Categories
- Customers
- Orders
- Users
- Notifications

Provide administrator, editor and read-only accounts for testing.

Include:

- Dashboard
- Resource listings
- Record details
- Creation and editing
- Forms
- Infolists
- Tables
- Actions
- Authorization examples
- Empty and error states
- Component gallery

Use SQLite for the default local sandbox. Provide deterministic fixtures and a reset command.

Add Playwright browser testing and screenshot capture at 375px, 768px, 1280px and 1440px.

### Acceptance criteria

- A documented command starts the sandbox from a clean checkout.
- No application-specific admin CSS or component overrides.
- Sandbox dependencies do not become runtime dependencies of the bundle.
- Screenshots establish the initial visual baseline.
- Browser tests cover login, navigation and basic CRUD.

---

## 0.11.0 — Resource API redesign

**Goal:** Make resources the central developer-facing abstraction.

### Implementation

Replace the rigid resource constructor workflow with a declarative resource builder and compiled definition.

Introduce:

- Resource builder
- Resource definition
- Resource metadata
- Resource registration
- Configurable record title
- Singular and plural labels
- Resource-level authorization
- Configurable tables
- Configurable forms
- Configurable infolists
- Configurable actions
- Resource-level navigation configuration

The target developer API should support the following composition.

```php
Resource::make('products')
    ->label('Product')
    ->pluralLabel('Products')
    ->recordTitle('name')
    ->navigationGroup('Catalog')
    ->navigationIcon('package')
    ->store($store)
    ->table($table)
    ->form($form)
    ->infolist($infolist)
    ->actions($actions);
```

Preserve `RecordStore` as the storage abstraction. Compile PHP builders into immutable definitions and rebuild them during LiveComponent requests.

Move hardcoded CRUD actions out of the default resource host into configurable standard action definitions.

### Acceptance criteria

- Developers can replace or disable every standard CRUD action.
- Resource tables expose filters and bulk actions.
- Custom resources require no Twig overrides.
- Existing storage implementations can be migrated without rewriting their business logic.
- The previous resource API has a complete migration guide.

---

## 0.12.0 — Page and panel architecture

**Goal:** Establish a shared composition model for every administrative page.

### Implementation

Introduce standardized page definitions supporting:

- Heading
- Subheading
- Breadcrumbs
- Header actions
- Header widgets
- Content
- Footer widgets
- Footer actions
- Contextual tabs
- Configurable content width
- Page-specific authorization

Expand panel configuration with:

- Default landing page
- Branding
- Logo and favicon
- Navigation configuration
- Theme configuration
- User menu
- Global search configuration
- Plugin registration
- Layout hooks

Keep one root LiveComponent per interactive page. Continue using Symfony routes and Turbo navigation.

### Acceptance criteria

- Resource pages, dashboard pages and custom pages share one layout system.
- Every page supports the same header and action conventions.
- Custom pages can be built entirely through documented PHP and Twig interfaces.
- Existing panel routes have documented migration behavior.

---

# Phase 2 — Design system and application shell

## 0.13.0 — Beacon design system

**Goal:** Establish a professional and consistent visual language.

### Implementation

Refactor the existing CSS into shared design tokens and component styles.

| Token category | Default direction |
|---|---|
| Typography | 12, 14, 16, 20, 24 and 30px |
| Spacing | 4px-based scale |
| Border radius | 6, 8 and 12px |
| Sidebar width | 256px |
| Topbar height | 64px |
| Page padding | 16–32px |
| Control heights | 32, 40 and 44px |
| Elevation | Three restrained shadow levels |
| Icons | Consistent outline family |

Standardize:

- Buttons
- Inputs
- Selects
- Cards
- Sections
- Badges
- Alerts
- Tooltips
- Dropdowns
- Modals
- Slide-overs
- Tabs
- Skeletons
- Empty states
- Pagination

Retain light, dark and Monokai themes. Support semantic colors and configurable primary palettes.

Continue using `bk-` classes and `--bk-*` variables. Ship compiled styles without requiring Node in host applications.

### Acceptance criteria

- Every shared component uses standardized tokens.
- All themes render consistently.
- Focus, hover, disabled, loading and error states are documented.
- Component gallery screenshots cover all component variants.

---

## 0.14.0 — Professional sidebar and navigation

### Implementation

- Navigation groups
- Group ordering
- Navigation icons
- Dynamic badges
- Parent and child navigation
- Collapsible groups
- Collapsible desktop sidebar
- Mobile navigation drawer
- Active page and parent highlighting
- External links
- Navigation sections
- Permission-aware visibility
- Persisted sidebar preferences

Generate navigation automatically from registered resources and pages, with explicit panel-level overrides.

### Acceptance criteria

- A registered resource automatically appears in navigation.
- Unauthorized navigation items never render.
- Navigation works with keyboard and touch controls.
- Sidebar preferences are isolated by panel and user.
- Long labels and nested navigation remain usable on mobile.

---

## 0.15.0 — Topbar and account navigation

### Implementation

- Brand integration
- Global search entry point
- Notification bell
- User avatar
- Account dropdown
- Profile and logout actions
- Theme switcher
- Optional panel switcher
- Mobile navigation trigger
- Configurable topbar actions

Support light, dark and system theme preferences.

### Acceptance criteria

- All existing account and notification capabilities integrate into the shell.
- Theme preferences survive navigation.
- Dropdowns support keyboard navigation and focus restoration.
- Optional features leave no empty controls when disabled.

---

## 0.16.0 — Page headers and visual composition

### Implementation

Introduce reusable page layouts for:

- Dashboard
- Resource index
- Resource detail
- Resource creation
- Resource editing
- Custom pages

Standardize the placement of breadcrumbs, titles, descriptions, actions and tabs.

The default resource index should follow this structure:

```text
Catalog / Products

Products                                   + New product
Manage the products available in your catalog.

All 128       Active 94       Draft 28       Archived 6

┌───────────────────────────────────────────────────────┐
│ Search products…                  Filters    Columns  │
├───────────────────────────────────────────────────────┤
│                     Records                           │
├───────────────────────────────────────────────────────┤
│ Pagination                                            │
└───────────────────────────────────────────────────────┘
```

### Acceptance criteria

- Create appears alongside the page heading.
- Record details display the record title.
- Global search and resource search are visually distinct.
- Every standard page has a consistent content hierarchy.
- Desktop and mobile layouts receive visual regression coverage.

**Checkpoint A:** Beacon should now look like a cohesive admin framework.

---

# Phase 3 — Professional table system

## 0.17.0 — Rich table columns

### Implementation

Introduce fluent column builders.

| Column | Capabilities |
|---|---|
| Text | Description, truncation, copying, formatting |
| Image | Thumbnail, avatar, fallback |
| Icon | Boolean and conditional icons |
| Badge | Semantic colors and status labels |
| Number | Precision and localization |
| Money | Currency formatting |
| Date | Date, time and relative formatting |
| Progress | Accessible progress presentation |
| View | Custom Twig rendering |

Support closures for formatting, visibility, descriptions, tooltips and semantic colors.

Keep data-source values separate from presentation definitions.

### Acceptance criteria

- Search and sorting continue using trusted underlying values.
- Every column supports empty values.
- Untrusted values are escaped.
- Existing scalar columns have a migration path.

---

## 0.18.0 — Table layout and interactions

### Implementation

- Unified table card
- Integrated toolbar
- Debounced resource search
- Sort indicators
- Configurable default sorting
- Row click actions
- Record action dropdown
- Responsive mobile records
- Column alignment and width
- Density preferences
- Loading skeletons
- Empty and no-results states
- Optional sticky headers

### Acceptance criteria

- Searching and sorting update through LiveComponent.
- Rapid search changes cannot display stale results.
- Row controls remain keyboard accessible.
- Mobile records expose their labels and actions.
- An empty resource provides a contextual create action when authorized.

---

## 0.19.0 — Advanced filters and resource tabs

### Implementation

Introduce:

- Select filters
- Multiple-selection filters
- Boolean filters
- Date range filters
- Numeric range filters
- Custom form filters
- Filter dropdown or slide-over
- Applied filter chips
- Clear-all action
- Default filters
- Resource tabs with optional counts
- URL-backed filter state

Support deferred and immediate filter application.

### Acceptance criteria

- Filter combinations are validated server-side.
- URL state can restore authorized filter selections.
- Invalid filter values fall back safely.
- Filters reset pagination to the first page.
- Tab counts respect the same data scope.

---

## 0.20.0 — Pagination, selection and bulk actions

### Implementation

- Previous and next pagination
- Numbered pagination when total counts exist
- Configurable page sizes
- Optional total counts
- Record range display
- Current-page selection
- Select-all-current-page
- Conditional bulk action toolbar
- Bulk confirmation dialogs
- Bulk success and failure summaries

Retain bounded queries. Cross-page bulk operations must use an explicit scoped query and processing strategy.

### Acceptance criteria

- Data sources without total counts remain supported.
- Every selected record is reauthorized.
- Changing filters clears incompatible selections.
- Partial failures are clearly reported.
- Empty pages recover after deletion.

---

## 0.21.0 — Table customization and inline editing

### Implementation

- Column visibility manager
- Column ordering
- Persisted table preferences
- Toggle columns
- Editable text columns
- Editable select columns
- Validation feedback
- Configurable row classes
- Table summaries
- Grouped rows

Inline editing must reuse the resource authorization, validation and save infrastructure.

### Acceptance criteria

- Inline updates cannot bypass normal write authorization.
- Failed edits display a recoverable error.
- Preferences remain isolated by panel, resource and user.
- Removing a configured column does not break saved preferences.

**Checkpoint B:** Beacon tables should provide a credible alternative to Filament tables.

---

# Phase 4 — CRUD, forms and record presentation

## 0.22.0 — Full-page CRUD

### Implementation

Introduce dedicated page types:

- List records
- Create record
- View record
- Edit record

Provide resource-level selection between full-page, modal and slide-over presentation.

Full-page CRUD becomes the default for generated resources.

Support:

- Save
- Save and continue
- Save and create another
- Cancel
- Delete confirmation
- Unsaved changes protection
- Contextual redirects
- Preservation of list state

### Acceptance criteria

- Every CRUD page has a stable URL.
- Browser refresh and navigation work correctly.
- Returning to the index restores search, sorting and filters.
- Unauthorized direct requests are rejected.
- Modal CRUD remains available.

---

## 0.23.0 — Form layout system

### Implementation

Integrate the existing schema capabilities directly into resource forms.

- Sections
- Fieldsets
- Responsive grids
- Column spans
- Tabs
- Collapsible sections
- Sidebar form layouts
- Wizards
- Sticky form actions
- Help text
- Required indicators
- Inline validation
- Validation summaries

Use existing shared schema primitives wherever possible.

### Acceptance criteria

- A complex resource form requires no custom Twig.
- Validation errors activate the relevant tab or wizard step.
- Layouts support narrow screens.
- Forms and infolists share visual conventions.

---

## 0.24.0 — Extended form fields

### Implementation

Add or complete:

- Password input
- Decimal input
- Toggle
- Checkbox list
- Multi-select
- Searchable select
- Date-time picker
- Time picker
- Color picker
- Tags input
- Key-value editor
- Hidden field
- Read-only field
- Rich text editor
- Markdown editor

Keep optional editors behind adapters and lazy-loaded frontend assets.

### Acceptance criteria

- Fields support defaults, validation, labels, hints and disabled states.
- Submitted values follow Symfony Form data mapping.
- Rich text is sanitized according to configured policy.
- Every field includes component and browser tests.

---

## 0.25.0 — Reactive forms and uploads

### Implementation

- Dependent fields
- Conditional visibility
- Conditional validation
- Reactive field updates
- Configurable debounce
- Dynamic options
- Repeaters
- Reordering
- Nested field groups
- File uploads
- Image previews
- Multiple uploads
- Upload progress
- Upload removal and retry

Build on the existing private upload and repeater infrastructure.

### Acceptance criteria

- Reactive updates preserve unrelated form values.
- Validation failures preserve uploaded files safely.
- Upload endpoints retain firewall, CSRF and voter checks.
- Removed temporary uploads are eventually cleaned up.
- Repeaters maintain stable item identity.

---

## 0.26.0 — Infolists and record details

### Implementation

- Record title and description
- Header badges
- Structured information cards
- Responsive detail grids
- Image and gallery entries
- Formatted dates and amounts
- Copyable values
- Links
- Repeatable entries
- Detail tabs
- Related content sections
- Contextual record actions
- Custom Twig entries

Reuse existing infolist entries and expose them through the resource builder.

### Acceptance criteria

- Automatic detail pages provide a polished layout.
- Resource developers can replace individual detail entries.
- Sensitive fields remain hidden unless explicitly authorized.
- View, edit and delete actions share consistent placement.

**Checkpoint C:** Standard CRUD should now feel complete from beginning to end.

---

# Phase 5 — Doctrine and developer onboarding

## 0.27.0 — Doctrine ORM adapter

### Implementation

Introduce optional Doctrine ORM support through the existing storage abstraction.

- Doctrine-backed record store
- Entity metadata discovery
- Primary key resolution
- QueryBuilder integration
- Entity hydration
- Persistence
- Deletion
- Transaction management
- Explicit query scopes
- Symfony voter integration
- Enum conversion

Retain the existing DBAL table data source and support custom non-ORM stores.

### Acceptance criteria

- A standard entity can be managed without implementing a custom store.
- Custom repositories and scoped queries remain supported.
- Applications without Doctrine ORM continue to work.
- Lists, details, global search and writes use consistent authorization scopes.

---

## 0.28.0 — Automatic resource generation

### Implementation

Improve `make:beacon:resource` to support Doctrine metadata.

```bash
php bin/console make:beacon:resource Product
```

Generate:

- Resource definition
- Navigation configuration
- Table columns
- Form fields
- Detail entries
- Common filters
- Standard actions
- Entity storage configuration

Map common Doctrine and Symfony Validator metadata automatically.

Require explicit configuration for sensitive fields, ambiguous record titles and unsupported identifiers.

### Acceptance criteria

- A generated resource is functional immediately after registration and authorization.
- Passwords, secrets and sensitive fields are excluded by default.
- Regeneration never silently overwrites developer changes.
- Non-Doctrine resource generation remains available.

---

## 0.29.0 — Installation and panel discovery

### Implementation

Introduce:

```bash
php bin/console beacon:install
php bin/console make:beacon:panel Admin
php bin/console make:beacon:resource Product
php bin/console beacon:doctor
```

Support:

- Symfony Flex setup
- Automatic resource discovery
- Automatic page discovery
- Panel registration
- Route registration
- AssetMapper configuration
- Security configuration guidance
- Optional extension detection
- Configuration diagnostics

Installation must preserve existing application configuration and report conflicts.

### Acceptance criteria

- A clean Symfony project can install Beacon without manual service wiring for conventional resources.
- Commands are safe to rerun.
- Missing dependencies produce actionable diagnostics.
- Generated panels remain protected until authorization is configured.

---

## 0.30.0 — Developer experience consolidation

### Implementation

- Standardize fluent builder naming.
- Consolidate repetitive configuration.
- Improve exception messages.
- Add IDE-friendly return types.
- Document closure resolution and dependency injection.
- Introduce resource and panel inspection commands.
- Improve MakerBundle prompts.
- Provide recipes for common administrative workflows.
- Add installation smoke tests against supported Symfony versions.

### Acceptance criteria

A developer starting with an authenticated Symfony application and a supported Doctrine entity can reach functional CRUD in under five minutes, excluding dependency download time.

**Checkpoint D:** Beacon should approach EasyAdmin's onboarding simplicity.

---

# Phase 6 — Relationships and advanced resources

## 0.31.0 — Relationship fields

### Implementation

- Many-to-one selectors
- One-to-one relationship fields
- Many-to-many multi-select
- Remote option search
- Paginated choice loading
- Explicit relationship labels
- Inline related-record creation
- Dependent relationships
- Authorized option queries

### Acceptance criteria

- Large relationships use bounded queries.
- Submitted identifiers are revalidated.
- Doctrine adders and removers are respected.
- Unauthorized related records cannot be assigned.

---

## 0.32.0 — Relationship managers

### Implementation

Introduce configurable relationship managers embedded in record pages.

Support:

- Has-many tables
- Many-to-many tables
- Attach and detach
- Create related record
- Edit related record
- Delete related record
- Relationship tabs
- Relationship counts
- Independent sorting, filters and pagination

### Acceptance criteria

- Relationship managers reuse the standard table system.
- Parent and related-record permissions are checked independently.
- Child actions preserve parent context.
- Large related collections remain paginated.

---

## 0.33.0 — Advanced resource capabilities

### Implementation

- Nested resources
- Resource-specific custom pages
- Resource navigation groups
- Record subnavigation
- Duplicate record actions
- Optional soft-delete integration
- Restore and permanent deletion actions
- Resource lifecycle events
- Custom record route keys

### Acceptance criteria

- Resource extensions use public APIs.
- Soft-deletion behavior is explicitly configured.
- Nested routes retain all parent authorization checks.
- Custom pages inherit the standard shell.

---

# Phase 7 — Dashboard and widgets

## 0.34.0 — Dashboard layout engine

### Implementation

- Dashboard definition builder
- Responsive dashboard grids
- Widget column spans
- Configurable ordering
- Dashboard sections
- Multiple dashboards
- Dashboard-specific authorization
- Widget header actions
- Dashboard filters
- Bookmarkable filter state

Replace the current equal-width-only presentation with configurable layouts.

### Acceptance criteria

- Statistics, tables and charts can occupy different widths.
- Widgets collapse appropriately on mobile.
- Dashboard filters apply consistently.
- Unauthorized widgets never execute their data loaders.

---

## 0.35.0 — Statistics and activity widgets

### Implementation

Introduce:

- Statistics overview widget
- Individual statistic definitions
- Trend indicators
- Comparison periods
- Percentage changes
- Units and currency formatting
- Optional sparklines
- Activity feed widget
- Quick action widget

### Acceptance criteria

- Missing comparison data never produces fabricated trends.
- Formatting uses the configured locale.
- Empty, unavailable and zero-value states are visually distinct.
- Widgets support authorized links.

---

## 0.36.0 — Chart widgets

### Implementation

Provide an optional chart renderer behind a Beacon-owned interface.

Support:

- Line charts
- Bar charts
- Stacked charts
- Area charts
- Doughnut charts
- Multiple datasets
- Legends
- Tooltips
- Theme-aware colors
- Accessible tabular alternatives

Retain lightweight meter components for appropriate progress displays.

### Acceptance criteria

- Charts work across all supported themes.
- Chart assets load only when needed.
- Users can access underlying values without relying on color or hover.
- Chart data respects dashboard filters.

---

## 0.37.0 — Table widgets and dashboard performance

### Implementation

- Paginated table widgets
- Sortable widget columns
- Widget filtering
- Independent loading
- Lazy loading
- Refresh intervals
- Retry controls
- Configurable caching
- Widget-level failure isolation

### Acceptance criteria

- A failing widget does not prevent the dashboard from rendering.
- Cache keys include relevant authorization and filter context.
- Refreshes recheck permissions.
- Stale responses cannot overwrite newer results.

**Checkpoint E:** The dashboard should provide a professional, configurable administrative overview.

---

# Phase 8 — Search, notifications and accounts

## 0.38.0 — Global search and command palette

### Implementation

- `Cmd+K` and `Ctrl+K`
- Grouped resource results
- Record titles and descriptions
- Resource icons
- Keyboard navigation
- Quick actions
- Recent searches
- Configurable search providers
- Search result limits

### Acceptance criteria

- Search results respect record authorization.
- Keyboard navigation and focus restoration work correctly.
- Global search remains visually distinct from resource search.
- Queries are bounded and configurable.

---

## 0.39.0 — Notification center

### Implementation

Expand the current notification infrastructure with:

- Notification dropdown
- Unread badge
- Notification inbox
- Mark as read
- Mark all as read
- Notification actions
- Notification categories
- Toast variants
- Optional real-time updates
- Polling fallback

### Acceptance criteria

- Notifications are isolated by recipient.
- Actions remain authorized when executed.
- The panel works without a real-time server.
- Read and unread states remain synchronized.

---

## 0.40.0 — Authentication and profile experience

### Implementation

Polish the existing optional authentication and account screens.

- Login
- Password recovery
- Password reset
- Email verification integration
- Profile editing
- Avatar
- Password change
- Account preferences
- Optional multi-factor integration
- Session management integration

Continue supporting host-controlled Symfony authentication.

### Acceptance criteria

- Host applications can use their existing security system.
- All account screens share Beacon's visual system.
- Optional integrations remain disabled when unavailable.
- Account forms receive functional and accessibility coverage.

---

## 0.41.0 — User preferences and saved views

### Implementation

- Saved resource searches
- Saved filters
- Column preferences
- Density preferences
- Theme preferences
- Dashboard preferences
- Reset-to-default actions
- Persistent sidebar configuration

Define a preference storage interface with an optional persistence adapter.

### Acceptance criteria

- Preferences are scoped by user, panel and resource.
- Explicit URL parameters take precedence over saved defaults.
- Obsolete preferences recover safely.
- Applications can disable persistent preferences.

---

# Phase 9 — Transfers, extensibility and personalization

## 0.42.0 — Import experience

### Implementation

Expand the existing import infrastructure.

- CSV import
- Field mapping interface
- Import preview
- Validation preview
- Duplicate handling policies
- Background execution through optional Messenger integration
- Progress indicators
- Error reports
- Retry failed rows
- Import history

### Acceptance criteria

- Unauthorized fields cannot be imported.
- Retry behavior avoids duplicate successful writes.
- Import processing is bounded.
- Failed rows provide actionable explanations.

---

## 0.43.0 — Export experience

### Implementation

- CSV export
- Existing NDJSON support
- Optional spreadsheet adapter
- Column selection
- Selected-record exports
- Filtered exports
- Background processing
- Export completion notifications
- Expiring downloads

### Acceptance criteria

- Exports preserve the active data scope.
- Download permissions are checked at retrieval time.
- Large exports use bounded memory.
- Spreadsheet-compatible outputs protect against formula injection.

---

## 0.44.0 — Plugin and extension API

### Implementation

Expand the existing plugin contracts to register:

- Pages
- Resources
- Widgets
- Navigation
- Actions
- Fields
- Columns
- Themes
- Render hooks
- Translation resources

Document plugin configuration, dependency registration, lifecycle and compatibility.

Provide a minimal example plugin.

### Acceptance criteria

- A plugin can extend Beacon without modifying core classes.
- Duplicate identifiers produce useful errors.
- Optional plugins introduce no dependencies when disabled.
- Plugin behavior has integration tests.

---

## 0.45.0 — Multi-panel and tenant support

### Implementation

- Panel switcher
- Tenant resolution interface
- Tenant-aware URLs
- Tenant switcher
- Tenant-scoped resources
- Tenant-specific branding
- Tenant-aware preferences
- Tenant-aware search and widgets

Keep tenant ownership and business rules under host application control.

### Acceptance criteria

- Cross-tenant reads and writes are rejected.
- Switching tenant invalidates incompatible selections and cached state.
- Global search and relationship managers respect tenant scope.
- Single-tenant installations require no additional configuration.

---

# Phase 10 — Quality and documentation

## 0.46.0 — Internationalization

### Implementation

- Remove hardcoded interface strings.
- Standardize translation domains.
- Support resource singular and plural labels.
- Localize dates, numbers and currencies.
- Provide complete English and French translations.
- Support right-to-left layout.
- Document third-party translations.

### Acceptance criteria

- The sandbox can switch between English and French.
- No default administrative workflow contains untranslated interface text.
- Missing translations fall back consistently.
- Long translated strings do not break layouts.

---

## 0.47.0 — Accessibility and responsive design

### Implementation

Audit all components against WCAG 2.2 AA expectations.

Cover:

- Keyboard navigation
- Focus indicators
- Focus trapping
- Screen reader labels
- Error announcements
- Color contrast
- Reduced motion
- Touch targets
- Responsive navigation
- Responsive tables
- Responsive forms
- Browser zoom
- High-contrast modes

Add automated accessibility testing to browser CI.

### Acceptance criteria

- No unresolved critical or serious automated accessibility violations in standard workflows.
- Core workflows are usable with keyboard only.
- Manual screen reader smoke tests are documented.
- All reference viewport sizes pass visual review.

---

## 0.48.0 — Performance and security hardening

### Implementation

Audit:

- Query counts
- N+1 queries
- Resource hydration
- LiveComponent payload sizes
- Large tables
- Large relationship selectors
- Widget loading
- Asset delivery
- Upload handling
- CSRF coverage
- Authorization consistency
- Cross-tenant isolation
- Sensitive field exposure

The current resource implementation performs additional per-record lookups during table authorization. Introduce a scoped batch-loading capability where beneficial, retaining per-record authorization decisions.

### Acceptance criteria

- Establish reproducible performance benchmarks in the sandbox.
- Standard list queries and memory usage remain bounded.
- Adding records does not introduce avoidable per-row database queries.
- Security-sensitive workflows have negative tests.
- Performance regressions are measurable in CI.

---

## 0.49.0 — Complete developer documentation

### Implementation

Produce versioned documentation covering:

1. Introduction and philosophy
2. Installation
3. First admin panel
4. First resource
5. Doctrine integration
6. Custom storage
7. Navigation
8. Tables
9. Forms
10. Actions
11. Infolists
12. Relationships
13. Dashboards
14. Notifications
15. Authentication
16. Authorization
17. Multi-tenancy
18. Imports and exports
19. Theming
20. Plugins
21. Testing
22. Deployment
23. Troubleshooting
24. Upgrade guides

Include screenshots and working examples from the official sandbox.

### Acceptance criteria

- All primary examples are executable or covered by tests.
- A new developer can complete the quick start without undocumented steps.
- Every public extension point is documented.
- Every breaking release has a migration guide.

---

# Phase 11 — Pre-1.0 stabilization

## 0.50.0 — Public API review

### Implementation

- Inventory all public classes and interfaces.
- Identify internal implementation classes.
- Standardize namespaces and terminology.
- Remove obsolete experimental APIs.
- Consolidate duplicate builders.
- Review default arguments and method names.
- Review exception contracts.
- Document extension guarantees.
- Define the post-1.0 backwards compatibility policy.

### Acceptance criteria

- Public and internal APIs are explicitly distinguished.
- No unresolved major API redesign remains.
- All supported extension points have tests.
- Upgrade documentation covers the finalized API.

---

## 0.51.0 — Feature freeze and compatibility

### Implementation

- Freeze new framework capabilities.
- Test fresh installations.
- Test supported PHP and Symfony combinations.
- Test installations with and without Doctrine ORM.
- Test optional dependencies independently.
- Verify package contents.
- Verify frontend asset distribution.
- Test upgrades from earlier development releases.
- Complete the browser regression matrix.
- Resolve release-blocking defects.

### Acceptance criteria

- All CI checks pass.
- No unresolved release-blocking regression.
- Clean installation succeeds on supported configurations.
- The sandbox demonstrates every documented primary feature.
- Remaining limitations are explicitly documented.

---

## 0.52.0 — Owner validation build

**Goal:** Deliver a complete, stable evaluation version for your review.

### Deliverables

- Installable Composer package
- Complete sandbox
- Administrator, editor and read-only demonstrations
- Visual comparison screenshots
- Installation guide
- Upgrade guide
- API reference
- Browser test report
- Accessibility report
- Performance report
- Known limitations
- Proposed 1.0 changelog
- Owner validation checklist

### Validation checklist

- [ ] Visual identity approved
- [ ] Navigation approved
- [ ] Resource API approved
- [ ] Table experience approved
- [ ] Form experience approved
- [ ] CRUD workflows approved
- [ ] Doctrine integration approved
- [ ] Installation experience approved
- [ ] Dashboard experience approved
- [ ] Responsive design approved
- [ ] Documentation approved
- [ ] Public API approved
- [ ] Release readiness approved

If further improvements are requested, continue releasing `0.52.x` corrections or `0.53.0` and subsequent minor versions when additional features are required.

**There is no automatic progression to 1.0.**

---

# Phase 12 — Stable release

## 1.0.0 — Explicit owner approval required

This phase is locked until you explicitly approve the stable release.

Once approved:

1. Freeze the approved source revision.
2. Run the complete release verification matrix.
3. Verify generated assets and package contents.
4. Finalize documentation and migration guides.
5. Update the changelog.
6. Publish the approved release tag.
7. Verify the published Composer installation.
8. Activate the stable backwards compatibility policy.

The existing GitHub workflow creates releases from pushed `v*` tags. Add a protected approval gate for stable major releases so CI success alone cannot publish 1.0.

No `v1.0.0` tag or `v1.0.0-rc.*` tag should be created without your authorization.

---

# 3. Technical decisions applying to every release

## Architecture

| Concern | Decision |
|---|---|
| Backend | PHP 8.4+ |
| Framework | Symfony 7.4 and 8 |
| Interactivity | Symfony UX LiveComponent |
| Navigation | Turbo |
| Rendering | Twig and Twig Components |
| Browser behavior | Small TypeScript Stimulus controllers |
| Styling | Shared CSS tokens and `bk-` classes |
| Dependencies | Symfony-native packages where practical |
| Persistence | Storage interfaces with optional Doctrine adapters |
| Authorization | Symfony voters and server-side checks |
| Builders | Fluent PHP builders compiling to immutable definitions |
| Packaging | One Symfony bundle with optional integrations |
| Testing | PHPUnit, functional tests and Playwright |
| Reference application | Independent Beacon sandbox |

Preserve the architecture boundaries defined in [RULE.md](../RULE.md).

## Public API conventions

- Fluent builders use `make()`.
- Setters return the builder instance.
- Builders remain extensible.
- Definitions remain immutable.
- Components have stable keys.
- Closures are evaluated server-side.
- Only serializable state survives LiveComponent requests.
- Generated code uses documented public APIs.
- Optional adapters implement interfaces owned by Beacon.
- Every administrative action reloads and reauthorizes its subject.

---

# 4. Definition of done for every version

Each minor release follows the same development cycle.

```mermaid
flowchart TD
    A[Define release scope] --> B[Write acceptance tests]
    B --> C[Implement framework capability]
    C --> D[Integrate into Beacon sandbox]
    D --> E[Run functional and browser tests]
    E --> F[Review desktop and mobile screenshots]
    F --> G[Update documentation and migration guide]
    G --> H[Run make check]
    H --> I{All release criteria met?}
    I -->|No| C
    I -->|Yes| J[Prepare versioned release]
    J --> K[Validate release artifacts]
```

### Mandatory checks

- [ ] Release scope implemented
- [ ] No unrelated changes included
- [ ] Unit tests pass
- [ ] Functional tests pass
- [ ] Browser tests pass
- [ ] PHPStan passes
- [ ] Mago passes
- [ ] Code style passes
- [ ] Deptrac passes
- [ ] Asset verification passes
- [ ] Authorization checks verified
- [ ] Sandbox updated
- [ ] Visual regression checks pass for affected screens
- [ ] Translation keys updated
- [ ] Documentation updated
- [ ] Changelog updated
- [ ] Breaking changes documented
- [ ] Clean installation verified

Use Conventional Commits throughout. Release versions come from Git tags. Keep Composer package metadata compatible with tag-based version discovery.

## Suggested documentation structure

```text
docs/
├── roadmap.md
├── releases/
│   ├── 0.9.0.md
│   ├── 0.10.0.md
│   ├── 0.11.0.md
│   └── ...
├── upgrades/
│   ├── 0.10-to-0.11.md
│   └── ...
├── architecture/
├── getting-started/
├── panels/
├── resources/
├── tables/
├── forms/
├── actions/
├── infolists/
├── widgets/
├── plugins/
└── testing/
```

Each release document should contain its objective, dependencies, implementation checklist, acceptance criteria, testing instructions and known limitations.

---

# 5. Delivery checkpoints and estimated effort

Estimates assume one experienced developer working full-time with the current architecture. These are planning ranges and should be refined after the first three milestones.

| Checkpoint | Version | Estimated incremental effort | Expected outcome |
|---|---|---:|---|
| Baseline | 0.9.0 | 1–2 weeks | Reliable foundation |
| Reference architecture | 0.12.0 | 3–5 weeks | Independent sandbox and flexible APIs |
| Visual identity | 0.16.0 | 3–5 weeks | Professional application shell |
| Tables | 0.21.0 | 4–6 weeks | Advanced data management |
| CRUD | 0.26.0 | 5–7 weeks | Complete resource workflows |
| Developer onboarding | 0.30.0 | 4–6 weeks | Rapid Symfony installation |
| Relationships | 0.33.0 | 3–5 weeks | Complex business applications |
| Dashboards | 0.37.0 | 3–5 weeks | Professional reporting |
| User experience | 0.41.0 | 3–5 weeks | Search, accounts and preferences |
| Extensions | 0.45.0 | 4–7 weeks | Advanced administrative capabilities |
| Quality | 0.49.0 | 4–6 weeks | Production readiness |
| Stabilization | 0.52.0 | 3–5 weeks | Owner validation build |
| Stable release | 1.0.0 | Owner decision | Approved stable framework |

**Estimated total: 40–64 developer-weeks**, excluding owner validation and unforeseen integration work.

The framework should become useful significantly earlier.

| Version | Practical milestone |
|---|---|
| **0.16.0** | Visually credible admin panel |
| **0.21.0** | Strong data-management experience |
| **0.26.0** | Complete everyday CRUD |
| **0.30.0** | Credible EasyAdmin alternative for conventional applications |
| **0.37.0** | Broader Filament-style administration experience |
| **0.52.0** | Candidate for your stable-release evaluation |

---

# 6. Features deferred beyond the initial roadmap

Keep these outside the planned 1.0 scope unless explicitly reprioritized.

- Public plugin marketplace
- Visual no-code resource designer
- Drag-and-drop dashboard designer
- Built-in AI assistants
- Advanced business intelligence
- Full workflow automation engine
- Native mobile application
- Complete headless administration API
- Built-in SaaS billing
- Separate commercial plugin packages

These remain possible future extensions once the core framework has proven stable.

## Final release principle

Beacon's success criterion is straightforward.

**A Symfony developer should be able to install Beacon, generate a resource and immediately receive a beautiful, secure, responsive, fully functional administration experience without writing custom CSS, Twig or JavaScript.**

Development proceeds through independently usable `0.x` releases. Breaking changes remain permitted with upgrade guides. Version **1.0.0 remains exclusively your decision**.

---

# Historical roadmap through 0.9.0

The foundation started in 0.3.0. Phases 0 through 5 correspond to 0.4.0 through 0.9.0. See the [integration guide](integration.md) for the implemented scope. The optional extensions use SQLite adapters and host callbacks for mail, queues and broadcast invalidations.

Version 0.2 ships a presentational UI kit ahead of them. See the [changelog](../CHANGELOG.md) for the original component inventory.

## Phases

| Phase | Deliverable | Contexts | Exit criteria |
|---|---|---|---|
| 0. Spike and foundation | Deptrac with Make and CI wiring, TypeScript build, five spikes | all (wiring) | The five feasibility checks pass, a planted layer violation fails Deptrac, and ADR 0001 and 0002 reflect the implementation. |
| 1. Shared and Schema | Evaluation, keys, labels, layout components, button, badge, modal | Shared, Schema, Testing basics | Every component tested; Deptrac green |
| 2. Actions and forms | Modal actions, flash notifications, about eight fields, one repeater level, upload | Action, Notification, Form | Upload behind the firewall with CSRF and a voter; dependent select works; a forbidden user is refused |
| 3. Tables and infolists | Columns, filters, search, sort, pagination, bulk actions, entries | Table, Infolist | Every query bounded; option labels explicit. |
| 4. Application shell | Panel, then Resource, then Widget | Panel, Resource, Widget | Functional create, list, edit, delete test; every action checked per record. |
| 5. Extensions | Auth, Transfer, database and broadcast notifications, test helpers, plugins | Auth, Transfer, Notification, Testing | Each passes `make check` |

The original foundation shipped the TypeScript build. The shipped Phase 2 features exercise the remaining four checks from the [feasibility report](feasibility-report.md).

| Feasibility check | Verification |
|---|---|
| Repeater and persistence | [Form tests](../tests/Form/SchemaFormTest.php) add and remove rows, check row-specific errors, and save the validated order through Doctrine DBAL. |
| Dependent select | [Form tests](../tests/Form/SchemaFormTest.php) change the parent choice and keep the child value through an unrelated validation failure. |
| Row modal | [Action host tests](../tests/Action/ActionHostTest.php) reorder rows between opening and submitting a modal and recheck authorization on submit. |
| Upload | [Upload tests](../tests/Form/PrivateUploadsTest.php) check CSRF, scope, voter authorization, form retry, and idempotent promotion. |
| Compiled TypeScript | [AssetMapper test](../tests/Architecture/CompiledAssetsTest.php) resolves the shipped modal controller. The asset gate rebuilds and compares the JavaScript. |

## Who does what

| Phase | Agents and models |
|---|---|
| 0 | `Explore` (haiku) to extract scope per context; `Plan` (opus) for decisions; `general-purpose` (sonnet) for spikes |
| 1 | `general-purpose` (sonnet); `pr-review-toolkit:type-design-analyzer` on Domain types; `feature-dev:code-reviewer` |
| 2 | Two `general-purpose` (sonnet) in separate worktrees: Action with Notification, then Form; security review on Form |
| 3 | Two `general-purpose` (sonnet) in separate worktrees: Table, Infolist; `caveman:cavecrew-reviewer` for small diffs |
| 4 | `Plan` (opus) for Resource design; `general-purpose` (sonnet), one context at a time; `feature-dev:code-reviewer` |
| 5 | One `general-purpose` (sonnet) per context, each in its own worktree; reviewers per branch |

## Parallel work

- Phases are sequential. Inside a phase, contexts run in parallel only when the [context graph](architecture/contexts.md) shows no dependency between them.
- Phase 2: Form depends on Action. Agree Action's Domain contracts and `ModalFormFactory` first, then run both.
- Each context gets its own `config/services/<context>.php`, CSS file and TypeScript folder.
- Merge one worktree at a time, rebasing before review.

## Phase 0 changes to the repository

| File | Change |
|---|---|
| `composer.json` | Add Deptrac to `require-dev` (confirm package version) and a script |
| `Makefile` | Add a `deptrac` target running both configurations; include it in `check` |
| `.github/workflows/ci.yml` | Add an `architecture` job and make the final gate depend on it |
| `deptrac.layers.yaml`, `deptrac.contexts.yaml` | Create from [the sketches](architecture/deptrac.md) |
| `tests/Architecture/` | Assert that Domain classes are `final readonly` |
