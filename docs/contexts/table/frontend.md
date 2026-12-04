# Table frontend

Context: Table · Phase: 3 · Status: planned

## Filament concept

The table ships a small script bundle for selection, filter dropdowns, column management, reordering and editable cells, plus a layered stylesheet.
Sources: `tables/tables-frontend.md`.

## Laravel mechanics

Markup is generated in PHP with few Blade views. Alpine components talk to Livewire through entangled state, browser events and request hooks. CSS classes start with `fi-ta-`.

## Beacon design

| Layer | Class | Role |
|---|---|---|
| Domain | none | No browser concern |
| Application | none | No browser concern |
| Infrastructure | none | No browser concern |
| UI | `Live\TableComponent` | Server state and actions |
| UI | `Twig\Table` and partials | Markup |
| UI | Stimulus controllers in `assets/src/table/` | Browser behaviour in TypeScript |
| UI | `assets/styles/table.css` | `bk-ta-` classes (path proposed) |

## Controllers

| Controller | Job | Phase |
|---|---|---|
| `table-selection` | Page and row checkboxes, range select, count, limit | 3 |
| `table-filters` | Dropdown position, focus, Escape, outside click | 3 |
| `table-cell` | Saving and error state of editable cells | 3 |
| `table-columns` | Column manager | deferred |
| `table-reorder` | Drag and keyboard row moves | deferred |

Copy to clipboard, tooltips and dropdown positioning should be Shared controllers, reused by Infolist.

## Usage

```twig
<div {{ attributes.defaults({class: 'bk-ta'}) }} data-controller="bk--table-selection">
    <twig:Beacon:TableToolbar :view="view" />
    <twig:Beacon:TableRows :view="view" />
    <twig:Beacon:TablePagination :page="view.page" />
</div>
```

Controller and component names are placeholders until naming is fixed by Shared.

## Interaction

- Search uses `data-model` with a debounce; sort headers and paging use `LiveAction`.
- Selection stays in the browser until an action runs, then is sent once and checked on the server.
- Changing filters or search tells the selection controller to clear.
- Polling will pause during editing.

## Accessibility

- Real table markup with column headers and `aria-sort`.
- Polite live regions for loading and result count.
- `aria-busy` while loading; keyboard access for every pointer action.
- Editable cells expose `aria-invalid` and `aria-describedby`.

## Differences and gaps

- No `fi-` classes, no Alpine code and no published view overrides: hosts override Twig templates or target `bk-ta-` classes.
- No Tailwind classes will appear in Twig.
- Compiled JavaScript shipped in `assets/dist/` is proposed and part of the Phase 0 spike.
- Keeping checkbox state across a LiveComponent re-render is unverified.
- Large pages re-render on the server; payload and latency need measuring.
