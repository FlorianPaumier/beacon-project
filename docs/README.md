# Beacon Admin documentation

Beacon Admin ports the architecture of Filament 4.x (Laravel) to a Symfony bundle, organised as DDD bounded contexts with Clean Architecture layers.

Start with the [evaluation guide](releases/0.49.0.md), [reference application](../sandbox/README.md), [API inventory](releases/0.50.0-api.md) and [validation report](releases/0.52.0.md). The architecture and context notes below include earlier design proposals. Check the implementation and release notes for current behavior.

## Reading order

1. [Architecture overview](architecture/overview.md)
2. [Contexts and dependencies](architecture/contexts.md)
3. [Layers](architecture/layers.md)
4. [Ports and adapters](architecture/ports.md)
5. [Glossary: Laravel to Symfony](glossary.md)
6. The context you work on, below
7. [Roadmap](roadmap.md)

## Contexts

| Context | Scope |
|---|---|
| [Shared](contexts/shared/index.md) | Evaluation, keys, labels, colors, icons, design-system components, assets |
| [Schema](contexts/schema/index.md) | Component tree, state, visibility, reactivity, layout |
| [Notification](contexts/notification/index.md) | Flash, database and broadcast notifications |
| [Action](contexts/action/index.md) | Actions, modals, groups, authorize-and-run pipeline |
| [Form](contexts/form/index.md) | Fields, validation, uploads, repeater |
| [Infolist](contexts/infolist/index.md) | Read-only entries |
| [Table](contexts/table/index.md) | Columns, filters, search, sort, pagination, bulk actions |
| [Widget](contexts/widget/index.md) | Stats, charts, table widgets, dashboard |
| [Panel](contexts/panel/index.md) | Shell, navigation, pages, search, hooks, theme, plugins |
| [Resource](contexts/resource/index.md) | CRUD pages, authorization, relation managers |
| [Auth](contexts/auth/index.md) | Login, profile, MFA, tenancy |
| [Transfer](contexts/transfer/index.md) | Import and export |
| [Testing](contexts/testing/index.md) | Test helpers shipped to host apps |

## Other documents

- [Traceability](traceability.md): every Filament reference page and where it went
- [Open questions](architecture/open-questions.md)
- [Page template](page-template.md): structure of a concept page
- [Dependencies](dependencies.md)
- [Feasibility report](feasibility-report.md)

## The Filament reference

Concept pages cite sources as paths such as `tables/columns.md`. These are relative to the Filament 4.x reference, a separate directory (`beacon-filament-docs`) kept outside this repository.

## Status legend

| Status | Meaning |
|---|---|
| planned | Designed, not built |
| spike | Must be proven by the Phase 0 spike first |
| deferred | After v0.5 |
| dropped | No Beacon equivalent, with the reason given |
