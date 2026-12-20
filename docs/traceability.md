# Traceability

Every Markdown page of the Filament 4.x reference and where it went. Statuses: **ported** (has its own design), **merged** (folded into another concept page), **deferred** (after v0.5 or phase 5), **dropped**.

"Ported" describes the disposition of the reference material in the original design inventory. For current implementation and verification evidence, use the [roadmap](roadmap.md) and [owner evaluation](releases/0.52.0.md).


## actions

| Filament page | Beacon page | Status | Note |
|---|---|---|---|
| `actions/README.md` | [action/index](contexts/action/index.md) | dropped | Navigation only |
| `actions/actions-overview.md` | [action/action](contexts/action/action.md), [action/execution](contexts/action/execution.md), [action/hosting](contexts/action/hosting.md) | ported | Authorization mandatory |
| `actions/modals.md` | [action/modals](contexts/action/modals.md) | ported | Modal page needs spike; wizard in phase 4 |
| `actions/action-groups.md` | [action/action-groups](contexts/action/action-groups.md), [action/bulk-actions](contexts/action/bulk-actions.md) | ported | Per-record authorization |
| `actions/prebuilt-actions.md` | [action/prebuilt-actions](contexts/action/prebuilt-actions.md) | ported | Relation actions deferred |
| `actions/actions-in-livewire.md` | [action/hosting](contexts/action/hosting.md) | merged |  |
| `actions/actions-frontend.md` | [action/action](contexts/action/action.md), [action/hosting](contexts/action/hosting.md), [action/modals](contexts/action/modals.md) | merged |  |
| `actions/actions-testing.md` | [testing/action-assertions](contexts/testing/action-assertions.md) | merged |  |
| `actions/notifications.md` | [notification/notification](contexts/notification/notification.md), [notification/toasts](contexts/notification/toasts.md) | ported | Buttons are NotificationLink |
| `actions/notifications-frontend.md` | [notification/toasts](contexts/notification/toasts.md), [notification/notification](contexts/notification/notification.md) | merged |  |
| `actions/database-notifications.md` | [notification/database-notifications](contexts/notification/database-notifications.md) | deferred | Phase 5 |
| `actions/broadcast-notifications.md` | [notification/broadcast-notifications](contexts/notification/broadcast-notifications.md) | deferred | Phase 5 |
| `actions/import.md` | [transfer/import](contexts/transfer/import.md), [transfer/runs-and-downloads](contexts/transfer/runs-and-downloads.md) | deferred | Phase 5 |
| `actions/export.md` | [transfer/export](contexts/transfer/export.md), [transfer/runs-and-downloads](contexts/transfer/runs-and-downloads.md) | deferred | Phase 5 |

## core

| Filament page | Beacon page | Status | Note |
|---|---|---|---|
| `core/README.md` | [shared/index](contexts/shared/index.md) | merged |  |
| `core/support-core.md` | [shared/index](contexts/shared/index.md) | merged |  |
| `core/component-base-and-evaluation.md` | [shared/component-builders](contexts/shared/component-builders.md), [shared/value-evaluation](contexts/shared/value-evaluation.md) | ported |  |
| `core/utility-injection.md` | [shared/value-evaluation](contexts/shared/value-evaluation.md) | merged |  |
| `core/helpers-and-macros.md` | [shared/security](contexts/shared/security.md), [shared/design-system](contexts/shared/design-system.md) | merged |  |
| `core/enums.md` | [shared/labels-and-translations](contexts/shared/labels-and-translations.md) | merged |  |
| `core/translations.md` | [shared/labels-and-translations](contexts/shared/labels-and-translations.md) | ported |  |
| `core/colors.md` | [shared/colors](contexts/shared/colors.md) | ported |  |
| `core/icons.md` | [shared/icons](contexts/shared/icons.md) | ported |  |
| `core/security-and-html-sanitization.md` | [shared/security](contexts/shared/security.md) | ported |  |
| `core/blade-components.md` | [shared/design-system](contexts/shared/design-system.md) | ported |  |
| `core/blade-components/buttons-and-links.md` | [shared/design-system](contexts/shared/design-system.md) | merged |  |
| `core/blade-components/layout-and-feedback.md` | [shared/design-system](contexts/shared/design-system.md) | merged |  |
| `core/blade-components/overlays-and-inputs.md` | [shared/design-system](contexts/shared/design-system.md) | merged |  |
| `core/blade-components/usage-examples.md` | [shared/design-system](contexts/shared/design-system.md) | merged |  |
| `core/assets-system.md` | [shared/assets-and-styling](contexts/shared/assets-and-styling.md) | ported |  |
| `core/installation.md` | [shared/installation-and-tooling](contexts/shared/installation-and-tooling.md) | ported |  |
| `core/config-reference.md` | [shared/installation-and-tooling](contexts/shared/installation-and-tooling.md) | merged |  |
| `core/support-commands.md` | [shared/installation-and-tooling](contexts/shared/installation-and-tooling.md) | merged |  |
| `core/stubs-and-generators.md` | [shared/installation-and-tooling](contexts/shared/installation-and-tooling.md) | merged |  |
| `core/monorepo-and-build.md` | [shared/installation-and-tooling](contexts/shared/installation-and-tooling.md) | merged | Monorepo deferred |
| `core/ai-integration.md` | [shared/installation-and-tooling](contexts/shared/installation-and-tooling.md) | dropped | Framework specific |
| `core/testing.md` | [testing/test-harness](contexts/testing/test-harness.md) | merged |  |
| `core/testing-overview.md` | [testing/test-harness](contexts/testing/test-harness.md) | ported |  |
| `core/testing-resources.md` | [testing/test-harness](contexts/testing/test-harness.md), [testing/table-assertions](contexts/testing/table-assertions.md) | merged |  |
| `core/testing-schemas.md` | [testing/schema-assertions](contexts/testing/schema-assertions.md) | ported |  |
| `core/testing-actions.md` | [testing/action-assertions](contexts/testing/action-assertions.md) | ported |  |
| `core/testing-tables.md` | [testing/table-assertions](contexts/testing/table-assertions.md) | ported |  |
| `core/testing-notifications.md` | [testing/notification-and-transfer-assertions](contexts/testing/notification-and-transfer-assertions.md) | merged |  |
| `core/testing-import-export.md` | [testing/notification-and-transfer-assertions](contexts/testing/notification-and-transfer-assertions.md) | merged |  |
| `core/plugin-development.md` | [panel/plugins](contexts/panel/plugins.md) | merged |  |
| `core/official-plugins.md` | [panel/official-plugins](contexts/panel/official-plugins.md) | deferred |  |
| `core/official-plugins-media-library.md` | [panel/official-plugins](contexts/panel/official-plugins.md) | deferred |  |
| `core/upgrade-tooling.md` | [panel/upgrade-tooling](contexts/panel/upgrade-tooling.md) | dropped | Nothing to migrate |

## frontend

| Filament page | Beacon page | Status | Note |
|---|---|---|---|
| `frontend/README.md` | [shared/index](contexts/shared/index.md) | merged |  |
| `frontend/accessibility.md` | [shared/browser-behaviour](contexts/shared/browser-behaviour.md) | merged |  |
| `frontend/alpine-and-livewire.md` | [shared/browser-behaviour](contexts/shared/browser-behaviour.md) | ported |  |
| `frontend/js-catalog.md` | [shared/browser-behaviour](contexts/shared/browser-behaviour.md) | merged | Summarised from a sample |
| `frontend/build-pipeline.md` | [shared/assets-and-styling](contexts/shared/assets-and-styling.md) | merged |  |
| `frontend/css-architecture.md` | [shared/assets-and-styling](contexts/shared/assets-and-styling.md) | ported |  |
| `frontend/css-classes.md` | [shared/assets-and-styling](contexts/shared/assets-and-styling.md) | merged | Summarised from a sample |
| `frontend/fonts-and-icons-frontend.md` | [shared/assets-and-styling](contexts/shared/assets-and-styling.md), [shared/icons](contexts/shared/icons.md) | merged |  |
| `frontend/npm-dependencies.md` | [shared/assets-and-styling](contexts/shared/assets-and-styling.md) | merged |  |

## forms

| Filament page | Beacon page | Status | Note |
|---|---|---|---|
| `forms/README.md` | - | dropped | Source index |
| `forms/builder.md` | [form/block-builder](contexts/form/block-builder.md) | deferred |  |
| `forms/callout-and-empty-state.md` | [schema/callouts-and-static-content](contexts/schema/callouts-and-static-content.md) | merged |  |
| `forms/checkbox-toggle.md` | [form/boolean-fields](contexts/form/boolean-fields.md) | ported |  |
| `forms/code-editor.md` | [form/editors](contexts/form/editors.md) | deferred |  |
| `forms/color-picker.md` | [form/specialised-inputs](contexts/form/specialised-inputs.md) | deferred |  |
| `forms/custom-components.md` | [schema/custom-components](contexts/schema/custom-components.md), [form/custom-fields](contexts/form/custom-fields.md) | ported |  |
| `forms/date-time.md` | [form/date-time](contexts/form/date-time.md) | ported | Native inputs only |
| `forms/file-upload.md` | [form/file-upload](contexts/form/file-upload.md) | ported | Spike |
| `forms/form-fields-overview.md` | [form/fields](contexts/form/fields.md), [form/form-compile](contexts/form/form-compile.md) | ported |  |
| `forms/forms-commands.md` | [form/generators](contexts/form/generators.md) | ported |  |
| `forms/forms-frontend.md` | [form/frontend](contexts/form/frontend.md) | ported |  |
| `forms/fused-group.md` | [schema/layout](contexts/schema/layout.md) | merged |  |
| `forms/hidden-and-misc-fields.md` | [form/custom-fields](contexts/form/custom-fields.md), [form/fields](contexts/form/fields.md) | merged | Placeholder and MultiSelect dropped |
| `forms/key-value.md` | [form/specialised-inputs](contexts/form/specialised-inputs.md) | deferred |  |
| `forms/layout-components.md` | [schema/layout](contexts/schema/layout.md) | merged |  |
| `forms/markdown-editor.md` | [form/editors](contexts/form/editors.md) | deferred |  |
| `forms/one-time-code-input.md` | [form/specialised-inputs](contexts/form/specialised-inputs.md) | deferred |  |
| `forms/prime-components.md` | [schema/callouts-and-static-content](contexts/schema/callouts-and-static-content.md) | merged |  |
| `forms/reactivity-and-live.md` | [schema/reactivity](contexts/schema/reactivity.md) | ported | Spike |
| `forms/repeater-builder.md` | [form/repeater](contexts/form/repeater.md) | merged |  |
| `forms/repeater.md` | [form/repeater](contexts/form/repeater.md) | merged | Spike |
| `forms/rich-and-code-editors.md` | [form/editors](contexts/form/editors.md) | deferred |  |
| `forms/rich-editor.md` | [form/editors](contexts/form/editors.md) | deferred |  |
| `forms/schema-keys-and-hierarchy.md` | [schema/keys-and-hierarchy](contexts/schema/keys-and-hierarchy.md) | ported |  |
| `forms/schemas-frontend.md` | [schema/frontend](contexts/schema/frontend.md) | ported |  |
| `forms/schemas-livewire-integration.md` | [schema/schema-tree](contexts/schema/schema-tree.md) | merged |  |
| `forms/schemas-overview.md` | [schema/schema-tree](contexts/schema/schema-tree.md) | merged |  |
| `forms/section-component.md` | [schema/section](contexts/schema/section.md) | ported |  |
| `forms/selects.md` | [form/option-fields](contexts/form/option-fields.md) | ported | Spike; morph and table selects deferred |
| `forms/slider.md` | [form/specialised-inputs](contexts/form/specialised-inputs.md) | deferred |  |
| `forms/state-management.md` | [schema/state](contexts/schema/state.md), [form/form-compile](contexts/form/form-compile.md) | ported |  |
| `forms/tags-input.md` | [form/specialised-inputs](contexts/form/specialised-inputs.md) | deferred |  |
| `forms/text-inputs.md` | [form/text-inputs](contexts/form/text-inputs.md) | ported | Masks deferred |
| `forms/validation.md` | [form/validation](contexts/form/validation.md) | ported |  |
| `forms/visibility-and-conditions.md` | [schema/visibility](contexts/schema/visibility.md) | ported |  |
| `forms/wizard-tabs.md` | [schema/wizard-and-tabs](contexts/schema/wizard-and-tabs.md) | ported |  |

## tables

| Filament page | Beacon page | Status | Note |
|---|---|---|---|
| `tables/README.md` | [table/index](contexts/table/index.md) | merged |  |
| `tables/tables-overview.md` | [table/table](contexts/table/table.md) | ported |  |
| `tables/columns.md` | [table/columns](contexts/table/columns.md) | ported |  |
| `tables/columns-text.md` | [table/text-columns](contexts/table/text-columns.md) | ported |  |
| `tables/columns-media.md` | [table/media-columns](contexts/table/media-columns.md) | ported |  |
| `tables/columns-editable.md` | [table/editable-columns](contexts/table/editable-columns.md) | ported | Per-record authorization |
| `tables/columns-custom.md` | [table/custom-columns](contexts/table/custom-columns.md) | ported |  |
| `tables/column-manager.md` | [table/column-manager](contexts/table/column-manager.md) | deferred |  |
| `tables/search-sort-pagination.md` | [table/search-sort-pagination](contexts/table/search-sort-pagination.md) | ported | No "show all" |
| `tables/filters.md` | [table/filters](contexts/table/filters.md) | ported |  |
| `tables/filters-layout-and-state.md` | [table/filter-layout-and-state](contexts/table/filter-layout-and-state.md) | ported |  |
| `tables/query-builder.md` | [table/query-builder](contexts/table/query-builder.md) | deferred |  |
| `tables/query-builder-constraints.md` | [table/query-builder](contexts/table/query-builder.md) | merged | Deferred |
| `tables/table-actions-and-bulk.md` | [table/actions-and-selection](contexts/table/actions-and-selection.md) | ported |  |
| `tables/grouping-and-summaries.md` | [table/grouping-and-summaries](contexts/table/grouping-and-summaries.md) | deferred |  |
| `tables/layout-and-empty-state.md` | [table/layout-and-empty-state](contexts/table/layout-and-empty-state.md), [table/reordering](contexts/table/reordering.md) | ported | Card layouts and reordering deferred |
| `tables/custom-data.md` | [table/data-sources](contexts/table/data-sources.md) | ported |  |
| `tables/tables-frontend.md` | [table/frontend](contexts/table/frontend.md) | ported |  |

## display

| Filament page | Beacon page | Status | Note |
|---|---|---|---|
| `display/README.md` | [infolist/index](contexts/infolist/index.md), [widget/widgets](contexts/widget/widgets.md) | merged |  |
| `display/infolists.md` | [infolist/entries](contexts/infolist/entries.md) | ported |  |
| `display/infolist-entries.md` | [infolist/data-entries](contexts/infolist/data-entries.md) | ported |  |
| `display/infolist-entries-text.md` | [infolist/text-entry](contexts/infolist/text-entry.md) | ported |  |
| `display/infolist-entries-media.md` | [infolist/media-entries](contexts/infolist/media-entries.md) | ported |  |
| `display/infolist-repeatable-custom.md` | [infolist/repeatable-entry](contexts/infolist/repeatable-entry.md), [infolist/custom-entries](contexts/infolist/custom-entries.md) | ported |  |
| `display/infolists-frontend.md` | [infolist/frontend](contexts/infolist/frontend.md) | ported |  |
| `display/infolists-cli-testing.md` | [infolist/generators-and-testing](contexts/infolist/generators-and-testing.md) | ported | Phase 5 |
| `display/widgets-overview.md` | [widget/widgets](contexts/widget/widgets.md) | ported |  |
| `display/dashboard.md` | [widget/dashboard](contexts/widget/dashboard.md) | ported |  |
| `display/stats-overview.md` | [widget/stats-overview](contexts/widget/stats-overview.md) | ported |  |
| `display/charts.md` | [widget/charts](contexts/widget/charts.md) | ported |  |
| `display/table-widget.md` | [widget/table-widget](contexts/widget/table-widget.md) | ported |  |
| `display/resource-page-widgets.md` | [widget/page-widgets](contexts/widget/page-widgets.md) | ported |  |
| `display/widgets-frontend.md` | [widget/frontend](contexts/widget/frontend.md) | ported |  |

## panels

| Filament page | Beacon page | Status | Note |
|---|---|---|---|
| `panels/README.md` | [panel/index](contexts/panel/index.md) | merged |  |
| `panels/panel-configuration.md` | [panel/panel-configuration](contexts/panel/panel-configuration.md) | ported |  |
| `panels/facade-and-manager.md` | [panel/panel-configuration](contexts/panel/panel-configuration.md) | merged | No facade |
| `panels/routing-and-middleware.md` | [panel/routing-and-security](contexts/panel/routing-and-security.md) | ported |  |
| `panels/deployment-and-security.md` | [panel/routing-and-security](contexts/panel/routing-and-security.md), [resource/record-access](contexts/resource/record-access.md) | merged |  |
| `panels/panels-frontend.md` | [panel/shell](contexts/panel/shell.md) | ported |  |
| `panels/navigation.md` | [panel/navigation](contexts/panel/navigation.md) | ported |  |
| `panels/clusters.md` | [panel/clusters](contexts/panel/clusters.md) | deferred |  |
| `panels/user-menu.md` | [panel/user-menu](contexts/panel/user-menu.md) | ported |  |
| `panels/custom-pages.md` | [panel/custom-pages](contexts/panel/custom-pages.md) | ported |  |
| `panels/global-search.md` | [panel/global-search](contexts/panel/global-search.md) | ported |  |
| `panels/theming-and-styling.md` | [panel/theming](contexts/panel/theming.md) | ported |  |
| `panels/assets.md` | [panel/assets](contexts/panel/assets.md) | ported |  |
| `panels/render-hooks.md` | [panel/render-hooks](contexts/panel/render-hooks.md) | ported |  |
| `panels/events.md` | [panel/events](contexts/panel/events.md) | ported |  |
| `panels/plugins-and-extensibility.md` | [panel/plugins](contexts/panel/plugins.md) | ported | Phase 5 |
| `panels/resources.md` | [resource/resources](contexts/resource/resources.md), [resource/record-access](contexts/resource/record-access.md) | ported |  |
| `panels/resource-pages.md` | [resource/pages](contexts/resource/pages.md) | ported |  |
| `panels/resource-authorization.md` | [resource/authorization](contexts/resource/authorization.md) | ported | Default deny |
| `panels/record-titles-and-urls.md` | [resource/record-titles-and-urls](contexts/resource/record-titles-and-urls.md) | ported |  |
| `panels/relation-managers.md` | [resource/relation-managers](contexts/resource/relation-managers.md) | deferred |  |
| `panels/nested-and-singular-resources.md` | [resource/nested-and-singular](contexts/resource/nested-and-singular.md) | deferred |  |
| `panels/artisan-commands.md` | [resource/makers](contexts/resource/makers.md) | ported |  |
| `panels/authentication.md` | [auth/authentication](contexts/auth/authentication.md), [auth/registration-and-recovery](contexts/auth/registration-and-recovery.md), [auth/profile](contexts/auth/profile.md) | ported |  |
| `panels/multi-factor-auth.md` | [auth/multi-factor](contexts/auth/multi-factor.md) | deferred |  |
| `panels/tenancy.md` | [auth/tenancy](contexts/auth/tenancy.md) | deferred | Billing dropped |

## root

| Filament page | Beacon page | Status | Note |
|---|---|---|---|
| `index.md` | - | dropped | Source index |
| `beacon-gap.md` | [architecture/risks](architecture/risks.md) | merged | Security lessons became rules in RULE.md |
| `screenshots.md` | - | dropped | Image index |

## screenshots

| Filament page | Beacon page | Status | Note |
|---|---|---|---|
| `screenshots/LICENSE.md` | - | dropped | License of the source screenshots |
