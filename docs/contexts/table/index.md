# Table context

![Illustration for the table context](../../images/contexts/table.webp)

## Responsibility

Table will own columns, filters, search, sort, pagination, record selection and the table screen state. It will not own modals or bulk execution (Action), form compilation (Form) or record scoping rules of a resource (Resource).

## Allowed dependencies

Table may use Shared, Schema, Action and Form. See [contexts](../../architecture/contexts.md). Widget, Resource and Transfer may use Table.

## Ports

| Port | Owner | Use in Table | Note |
|---|---|---|---|
| `TableDataSource` | Table | Filtered, sorted, bounded rows | In [ports](../../architecture/ports.md) |
| `TableCriteriaProvider` | Table | Mandatory scope criteria; Resource implements it | In ports |
| `ActionRecordResolver`, `SelectionResolver` | Action | Implemented by Table | In ports |
| `ValueValidator` | Form | Editable cell validation | In ports |
| `ValueFormatter` | Shared | Date, number and money cells | In ports |
| `TableStateStore` | Table | Persist screen state in the session | Proposed addition |
| `CellWriter` | Table | Save one editable cell | Proposed addition |
| `RowOrderWriter` | Table | Save a manual row order (deferred) | Proposed addition |
| `OptionsProvider` | Form | Options for select filters and select columns | Existing |
| `Authorizer` | Shared | Per record permission checks | Existing |
| `ValueEvaluator` | Shared | Closures in definitions | Existing |
| `UrlGenerator`, `HtmlSanitizer`, `RealtimePublisher` | Shared | Links, HTML cells, push refresh | Existing |
| `FileUrlResolver` | Shared | Image column URLs | Proposed addition |

## Rules for every page

- Every query will be bounded and paginated. There will be no "show all" option.
- `LIKE` wildcards in user input will be escaped.
- Client state (sort, filters, columns, selection) will be checked against the definition.
- Filter and select options will carry explicit labels.
- Editable cells and record actions will authorize each record on the server.

## Pages

| Page | Phase | Status |
|---|---|---|
| [Table definition and screen](table.md) | 3 | planned |
| [Data sources](data-sources.md) | 3 | planned |
| [Columns](columns.md) | 3 | planned |
| [Text columns](text-columns.md) | 3 | planned |
| [Icon, image and color columns](media-columns.md) | 3 | planned |
| [Editable columns](editable-columns.md) | 3 | planned |
| [Custom columns](custom-columns.md) | 3 | planned |
| [Search, sort and pagination](search-sort-pagination.md) | 3 | planned |
| [Filters](filters.md) | 3 | planned |
| [Filter layout and state](filter-layout-and-state.md) | 3 | planned |
| [Record actions and selection](actions-and-selection.md) | 3 | planned |
| [Header, layout and empty state](layout-and-empty-state.md) | 3 | planned |
| [Frontend](frontend.md) | 3 | planned |
| [Column manager](column-manager.md) | deferred | deferred |
| [Grouping and summaries](grouping-and-summaries.md) | deferred | deferred |
| [Row reordering](reordering.md) | deferred | deferred |
| [Query builder](query-builder.md) | deferred | deferred |

Test helpers for tables belong to the [Testing context](../testing/index.md).
