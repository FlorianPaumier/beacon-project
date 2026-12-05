# Infolist context

![Illustration for the infolist context](../../images/contexts/infolist.webp)

## Responsibility

Infolist will own read-only entries that describe one record: their definitions, state resolution and rendering. It will not load or scope records; the calling page does.

## Allowed dependencies

Infolist may use Shared, Schema and Action. See [contexts](../../architecture/contexts.md). It may not use Form, Table or Widget. Resource may use Infolist.

## Ports

| Port | Owner | Use in Infolist | Note |
|---|---|---|---|
| `Authorizer` | Shared | View permission on the record and related items | Existing |
| `ValueEvaluator` | Shared | Closures in definitions | Existing |
| `UrlGenerator`, `HtmlSanitizer` | Shared | Links and HTML entries | Existing |
| `RelatedStateProvider` | Infolist | Bounded related items and relation aggregates | Proposed addition |
| `FileUrlResolver` | Shared | Image entry URLs | Proposed addition |

## Pages

| Page | Phase | Status |
|---|---|---|
| [Infolists and entries](entries.md) | 3 | planned |
| [Text entry](text-entry.md) | 3 | planned |
| [Icon, image and color entries](media-entries.md) | 3 | planned |
| [Key-value and code entries](data-entries.md) | 3 | planned |
| [Repeatable entry](repeatable-entry.md) | 3 | planned |
| [Custom entries](custom-entries.md) | 3 | planned |
| [Frontend](frontend.md) | 3 | planned |
| [Generators and test helpers](generators-and-testing.md) | 5 | planned |

The code entry on the data entries page is deferred.

## Shared needs

Table and Infolist both need value formats, color validation, file URLs, Markdown rendering and copy-to-clipboard. These belong in Shared, because the two contexts may not depend on each other.
