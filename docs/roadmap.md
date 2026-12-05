# Roadmap

Phase 0 is built on `v0.3` (2026-12-05); phase 1 is in progress, later phases are not built. Phases gate on exit criteria, not dates.

Version 0.2 ships a presentational UI kit ahead of them ([design](superpowers/specs/2026-12-04-ui-kit-design.md)). Version 0.3 is phase 0.

## Phases

| Phase | Deliverable | Contexts | Exit criteria |
|---|---|---|---|
| 0. Spike and foundation | Deptrac with Make and CI wiring, TypeScript build, five spikes | all (wiring) | Spikes pass; a planted layer violation fails Deptrac; ADR 0001 and 0002 confirmed or revised. Tag `v0.3.0` |
| 1. Shared and Schema | Evaluation, keys, labels, layout components, button, badge, modal | Shared, Schema, Testing basics | Every component tested; Deptrac green |
| 2. Actions and forms | Modal actions, flash notifications, about eight fields, one repeater level, upload | Action, Notification, Form | Upload behind the firewall with CSRF and a voter; dependent select works; a forbidden user is refused |
| 3. Tables and infolists | Columns, filters, search, sort, pagination, bulk actions, entries | Table, Infolist | Every query bounded; option labels explicit. Tag `v0.4.0` |
| 4. Application shell | Panel, then Resource, then Widget | Panel, Resource, Widget | Functional create, list, edit, delete test; every action checked per record. Tag `v0.5.0` |
| 5. Extensions | Auth, Transfer, database and broadcast notifications, test helpers, plugins | Auth, Transfer, Notification, Testing | Each passes `make check` |

The maintainer judged the spikes doable and skipped them (2026-12-05); only the TypeScript build was done.

The five spikes are listed in the [feasibility report](feasibility-report.md): repeater in a live form, dependent select, modal action in a repeater row, file upload, compiled TypeScript controller.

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
