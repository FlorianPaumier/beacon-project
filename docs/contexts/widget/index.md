# Widget context

![Illustration for the widget context](../../images/contexts/widget.webp)

## Responsibility

Widget will own the widget contract, stats, charts, table widgets and the dashboard grid layout. The dashboard page, its page-wide filter form, navigation and widget registration per panel belong to Panel.

## Allowed dependencies

Widget may use Shared, Schema, Action and Table. See [contexts](../../architecture/contexts.md). It may not use Form, Infolist, Panel or Resource. Panel and Resource may use Widget.

Data from outside the graph reaches a widget in two ways: as plain values passed in by the page, or through a port that Widget declares and an outer context implements.

## Ports

| Port | Owner | Use in Widget | Note |
|---|---|---|---|
| `Authorizer` | Shared | Widget visibility, records, actions | Existing |
| `ValueEvaluator` | Shared | Closures in definitions | Existing |
| `UrlGenerator`, `RealtimePublisher` | Shared | Links; push refresh | Existing |
| `TableDataSource` | Table | Table widgets and page table figures | Existing |
| `WidgetPageContextProvider` | Widget | Rebuild a host page's record on re-render; no Table types | Proposed addition, implemented by Resource and Panel |
| `WidgetTableStateProvider` | Widget | Rebuild a host page's table and state | Proposed addition, implemented by Resource only |

## Pages

| Page | Phase | Status |
|---|---|---|
| [Widgets](widgets.md) | 4 | planned |
| [Dashboard grid and page filters](dashboard.md) | 4 | planned |
| [Stats overview](stats-overview.md) | 4 | planned |
| [Charts](charts.md) | 4 | planned |
| [Table widget](table-widget.md) | 4 | planned |
| [Widgets on record and list pages](page-widgets.md) | 4 | planned |
| [Frontend](frontend.md) | 4 | planned |

## Rules for every widget

- Permission is checked on mount, on every re-render and on every live action.
- Data queries are bounded or aggregated.
- Configuration values are not writable by the browser.
- Polling is 30 s by default where enabled, and `null` disables it.

## Open point

[ADR 0001](../../architecture/decisions/0001-livecomponent.md) says one root LiveComponent per page. Independent lazy loading and polling need widgets as child LiveComponents. This should be confirmed in the ADR.
